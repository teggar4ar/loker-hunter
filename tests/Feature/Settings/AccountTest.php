<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

test('account page is displayed', function () {
    $user = User::factory()->create(['username' => 'pemilik']);

    $this->actingAs($user)
        ->get(route('settings.account.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/account')
            ->where('username', 'pemilik')
            ->where('canManageTwoFactor', true)
            ->where('twoFactorEnabled', false)
            ->whereType('passwordRules', 'string'),
        );
});

test('account page renders without two factor when feature is disabled', function () {
    config(['fortify.features' => []]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings.account.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canManageTwoFactor', false)
            ->missing('twoFactorEnabled')
            ->missing('requiresConfirmation'),
        );
});

test('guests are redirected to login from account settings', function () {
    $this->get(route('settings.account.edit'))->assertRedirect(route('login'));
    $this->put(route('settings.account.update'), [
        'username' => 'baru',
        'current_password' => 'password',
    ])->assertRedirect(route('login'));
});

test('account confirmation redirect requires password confirmation and returns to account settings', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings.account.confirm'))
        ->assertRedirect(route('password.confirm'));

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('settings.account.confirm'))
        ->assertRedirect(route('settings.account.edit'));
});

test('username can be updated with the current password and all sessions are revoked', function () {
    $user = User::factory()->withTwoFactor()->create(['username' => 'lama']);
    $otherSessionId = Str::random(40);

    DB::table('sessions')->insert([
        'id' => $otherSessionId,
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'other-device',
        'payload' => base64_encode(''),
        'last_activity' => time(),
    ]);

    $this->assertDatabaseHas('sessions', ['id' => $otherSessionId]);

    $response = $this
        ->actingAs($user)
        ->from(route('settings.account.edit'))
        ->put(route('settings.account.update'), [
            'username' => '  Baru  ',
            'current_password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'Username diperbarui. Silakan masuk kembali.')
        ->assertRedirect(route('login'));

    $user->refresh();

    expect($user->username)->toBe('baru');
    expect($user->two_factor_secret)->not->toBeNull();
    expect($user->two_factor_recovery_codes)->not->toBeNull();
    expect($user->two_factor_confirmed_at)->not->toBeNull();
    $this->assertDatabaseMissing('sessions', ['id' => $otherSessionId]);
    $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    $this->assertGuest();
});

test('wrong current password is rejected without changing the username or sessions', function () {
    $user = User::factory()->create(['username' => 'lama']);
    $sessionId = Str::random(40);

    DB::table('sessions')->insert([
        'id' => $sessionId,
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'current-device',
        'payload' => base64_encode(''),
        'last_activity' => time(),
    ]);

    $response = $this
        ->actingAs($user)
        ->from(route('settings.account.edit'))
        ->put(route('settings.account.update'), [
            'username' => 'baru',
            'current_password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrors([
            'current_password' => 'Password saat ini tidak cocok.',
        ])
        ->assertRedirect(route('settings.account.edit'));

    expect($user->refresh()->username)->toBe('lama');
    $this->assertDatabaseHas('sessions', ['id' => $sessionId]);
    $this->assertAuthenticatedAs($user);
});

test('username update validates required, type, length, and uniqueness', function (array $payload, string $field, string $message) {
    $user = User::factory()->create(['username' => 'pemilik']);
    User::factory()->create(['username' => 'terpakai']);

    $response = $this
        ->actingAs($user)
        ->from(route('settings.account.edit'))
        ->put(route('settings.account.update'), $payload);

    $response
        ->assertSessionHasErrors([$field => $message])
        ->assertRedirect(route('settings.account.edit'));

    expect($user->refresh()->username)->toBe('pemilik');
    $this->assertAuthenticatedAs($user);
})->with([
    'missing username' => [[
        'current_password' => 'password',
    ], 'username', 'Username wajib diisi.'],
    'wrong type username' => [[
        'username' => ['bukan-teks'],
        'current_password' => 'password',
    ], 'username', 'Username harus berupa teks.'],
    'too long username' => [[
        'username' => str_repeat('a', 256),
        'current_password' => 'password',
    ], 'username', 'Username maksimal 255 karakter.'],
    'taken username' => [[
        'username' => 'terpakai',
        'current_password' => 'password',
    ], 'username', 'Username sudah dipakai.'],
    'missing current password' => [[
        'username' => 'baru',
    ], 'current_password', 'Password saat ini wajib diisi.'],
    'wrong type current password' => [[
        'username' => 'baru',
        'current_password' => ['bukan-teks'],
    ], 'current_password', 'Password saat ini harus berupa teks.'],
]);

test('username update with the same normalized username is a no-op and keeps sessions', function () {
    $user = User::factory()->create(['username' => 'pemilik']);
    $sessionId = Str::random(40);

    DB::table('sessions')->insert([
        'id' => $sessionId,
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'current-device',
        'payload' => base64_encode(''),
        'last_activity' => time(),
    ]);

    $this->actingAs($user)
        ->from(route('settings.account.edit'))
        ->put(route('settings.account.update'), [
            'username' => 'Pemilik',
            'current_password' => 'password',
        ])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'Username tidak berubah.')
        ->assertRedirect(route('settings.account.edit'));

    expect($user->refresh()->username)->toBe('pemilik');
    $this->assertDatabaseHas('sessions', ['id' => $sessionId]);
    $this->assertAuthenticatedAs($user);
});

test('username update with the same username still requires the current password', function () {
    $user = User::factory()->create(['username' => 'pemilik']);

    $this->actingAs($user)
        ->from(route('settings.account.edit'))
        ->put(route('settings.account.update'), [
            'username' => 'Pemilik',
            'current_password' => 'wrong-password',
        ])
        ->assertSessionHasErrors([
            'current_password' => 'Password saat ini tidak cocok.',
        ])
        ->assertRedirect(route('settings.account.edit'));

    $this->assertAuthenticatedAs($user);
});
