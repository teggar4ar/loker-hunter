<?php

use App\Models\User;
use App\Support\FixedWindowFailureLimiter;
use Inertia\Testing\AssertableInertia as Assert;

test('confirm password screen can be rendered', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('password.confirm'));

    $response->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('auth/confirm-password'),
    );
});

test('password confirmation requires authentication', function () {
    $response = $this->get(route('password.confirm'));

    $response->assertRedirect(route('login'));
});

test('password confirmation blocks the sixth attempt per ip for a fixed fifteen minute window', function () {
    $user = User::factory()->create();
    $ip = '203.0.113.70';
    $this->travelTo(now()->startOfSecond());

    foreach (range(1, 5) as $_) {
        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('password.confirm'))
            ->post(route('password.confirm.store'), ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');
    }

    $this->travel(800)->seconds();

    $this->actingAs($user)
        ->withServerVariables(['REMOTE_ADDR' => $ip])
        ->from(route('password.confirm'))
        ->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertTooManyRequests();

    $this->travel(100)->seconds();

    $this->actingAs($user)
        ->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertRedirect(route('home', absolute: false));
});

test('password confirmation keeps the limiter after a successful confirmation', function () {
    $user = User::factory()->create();
    $ip = '203.0.113.71';
    $limiter = app(FixedWindowFailureLimiter::class);

    foreach (range(1, 2) as $_) {
        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('password.confirm'))
            ->post(route('password.confirm.store'), ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');
    }

    expect($limiter->failures(FixedWindowFailureLimiter::SCOPE_CONFIRM_PASSWORD, $ip))->toBe(2);

    $this->actingAs($user)
        ->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertRedirect(route('home', absolute: false));

    expect($limiter->failures(FixedWindowFailureLimiter::SCOPE_CONFIRM_PASSWORD, $ip))->toBe(2);
    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_CONFIRM_PASSWORD, $ip))->toBeFalse();
});

test('password confirmation counts malformed input failures toward the limiter', function () {
    $user = User::factory()->create();
    $ip = '203.0.113.77';
    $this->travelTo(now()->startOfSecond());

    foreach (range(1, 5) as $_) {
        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('password.confirm'))
            ->post(route('password.confirm.store'), ['password' => ['not-a-string']])
            ->assertSessionHasErrors('password');
    }

    $this->actingAs($user)
        ->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertTooManyRequests();
});

test('password confirmation failures do not count toward login or two factor limits', function () {
    $user = User::factory()->create();
    $ip = '203.0.113.72';
    $limiter = app(FixedWindowFailureLimiter::class);

    foreach (range(1, 5) as $_) {
        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('password.confirm'))
            ->post(route('password.confirm.store'), ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');
    }

    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_CONFIRM_PASSWORD, $ip))->toBeTrue();
    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip))->toBeFalse();

    $this->actingAs($user)
        ->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('logout'));

    $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'password',
        ])
        ->assertRedirect(route('home', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('two factor failures do not count toward password confirmation from the same ip', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
        'two_factor_confirmed_at' => now(),
    ])->save();
    $ip = '203.0.113.73';

    foreach (range(1, 5) as $_) {
        $this->withSession(['login.id' => $user->id])
            ->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('two-factor.login'))
            ->post(route('two-factor.login.store'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
    }

    $this->actingAs($user)
        ->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertRedirect(route('home', absolute: false));
});
