<?php

use App\Models\SetupCode;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

function issuedSetupCode(string $output): string
{
    preg_match('/Kode setup: ([0-9a-f]{32})/', $output, $matches);
    expect($matches[1] ?? null)->not->toBeNull();

    return $matches[1] ?? '';
}

test('setup-code:issue prints a 128-bit code and stores only its sha256 hash', function () {
    $exitCode = Artisan::call('setup-code:issue');
    $output = Artisan::output();
    $code = issuedSetupCode($output);

    expect($exitCode)->toBe(0);
    expect($code)->toHaveLength(32);
    expect(SetupCode::query()->count())->toBe(1);
    expect(SetupCode::query()->sole())
        ->purpose->toBe('create_account')
        ->used_at->toBeNull()
        ->code_hash->toBe(hash('sha256', $code));
    expect(SetupCode::query()->sole()->code_hash)->not->toBe($code);
});

test('setup-code:issue replaces the previous active code when no users exist', function () {
    expect(Artisan::call('setup-code:issue'))->toBe(0);
    $firstCode = issuedSetupCode(Artisan::output());

    expect(Artisan::call('setup-code:issue'))->toBe(0);
    $secondCode = issuedSetupCode(Artisan::output());

    $codes = SetupCode::query()->orderBy('id')->get();
    expect($firstCode)->not->toBe($secondCode);
    expect($codes)->toHaveCount(2);
    expect($codes[0]->used_at)->not->toBeNull();
    expect($codes[0]->code_hash)->toBe(hash('sha256', $firstCode));
    expect($codes[1]->used_at)->toBeNull();
    expect($codes[1]->code_hash)->toBe(hash('sha256', $secondCode));
});

test('setup-code:issue rejects issuance when a user row already exists', function () {
    $existing = SetupCode::factory()->create([
        'code_hash' => hash('sha256', 'existing-code'),
        'purpose' => 'create_account',
    ]);
    User::factory()->create();

    $exitCode = Artisan::call('setup-code:issue');
    $output = Artisan::output();

    expect($exitCode)->toBe(1);
    expect($output)->toContain('Akun sudah ada');
    expect($output)->not->toContain('Kode setup:');
    expect(SetupCode::query()->count())->toBe(1);
    expect($existing->fresh()?->used_at)->toBeNull();
});
