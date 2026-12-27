<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

function forgetSessionBetweenRequests(): void
{
    Auth::forgetGuards();
    app('session')->forgetDrivers();
    app()->forgetInstance('session.store');
}

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('login screen exposes a safe relative next path', function () {
    $this->get(route('login', ['next' => '/settings/security']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('next', '/settings/security'),
        );
});

test('login screen drops unsafe next paths', function (string $next) {
    $this->get(route('login', ['next' => $next]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('next', ''),
        );
})->with([
    'absolute http' => 'http://evil.example/x',
    'absolute https' => 'https://evil.example/x',
    'protocol relative' => '//evil.example/x',
    'no leading slash' => 'dashboard',
]);

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('login accepts a case-insensitive username with surrounding spaces', function () {
    $user = User::factory()->create(['username' => 'pemilik']);

    $response = $this->post(route('login.store'), [
        'username' => '  PEMILIK  ',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('login redirects to a safe relative next path', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
        'next' => '/settings/security',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect('/settings/security');
});

test('login ignores unsafe next paths', function (string $next) {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
        'next' => $next,
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
})->with([
    'absolute http' => 'http://evil.example/dashboard',
    'absolute https' => 'https://evil.example/dashboard',
    'protocol relative' => '//evil.example/dashboard',
    'no leading slash' => 'dashboard',
    'backslash authority' => '/\\evil.example',
    'control character' => "/dashboard\r\nSet-Cookie: x=1",
]);

test('login failures do not reveal whether the account exists', function () {
    $this->from(route('login'))
        ->post(route('login.store'), [
            'username' => 'missing-user',
            'password' => 'password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['username' => trans('auth.failed')]);

    $this->assertGuest();
});

test('login failures do not reveal whether the account is inactive', function () {
    $user = User::factory()->create(['login_enabled' => false]);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['username' => trans('auth.failed')]);

    $this->assertGuest();
});

test('login failures do not reveal whether the password is wrong', function () {
    $user = User::factory()->create();

    $this->from(route('login'))
        ->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'wrong-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['username' => trans('auth.failed')]);

    $this->assertGuest();
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('two factor login preserves a safe next path', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login'), [
        'username' => $user->username,
        'password' => 'password',
        'next' => '/settings/security',
    ])
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHas('login.id', $user->id)
        ->assertSessionHas('login.next', '/settings/security');

    $this->post(route('two-factor.login.store'), [
        'recovery_code' => 'recovery-code-1',
    ])->assertRedirect('/settings/security');

    $this->assertAuthenticatedAs($user);
});

test('users with an unconfirmed two factor secret log in directly', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    $user = User::factory()->withTwoFactor(confirmed: false)->create();

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
});

test('remember me input is ignored', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
        'remember' => '1',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));
    $response->assertCookieMissing(
        Auth::guard('web')->getRecallerName(),
    );
    $this->assertAuthenticatedAs($user);
});

test('password login creates a database session', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);
});

test('login sets a secure http-only lax session cookie lasting thirty days', function () {
    $this->freezeTime();
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $cookie = $response->getCookie(config('session.cookie'), false);

    expect($cookie)->not->toBeNull()
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->isSecure())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax')
        ->and($cookie->getExpiresTime())->toBe(now()->addMinutes(43200)->getTimestamp());
});

test('database sessions slide on activity and expire after thirty idle days', function () {
    $this->freezeTime();
    $user = User::factory()->create();

    $login = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $sessionId = $login->getCookie(config('session.cookie'))?->getValue();
    expect($sessionId)->toBeString();
    $this->assertDatabaseHas('sessions', [
        'id' => $sessionId,
        'user_id' => $user->id,
        'last_activity' => now()->getTimestamp(),
    ]);

    forgetSessionBetweenRequests();
    $this->travel(29)->days();

    $this->withCookie(config('session.cookie'), $sessionId)
        ->get(route('dashboard'))
        ->assertOk();
    $this->assertDatabaseHas('sessions', [
        'id' => $sessionId,
        'last_activity' => now()->getTimestamp(),
    ]);

    forgetSessionBetweenRequests();
    $this->travel(2)->days();

    $this->withCookie(config('session.cookie'), $sessionId)
        ->get(route('dashboard'))
        ->assertOk();
    $this->assertDatabaseHas('sessions', [
        'id' => $sessionId,
        'last_activity' => now()->getTimestamp(),
    ]);

    forgetSessionBetweenRequests();
    $this->travel(31)->days();

    $this->withCookie(config('session.cookie'), $sessionId)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));
    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});

test('login after logout lands on dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));
});

test('logout deletes the authenticated database session', function () {
    $user = User::factory()->create();

    $login = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $sessionId = $login->getCookie(config('session.cookie'))?->getValue();
    expect($sessionId)->toBeString();
    $this->assertDatabaseHas('sessions', ['id' => $sessionId, 'user_id' => $user->id]);

    $this->withCookie(config('session.cookie'), $sessionId)
        ->withHeader('X-CSRF-TOKEN', $this->app['session']->token())
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
    $this->assertDatabaseMissing('sessions', ['id' => $sessionId]);
    $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
});

test('login rehashes a password with outdated hashing options', function () {
    $user = User::factory()->create();
    $oldHash = $user->password;

    config(['hashing.argon.time' => 5]);
    app('hash')->forgetDrivers();

    $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $user->refresh();

    expect($user->password)->not->toBe($oldHash)
        ->and(Hash::check('password', $user->password))->toBeTrue();
});

test('login uses fortify default throttle of five failures per minute', function () {
    $this->freezeTime();
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('username');
    }

    $this->from(route('login'))
        ->post(route('login.store'), [
            'username' => '  '.strtoupper($user->username).'  ',
            'password' => 'password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['username' => trans('auth.throttle', [
            'seconds' => 60,
            'minutes' => 1,
        ])]);

    $this->assertGuest();

    $this->travel(61)->seconds();

    $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});
