<?php

use App\Models\SetupCode;
use Illuminate\Database\QueryException;

test('setup codes allow only one active code per purpose', function () {
    $code = SetupCode::factory()->create([
        'code_hash' => hash('sha256', 'setup-code'),
    ]);

    expect($code->used_at)->toBeNull();
    expect($code->fresh()?->code_hash)->toBe(hash('sha256', 'setup-code'));

    expect(fn () => SetupCode::factory()->create())
        ->toThrow(QueryException::class);

    $reset = SetupCode::factory()->create(['purpose' => 'reset']);

    expect($reset->fresh()?->purpose)->toBe('reset');

    expect(fn () => SetupCode::factory()->create(['purpose' => 'reset']))
        ->toThrow(QueryException::class);

    $code->update(['used_at' => now()]);

    expect(SetupCode::factory()->create())->toBeInstanceOf(SetupCode::class);
});
