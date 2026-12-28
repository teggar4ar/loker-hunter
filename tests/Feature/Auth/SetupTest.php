<?php

use App\Models\SetupCode;
use App\Models\User;
use App\Support\FixedWindowFailureLimiter;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Testing\AssertableInertia as Assert;

function activeSetupCode(string $code = '0123456789abcdef0123456789abcdef'): SetupCode
{
    return SetupCode::factory()->create([
        'code_hash' => hash('sha256', $code),
        'purpose' => 'create_account',
    ]);
}

/**
 * @return array{code: string, username: string, password: string}
 */
function setupPayload(string $code, string $username = 'Pemilik', string $password = 'password-123'): array
{
    return [
        'code' => $code,
        'username' => $username,
        'password' => $password,
    ];
}

test('setup returns 404 when there is no active code', function () {
    $this->get(route('setup.show'))->assertNotFound();
    $this->post(route('setup.store'), setupPayload('0123456789abcdef0123456789abcdef'))
        ->assertNotFound();
    expect(User::query()->count())->toBe(0);
});

test('setup returns 404 when the code is already used or replaced', function () {
    $code = activeSetupCode();
    $code->update(['used_at' => now()]);

    $this->get(route('setup.show'))->assertNotFound();
    $this->post(route('setup.store'), setupPayload('0123456789abcdef0123456789abcdef'))
        ->assertNotFound();
    expect(User::query()->count())->toBe(0);
});

test('setup returns 404 when an active account already exists', function () {
    activeSetupCode();
    User::factory()->create(['login_enabled' => true]);

    $this->get(route('setup.show'))->assertNotFound();
    $this->post(route('setup.store'), setupPayload('0123456789abcdef0123456789abcdef'))
        ->assertNotFound();
});

test('setup renders the setup form without exposing the plaintext code', function () {
    $plain = '0123456789abcdef0123456789abcdef';
    activeSetupCode($plain);

    $response = $this->get(route('setup.show'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/setup')
            ->where('passwordRules', fn (string $rules) => str_contains($rules, 'minlength: 12')));
    expect($response->getContent())->not->toContain($plain);
});

test('setup stays available when the existing account is inactive', function () {
    activeSetupCode();
    User::factory()->create(['login_enabled' => false]);

    $this->get(route('setup.show'))->assertOk();
});

test('guests can create the first account with an active setup code', function () {
    $plain = '0123456789abcdef0123456789abcdef';
    $code = activeSetupCode($plain);
    $password = 'password-123';

    $response = $this->from(route('setup.show'))
        ->post(route('setup.store'), setupPayload($plain, 'Pemilik', $password));

    $response->assertRedirect('/login');
    $response->assertSessionMissing(Auth::guard('web')->getName());
    $response->assertSessionMissing('login.id');
    $this->assertGuest();

    $user = User::query()->sole();
    expect($user->username)->toBe('pemilik');
    expect($user->login_enabled)->toBeTrue();
    expect($user->password)->toStartWith('$argon2id$');
    expect(Hash::check($password, $user->password))->toBeTrue();
    expect($user->two_factor_secret)->toBeNull();
    expect($user->two_factor_recovery_codes)->toBeNull();
    expect($user->two_factor_confirmed_at)->toBeNull();
    expect($code->fresh()?->used_at)->not->toBeNull();
});

test('setup updates and reactivates an existing inactive account', function () {
    $plain = '0123456789abcdef0123456789abcdef';
    $code = activeSetupCode($plain);
    $existing = User::factory()->create([
        'username' => 'lama',
        'password' => Hash::make('password-lama-123'),
        'login_enabled' => false,
    ]);

    $response = $this->from(route('setup.show'))
        ->post(route('setup.store'), setupPayload($plain, 'Baru', 'password-baru-123'));

    $response->assertRedirect('/login');
    $this->assertGuest();

    $existing->refresh();
    expect(User::query()->count())->toBe(1);
    expect($existing->username)->toBe('baru');
    expect($existing->login_enabled)->toBeTrue();
    expect(Hash::check('password-baru-123', $existing->password))->toBeTrue();
    expect($code->fresh()?->used_at)->not->toBeNull();
});

test('setup rejects a wrong code and keeps the active code usable', function () {
    $plain = '0123456789abcdef0123456789abcdef';
    $code = activeSetupCode($plain);

    $response = $this->from(route('setup.show'))
        ->post(route('setup.store'), setupPayload('ffffffffffffffffffffffffffffffff'));

    $response->assertSessionHasErrors('code');
    expect(User::query()->count())->toBe(0);
    expect($code->fresh()?->used_at)->toBeNull();

    $this->from(route('setup.show'))
        ->post(route('setup.store'), setupPayload($plain))
        ->assertRedirect('/login');

    expect(User::query()->count())->toBe(1);
});

test('setup rejects a replaced code but accepts the new active code', function () {
    $oldPlain = '0123456789abcdef0123456789abcdef';
    $newPlain = 'fedcba9876543210fedcba9876543210';
    $old = activeSetupCode($oldPlain);
    $old->update(['used_at' => now()]);
    $new = SetupCode::factory()->create([
        'code_hash' => hash('sha256', $newPlain),
        'purpose' => 'create_account',
    ]);

    $this->from(route('setup.show'))
        ->post(route('setup.store'), setupPayload($oldPlain))
        ->assertSessionHasErrors('code');

    expect(User::query()->count())->toBe(0);
    expect($new->fresh()?->used_at)->toBeNull();

    $this->from(route('setup.show'))
        ->post(route('setup.store'), setupPayload($newPlain))
        ->assertRedirect('/login');

    expect(User::query()->count())->toBe(1);
    expect($new->fresh()?->used_at)->not->toBeNull();
});

test('setup validates username and password of at least twelve characters', function () {
    $plain = '0123456789abcdef0123456789abcdef';
    $code = activeSetupCode($plain);

    $this->from(route('setup.show'))
        ->post(route('setup.store'), [
            'code' => $plain,
            'username' => '',
            'password' => str_repeat('a', 11),
        ])
        ->assertSessionHasErrors([
            'username' => 'Username wajib diisi.',
            'password' => 'Password minimal 12 karakter.',
        ]);

    expect(User::query()->count())->toBe(0);
    expect($code->fresh()?->used_at)->toBeNull();
});

test('setup blocks the sixth attempt per ip for a fixed fifteen minute window', function () {
    $plain = '0123456789abcdef0123456789abcdef';
    $code = activeSetupCode($plain);
    $ip = '203.0.113.60';
    $this->travelTo(now()->startOfSecond());

    foreach (range(1, 5) as $_) {
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('setup.show'))
            ->post(route('setup.store'), setupPayload('ffffffffffffffffffffffffffffffff'))
            ->assertSessionHasErrors(['code' => 'Kode setup tidak valid.']);
    }

    $this->travel(800)->seconds();

    $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('setup.store'), [])
        ->assertTooManyRequests();

    $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('setup.store'), setupPayload($plain))
        ->assertTooManyRequests();

    expect(User::query()->count())->toBe(0);
    expect($code->fresh()?->used_at)->toBeNull();

    $this->travel(100)->seconds();

    $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('setup.store'), setupPayload($plain))
        ->assertRedirect('/login');

    expect(User::query()->count())->toBe(1);
});

test('setup counts validation failures toward the limiter', function () {
    $plain = '0123456789abcdef0123456789abcdef';
    activeSetupCode($plain);
    $ip = '203.0.113.62';
    $this->travelTo(now()->startOfSecond());

    foreach (range(1, 5) as $_) {
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('setup.show'))
            ->post(route('setup.store'), setupPayload($plain, 'Pemilik', 'pendek'))
            ->assertSessionHasErrors('password');
    }

    $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('setup.store'), setupPayload($plain))
        ->assertTooManyRequests();

    expect(User::query()->count())->toBe(0);
});

test('setup resets the limiter after a successful submission', function () {
    $plain = '0123456789abcdef0123456789abcdef';
    activeSetupCode($plain);
    $ip = '203.0.113.61';
    $limiter = app(FixedWindowFailureLimiter::class);

    foreach (range(1, 2) as $_) {
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('setup.show'))
            ->post(route('setup.store'), setupPayload('ffffffffffffffffffffffffffffffff'))
            ->assertSessionHasErrors('code');
    }

    expect($limiter->failures(FixedWindowFailureLimiter::SCOPE_SETUP, $ip))->toBe(2);

    $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('setup.store'), setupPayload($plain))
        ->assertRedirect('/login');

    expect($limiter->failures(FixedWindowFailureLimiter::SCOPE_SETUP, $ip))->toBe(0);
    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_SETUP, $ip))->toBeFalse();
});

test('setup limits by real client ip and ignores spoofed headers from outside the proxy', function () {
    $plain = '0123456789abcdef0123456789abcdef';
    activeSetupCode($plain);
    $ip = '198.51.100.30';

    foreach (range(1, 5) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.'.$attempt])
            ->from(route('setup.show'))
            ->post(route('setup.store'), setupPayload('ffffffffffffffffffffffffffffffff'))
            ->assertSessionHasErrors('code');
    }

    $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.99'])
        ->post(route('setup.store'), setupPayload($plain))
        ->assertTooManyRequests();

    expect(User::query()->count())->toBe(0);
});

test('setup returns 404 when the active code is used before the transaction', function () {
    $plain = '0123456789abcdef0123456789abcdef';
    $code = activeSetupCode($plain);

    Password::defaults(fn (): Password => Password::min(12)->rules([
        function (string $attribute, mixed $value, Closure $fail): void {
            SetupCode::query()->update(['used_at' => now()]);
        },
    ]));

    $this->from(route('setup.show'))
        ->post(route('setup.store'), setupPayload($plain))
        ->assertNotFound();

    expect(User::query()->count())->toBe(0);
    expect($code->fresh()?->used_at)->not->toBeNull();
});

test('setup returns 404 when an active account appears before the transaction', function () {
    $plain = '0123456789abcdef0123456789abcdef';
    $code = activeSetupCode($plain);

    Password::defaults(fn (): Password => Password::min(12)->rules([
        function (string $attribute, mixed $value, Closure $fail): void {
            User::factory()->create(['login_enabled' => true]);
        },
    ]));

    $this->from(route('setup.show'))
        ->post(route('setup.store'), setupPayload($plain))
        ->assertNotFound();

    expect(User::query()->count())->toBe(1);
    expect($code->fresh()?->used_at)->toBeNull();
});

test('setup rejects a second request with the same code after the first succeeds', function () {
    $plain = '0123456789abcdef0123456789abcdef';
    $code = activeSetupCode($plain);

    $this->from(route('setup.show'))
        ->post(route('setup.store'), setupPayload($plain, 'pertama'))
        ->assertRedirect('/login');

    $this->post(route('setup.store'), setupPayload($plain, 'kedua'))
        ->assertNotFound();

    expect(User::query()->count())->toBe(1);
    expect(User::query()->sole()->username)->toBe('pertama');
    expect($code->fresh()?->used_at)->not->toBeNull();
});

test('setup rolls back the account when marking the code used fails', function () {
    $plain = '0123456789abcdef0123456789abcdef';
    $code = activeSetupCode($plain);

    SetupCode::updating(function (): void {
        throw new RuntimeException('gagal memperbarui kode');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->from(route('setup.show'))
        ->post(route('setup.store'), setupPayload($plain)))
        ->toThrow(RuntimeException::class);

    expect(User::query()->count())->toBe(0);
    expect($code->fresh()?->used_at)->toBeNull();
});
