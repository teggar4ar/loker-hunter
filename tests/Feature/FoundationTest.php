<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

test('fortify features match requirements', function () {
    expect(Features::enabled(Features::updatePasswords()))->toBeTrue();
    expect(Features::enabled(Features::twoFactorAuthentication()))->toBeTrue();
    expect(Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm'))->toBeTrue();
    expect(Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'))->toBeTrue();

    expect(Features::enabled(Features::registration()))->toBeFalse();
    expect(Features::enabled(Features::resetPasswords()))->toBeFalse();
    expect(Features::enabled(Features::emailVerification()))->toBeFalse();
    expect(Features::enabled(Features::updateProfileInformation()))->toBeFalse();
    expect(Features::enabled(Features::passkeys()))->toBeFalse();
});

test('fortify login uses lowercase usernames, dashboard home, and default throttle', function () {
    expect(Fortify::username())->toBe('username');
    expect(config('fortify.lowercase_usernames'))->toBeTrue();
    expect(config('fortify.home'))->toBe('/dashboard');
    expect(config('fortify.limiters.login'))->toBeNull();
});

test('password hashing uses argon2id', function () {
    expect(config('hashing.driver'))->toBe('argon2id');
    expect(User::factory()->create()->password)->toStartWith('$argon2id$');
});

test('removed starter kit routes are not registered', function (string $method, string $uri) {
    $this->call($method, $uri)->assertNotFound();
})->with([
    'register' => ['GET', '/register'],
    'forgot password' => ['GET', '/forgot-password'],
    'reset password' => ['GET', '/reset-password/token'],
    'verify email' => ['GET', '/email/verify'],
    'profile' => ['GET', '/settings/profile'],
    'appearance' => ['GET', '/settings/appearance'],
    'custom password update' => ['PUT', '/settings/password'],
    'passkeys' => ['GET', '/.well-known/passkey-endpoints'],
]);

test('removed route names are not registered', function (string $name) {
    expect(Route::has($name))->toBeFalse();
})->with([
    'register',
    'password.request',
    'verification.notice',
    'profile.edit',
    'appearance.edit',
    'two-factor.disable',
    'well-known.passkeys',
]);

test('settings redirects to security', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/settings')
        ->assertRedirect('/settings/security');
});

test('password update route uses fortify endpoint', function () {
    expect(route('user-password.update', absolute: false))->toBe('/user/password');
});

test('user factory creates an active account with a lowercase username', function () {
    $user = User::factory()->create();

    expect($user->login_enabled)->toBeTrue();
    expect($user->username)->toBe(strtolower($user->username));
    expect($user->password)->toStartWith('$argon2id$');
});

test('new users are active by default', function () {
    DB::table('users')->insert([
        'username' => 'defaulted',
        'password' => 'hash',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(User::firstWhere('username', 'defaulted')?->login_enabled)->toBeTrue();
});
