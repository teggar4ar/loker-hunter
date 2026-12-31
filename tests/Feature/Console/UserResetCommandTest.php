<?php

use App\Models\SetupCode;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Fortify\Features;
use PragmaRX\Google2FA\Google2FA;

function resetOutputCode(string $output): string
{
    preg_match('/Kode setup: ([0-9a-f]{32})/', $output, $matches);
    expect($matches[1] ?? null)->not->toBeNull();

    return $matches[1] ?? '';
}

function seedResetSession(User $user): string
{
    $sessionId = Str::random(40);

    DB::table('sessions')->insert([
        'id' => $sessionId,
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test-device',
        'payload' => base64_encode(''),
        'last_activity' => time(),
    ]);

    return $sessionId;
}

test('user:reset clears account access data and prints a new reset setup code', function () {
    config(['session.driver' => 'database']);

    $oldCode = SetupCode::factory()->create([
        'code_hash' => hash('sha256', '0123456789abcdef0123456789abcdef'),
        'purpose' => 'create_account',
    ]);
    $user = User::factory()->withTwoFactor()->create();
    seedResetSession($user);

    $exitCode = Artisan::call('user:reset');
    $output = Artisan::output();
    $code = resetOutputCode($output);

    expect($exitCode)->toBe(0);
    expect($code)->toHaveLength(32);

    $user->refresh();

    expect($user->login_enabled)->toBeFalse();
    expect($user->two_factor_secret)->toBeNull();
    expect($user->two_factor_recovery_codes)->toBeNull();
    expect($user->two_factor_confirmed_at)->toBeNull();

    $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    expect($oldCode->fresh()?->used_at)->not->toBeNull();

    $storedCode = SetupCode::query()->whereNull('used_at')->sole();

    expect($storedCode->purpose)->toBe('reset');
    expect($storedCode->code_hash)->toBe(hash('sha256', $code));
    expect($storedCode->code_hash)->not->toBe($code);
});

test('user:reset works without an existing user row', function () {
    $exitCode = Artisan::call('user:reset');
    $code = resetOutputCode(Artisan::output());

    expect($exitCode)->toBe(0);
    expect(User::query()->count())->toBe(0);
    expect(SetupCode::query()->sole())
        ->purpose->toBe('reset')
        ->used_at->toBeNull()
        ->code_hash->toBe(hash('sha256', $code));
});

test('user:reset is idempotent and invalidates the previous reset code', function () {
    User::factory()->create();

    expect(Artisan::call('user:reset'))->toBe(0);
    $firstCode = resetOutputCode(Artisan::output());

    expect(Artisan::call('user:reset'))->toBe(0);
    $secondCode = resetOutputCode(Artisan::output());

    $codes = SetupCode::query()->orderBy('id')->get();

    expect($firstCode)->not->toBe($secondCode);
    expect($codes)->toHaveCount(2);
    expect($codes[0]->used_at)->not->toBeNull();
    expect($codes[0]->code_hash)->toBe(hash('sha256', $firstCode));
    expect($codes[1]->used_at)->toBeNull();
    expect($codes[1]->purpose)->toBe('reset');
    expect($codes[1]->code_hash)->toBe(hash('sha256', $secondCode));
});

test('setup-code:issue does not replace the reset code once a user row exists', function () {
    $user = User::factory()->create();

    expect(Artisan::call('user:reset'))->toBe(0);
    $resetCode = resetOutputCode(Artisan::output());
    $active = SetupCode::query()->whereNull('used_at')->sole();

    expect(Artisan::call('setup-code:issue'))->toBe(1);
    expect(Artisan::output())->toContain('Akun sudah ada');
    expect(SetupCode::query()->whereNull('used_at')->sole()->is($active))->toBeTrue();
    expect($active->code_hash)->toBe(hash('sha256', $resetCode));
    expect($user->refresh()->login_enabled)->toBeFalse();
});

test('user:reset rolls back all changes when issuing the new setup code fails', function () {
    config(['session.driver' => 'database']);

    $oldCode = SetupCode::factory()->create([
        'code_hash' => hash('sha256', '0123456789abcdef0123456789abcdef'),
        'purpose' => 'create_account',
    ]);
    $user = User::factory()->withTwoFactor()->create();
    $sessionId = seedResetSession($user);

    SetupCode::creating(function (): void {
        throw new RuntimeException('gagal menerbitkan kode');
    });

    try {
        expect(fn () => Artisan::call('user:reset'))
            ->toThrow(RuntimeException::class, 'gagal menerbitkan kode');
    } finally {
        SetupCode::flushEventListeners();
    }

    $user->refresh();

    expect($user->login_enabled)->toBeTrue();
    expect($user->two_factor_secret)->not->toBeNull();
    expect($user->two_factor_recovery_codes)->not->toBeNull();
    expect($user->two_factor_confirmed_at)->not->toBeNull();
    $this->assertDatabaseHas('sessions', ['id' => $sessionId]);
    expect($oldCode->fresh()?->used_at)->toBeNull();
    expect(SetupCode::query()->count())->toBe(1);
});

test('user reset cycle restores the account without a session and allows re-enrolling two factor authentication', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    $oldPlain = '0123456789abcdef0123456789abcdef';
    $oldCode = SetupCode::factory()->create([
        'code_hash' => hash('sha256', $oldPlain),
        'purpose' => 'create_account',
    ]);
    $user = User::factory()->withTwoFactor()->create([
        'username' => 'lama',
        'password' => Hash::make('password-lama-123'),
    ]);
    seedResetSession($user);

    expect(Artisan::call('user:reset'))->toBe(0);
    $newCode = resetOutputCode(Artisan::output());

    expect($oldCode->fresh()?->used_at)->not->toBeNull();

    $this->get(route('setup.show'))->assertOk();

    $this->from(route('setup.show'))
        ->post(route('setup.store'), [
            'code' => $oldPlain,
            'username' => 'baru',
            'password' => 'password-baru-123',
        ])
        ->assertSessionHasErrors('code');

    expect($user->refresh()->login_enabled)->toBeFalse();

    $this->from(route('setup.show'))
        ->post(route('setup.store'), [
            'code' => $newCode,
            'username' => 'baru',
            'password' => 'password-baru-123',
        ])
        ->assertRedirect(route('login'));

    $this->assertGuest();

    $user->refresh();

    expect($user->username)->toBe('baru');
    expect($user->login_enabled)->toBeTrue();
    expect(Hash::check('password-baru-123', $user->password))->toBeTrue();
    expect(Hash::check('password-lama-123', $user->password))->toBeFalse();
    expect($user->two_factor_secret)->toBeNull();
    expect($user->two_factor_recovery_codes)->toBeNull();
    expect($user->two_factor_confirmed_at)->toBeNull();
    expect(SetupCode::query()->whereNull('used_at')->exists())->toBeFalse();

    $this->from(route('login'))
        ->post(route('login.store'), [
            'username' => 'lama',
            'password' => 'password-lama-123',
        ])
        ->assertSessionHasErrors('username');
    $this->assertGuest();

    $this->post(route('login.store'), [
        'username' => 'baru',
        'password' => 'password-baru-123',
    ])->assertRedirect(route('home', absolute: false));
    $this->assertAuthenticatedAs($user);

    $csrfToken = $this->app['session']->token();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->withHeader('X-CSRF-TOKEN', $csrfToken)
        ->from(route('settings.account.edit'))
        ->post(route('two-factor.enable'))
        ->assertRedirect(route('settings.account.edit'));

    $user->refresh();

    expect($user->two_factor_secret)->not->toBeNull();
    expect($user->two_factor_recovery_codes)->not->toBeNull();
    expect($user->two_factor_confirmed_at)->toBeNull();

    $secret = decrypt($user->two_factor_secret);
    $code = app(Google2FA::class)->getCurrentOtp($secret);

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->withHeader('X-CSRF-TOKEN', $this->app['session']->token())
        ->from(route('settings.account.edit'))
        ->post(route('two-factor.confirm'), ['code' => $code])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.account.edit'));

    expect($user->refresh()->two_factor_confirmed_at)->not->toBeNull();
});
