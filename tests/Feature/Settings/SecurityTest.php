<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

test('enabling two factor requires password confirmation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('settings.account.edit'))
        ->post(route('two-factor.enable'))
        ->assertRedirect(route('password.confirm'));

    expect($user->refresh()->two_factor_secret)->toBeNull();
});

test('password can be updated and current session is invalidated', function () {
    $user = User::factory()->withTwoFactor()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('settings.account.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'));

    $user->refresh();

    expect($user->password)->toStartWith('$argon2id$');
    expect(Hash::check('new-password', $user->password))->toBeTrue();
    expect($user->two_factor_secret)->not->toBeNull();
    expect($user->two_factor_recovery_codes)->not->toBeNull();
    expect($user->two_factor_confirmed_at)->not->toBeNull();
    $this->assertGuest();
});

test('password update deletes all database sessions for user', function () {
    config(['session.driver' => 'database']);

    $user = User::factory()->create();
    $otherSessionId = Str::random(40);

    DB::table('sessions')->insert([
        'id' => $otherSessionId,
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'other-device',
        'payload' => base64_encode(''),
        'last_activity' => time(),
    ]);

    $response = $this
        ->actingAs($user)
        ->from(route('settings.account.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response->assertRedirect(route('login'));
    $this->assertDatabaseMissing('sessions', ['id' => $otherSessionId]);
    $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    $this->assertGuest();
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('settings.account.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasErrors([
            'current_password' => 'Password saat ini tidak cocok.',
        ])
        ->assertRedirect(route('settings.account.edit'));
});

test('new password must be at least twelve characters', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('settings.account.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'short-pass',
            'password_confirmation' => 'short-pass',
        ]);

    $response
        ->assertSessionHasErrors([
            'password' => 'Password minimal 12 karakter.',
        ])
        ->assertRedirect(route('settings.account.edit'));

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('new password must be confirmed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('settings.account.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'different-password',
        ]);

    $response
        ->assertSessionHasErrors([
            'password' => 'Konfirmasi password tidak cocok.',
        ])
        ->assertRedirect(route('settings.account.edit'));
});

test('two factor setup endpoints return setup data', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->getJson(route('two-factor.qr-code'))
        ->assertOk()
        ->assertJsonStructure(['svg', 'url']);

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->getJson(route('two-factor.secret-key'))
        ->assertOk()
        ->assertJsonPath('secretKey', 'secret');

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->getJson(route('two-factor.recovery-codes'))
        ->assertOk()
        ->assertJson(['recovery-code-1']);
});

test('two factor authentication can be enabled pending confirmation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->from(route('settings.account.edit'))
        ->post(route('two-factor.enable'))
        ->assertRedirect(route('settings.account.edit'));

    $user->refresh();

    expect($user->two_factor_secret)->not->toBeNull();
    expect($user->two_factor_recovery_codes)->not->toBeNull();
    expect($user->two_factor_confirmed_at)->toBeNull();
});

test('two factor authentication confirmation rejects invalid code', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
    ])->save();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->from(route('settings.account.edit'))
        ->post(route('two-factor.confirm'), ['code' => '000000'])
        ->assertSessionHasErrors(
            ['code' => 'Kode autentikasi tidak valid.'],
            null,
            'confirmTwoFactorAuthentication',
        );

    expect($user->refresh()->two_factor_confirmed_at)->toBeNull();
});

test('two factor authentication confirmation accepts valid code', function () {
    $user = User::factory()->create();
    $secret = 'JBSWY3DPEHPK3PXP';
    $user->forceFill([
        'two_factor_secret' => encrypt($secret),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
    ])->save();

    $code = app(Google2FA::class)->getCurrentOtp($secret);

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->from(route('settings.account.edit'))
        ->post(route('two-factor.confirm'), ['code' => $code])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.account.edit'));

    expect($user->refresh()->two_factor_confirmed_at)->not->toBeNull();
});

test('disabling two factor authentication is closed', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete('/user/two-factor-authentication')
        ->assertNotFound();

    $user->refresh();

    expect($user->two_factor_secret)->not->toBeNull();
    expect($user->two_factor_recovery_codes)->not->toBeNull();
    expect($user->two_factor_confirmed_at)->not->toBeNull();
});
