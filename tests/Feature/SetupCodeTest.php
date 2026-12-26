<?php

use App\Models\SetupCode;
use App\Models\User;
use Illuminate\Database\QueryException;

test('setup codes allow only one active code per purpose', function () {
    $code = SetupCode::factory()->create([
        'code_hash' => hash('sha256', 'setup-code'),
    ]);

    expect($code->used_at)->toBeNull();
    expect($code->fresh()?->code_hash)->toBe(hash('sha256', 'setup-code'));

    expect(fn () => SetupCode::factory()->create())
        ->toThrow(QueryException::class);

    $code->update(['used_at' => now()]);

    expect(SetupCode::factory()->create())->toBeInstanceOf(SetupCode::class);
});

test('user factory creates an active account with a lowercase username', function () {
    $user = User::factory()->create();

    expect($user->login_enabled)->toBeTrue();
    expect($user->username)->toBe(strtolower($user->username));
    expect($user->password)->toStartWith('$argon2id$');
});
