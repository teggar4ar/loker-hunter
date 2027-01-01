<?php

use App\Models\User;
use App\Support\FixedWindowFailureLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());
});

test('two factor challenge redirects to login when not authenticated', function () {
    $response = $this->get(route('two-factor.login'));

    $response->assertRedirect(route('login'));
});

test('two factor challenge can be rendered', function () {
    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $this->get(route('two-factor.login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/two-factor-challenge'),
        );
});

test('valid two factor code logs in', function () {
    $secret = 'JBSWY3DPEHPK3PXP';
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt($secret),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $code = app(Google2FA::class)->getCurrentOtp($secret);

    $this->withSession(['login.id' => $user->id])
        ->post(route('two-factor.login.store'), ['code' => $code])
        ->assertRedirect(route('home', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('valid recovery code logs in and replaces the used code', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_recovery_codes' => encrypt(
            json_encode(['recovery-code-1', 'recovery-code-2']),
        ),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $this->withSession(['login.id' => $user->id])
        ->post(route('two-factor.login.store'), [
            'recovery_code' => 'recovery-code-1',
        ])
        ->assertRedirect(route('home', absolute: false));

    $this->assertAuthenticatedAs($user);
    $codes = $user->refresh()->recoveryCodes();
    expect($codes)->not->toContain('recovery-code-1');
    expect($codes)->toHaveCount(2);
});

test('invalid two factor code and recovery code return the same error', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $message = 'The provided two factor authentication code was invalid.';

    $this->withSession(['login.id' => $user->id])
        ->from(route('two-factor.login'))
        ->post(route('two-factor.login.store'), ['code' => '000000'])
        ->assertSessionHasErrors(['code' => $message]);

    $this->withSession(['login.id' => $user->id])
        ->from(route('two-factor.login'))
        ->post(route('two-factor.login.store'), ['recovery_code' => 'wrong-code'])
        ->assertSessionHasErrors(['code' => $message]);

    $this->assertGuest();
});

test('two factor challenge blocks the sixth attempt per ip for a fixed fifteen minute window', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
        'two_factor_confirmed_at' => now(),
    ])->save();
    $ip = '203.0.113.74';
    $this->travelTo(now()->startOfSecond());

    foreach (range(1, 5) as $_) {
        $this->withSession(['login.id' => $user->id])
            ->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('two-factor.login'))
            ->post(route('two-factor.login.store'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
    }

    $this->travel(800)->seconds();

    $this->withSession(['login.id' => $user->id])
        ->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertTooManyRequests();

    $this->assertGuest();

    $this->travel(100)->seconds();

    $this->withSession(['login.id' => $user->id])
        ->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertRedirect(route('home', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('two factor challenge keeps the limiter after a valid code', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
        'two_factor_confirmed_at' => now(),
    ])->save();
    $ip = '203.0.113.75';
    $limiter = app(FixedWindowFailureLimiter::class);

    foreach (range(1, 2) as $_) {
        $this->withSession(['login.id' => $user->id])
            ->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('two-factor.login'))
            ->post(route('two-factor.login.store'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
    }

    expect($limiter->failures(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip))->toBe(2);

    $this->withSession(['login.id' => $user->id])
        ->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertRedirect(route('home', absolute: false));

    expect($limiter->failures(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip))->toBe(2);
    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip))->toBeFalse();
});

test('two factor challenge counts malformed input failures toward the limiter', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
        'two_factor_confirmed_at' => now(),
    ])->save();
    $ip = '203.0.113.76';
    $this->travelTo(now()->startOfSecond());

    foreach (range(1, 5) as $_) {
        $this->withSession(['login.id' => $user->id])
            ->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('two-factor.login'))
            ->post(route('two-factor.login.store'), ['code' => ['not-a-string']])
            ->assertSessionHasErrors('code');
    }

    $this->withSession(['login.id' => $user->id])
        ->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertTooManyRequests();

    $this->assertGuest();
});
test('two factor challenge limits by real client ip and ignores spoofed headers from outside the proxy', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
        'two_factor_confirmed_at' => now(),
    ])->save();
    $ip = '198.51.100.31';
    $this->travelTo(now()->startOfSecond());

    foreach (range(1, 5) as $attempt) {
        $this->withSession(['login.id' => $user->id])
            ->withServerVariables(['REMOTE_ADDR' => $ip])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.'.$attempt])
            ->from(route('two-factor.login'))
            ->post(route('two-factor.login.store'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
    }

    $this->withSession(['login.id' => $user->id])
        ->withServerVariables(['REMOTE_ADDR' => $ip])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.99'])
        ->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertTooManyRequests();

    $this->assertGuest();
});
test('two factor challenge uses the forwarded client ip from the trusted proxy', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
        'two_factor_confirmed_at' => now(),
    ])->save();
    $this->travelTo(now()->startOfSecond());

    foreach (range(1, 5) as $_) {
        $this->withSession(['login.id' => $user->id])
            ->withServerVariables(['REMOTE_ADDR' => '172.28.0.10'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.40'])
            ->from(route('two-factor.login'))
            ->post(route('two-factor.login.store'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
    }

    $this->withSession(['login.id' => $user->id])
        ->withServerVariables(['REMOTE_ADDR' => '172.28.0.10'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.40'])
        ->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertTooManyRequests();

    $this->withSession(['login.id' => $user->id])
        ->withServerVariables(['REMOTE_ADDR' => '172.28.0.10'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.41'])
        ->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertRedirect(route('home', absolute: false));
    $this->assertAuthenticatedAs($user);
});
