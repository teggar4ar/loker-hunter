<?php

use App\Models\User;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

function useDatabaseSessionDriver(): void
{
    config(['session.driver' => 'database']);
    app()->forgetInstance('session');
    app()->forgetInstance('session.store');
}

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('login screen exposes only a safe relative next path', function () {
    $this->get(route('login', ['next' => '/settings/security']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('next', '/settings/security'),
        );

    foreach (['https://evil.example/x', '//evil.example/x', 'dashboard'] as $next) {
        $this->get(route('login', ['next' => $next]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/login')
                ->where('next', ''),
            );
    }
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('login accepts a case-insensitive username and trims surrounding spaces', function () {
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

test('login failures do not reveal whether the account exists or is active', function () {
    $active = User::factory()->create();
    $inactive = User::factory()->create(['login_enabled' => false]);

    $attempts = [
        ['username' => 'missing-user', 'password' => 'password'],
        ['username' => $active->username, 'password' => 'wrong-password'],
        ['username' => $inactive->username, 'password' => 'password'],
    ];

    foreach ($attempts as $credentials) {
        $this->from(route('login'))
            ->post(route('login.store'), $credentials)
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['username' => trans('auth.failed')]);

        $this->assertGuest();
    }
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

test('users with an unconfirmed two factor secret log in directly', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
        'two_factor_confirmed_at' => null,
    ])->save();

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
    useDatabaseSessionDriver();
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);
});

test('session cookie is http only secure lax and lasts thirty days', function () {
    config([
        'session.secure' => true,
        'session.http_only' => true,
        'session.same_site' => 'lax',
    ]);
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
    $minutes = (int) config('session.lifetime');
    $sessionId = str_repeat('a', 40);

    $handler = new DatabaseSessionHandler(DB::connection(), 'sessions', $minutes, app());
    $store = new Store('sliding-session', $handler, $sessionId);
    $store->start();
    $store->put('auth', 'user');
    $store->save();

    expect(DB::table('sessions')->where('id', $sessionId)->value('last_activity'))
        ->toBe(now()->getTimestamp());

    $this->travel(29)->days();

    $handler = new DatabaseSessionHandler(DB::connection(), 'sessions', $minutes, app());
    $store = new Store('sliding-session', $handler, $sessionId);
    $store->start();
    expect($store->get('auth'))->toBe('user');
    $store->save();
    expect(DB::table('sessions')->where('id', $sessionId)->value('last_activity'))
        ->toBe(now()->getTimestamp());

    $this->travel(31)->days();

    $handler = new DatabaseSessionHandler(DB::connection(), 'sessions', $minutes, app());
    $store = new Store('sliding-session', $handler, $sessionId);
    $store->start();
    expect($store->get('auth'))->toBeNull();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));
    $this->assertGuest();
});

test('logout deletes the authenticated database session', function () {
    useDatabaseSessionDriver();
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
        ->assertRedirect(route('home'));

    $this->assertGuest();
    $this->assertDatabaseMissing('sessions', ['id' => $sessionId]);
    expect(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeFalse();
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
            'username' => $user->username,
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
