<?php

use App\Models\Secret;
use App\Settings\SecretReader;
use App\Settings\SecretWriter;

test('reader decrypts secret stored by writer', function () {
    (new SecretWriter)->put('llm:api_key', 'sk-rahasia-123');

    expect((new SecretReader(app()))->reveal('llm:api_key'))->toBe('sk-rahasia-123');
});

test('reader returns null when secret does not exist', function () {
    $reader = new SecretReader(app());

    expect($reader->reveal('llm:api_key'))->toBeNull();
});

test('reader decrypts secret created by factory', function () {
    Secret::factory()->create();

    expect((new SecretReader(app()))->reveal('smtp:password'))->toBe('rahasia');
});

test('decryption error does not leak secret value', function () {
    $writer = new SecretWriter;
    $reader = new SecretReader(app());

    $writer->put('llm:api_key', 'sk-rahasia-rusak');
    Secret::query()->whereKey('llm:api_key')->update(['ciphertext' => 'ciphertext-rusak']);

    $error = null;

    try {
        $reader->reveal('llm:api_key');
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }

    expect($error)->not->toBeNull();
    expect($error)->not->toContain('sk-rahasia-rusak');
    expect($error)->not->toContain('ciphertext-rusak');
});
