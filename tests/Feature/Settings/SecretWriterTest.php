<?php

use App\Models\Secret;
use App\Settings\SecretWriter;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

test('writer encrypts secret before storing', function () {
    $writer = new SecretWriter;

    $writer->put('llm:api_key', 'sk-rahasia-123');

    $secret = Secret::query()->findOrFail('llm:api_key');

    expect($secret->ciphertext)->not->toBe('sk-rahasia-123');
    expect($secret->ciphertext)->not->toContain('sk-rahasia-123');
    expect(decrypt($secret->ciphertext))->toBe('sk-rahasia-123');
});

test('writer overwrites existing secret ciphertext', function () {
    $writer = new SecretWriter;

    $writer->put('llm:api_key', 'nilai-lama');
    $writer->put('llm:api_key', 'nilai-baru');

    expect(Secret::query()->count())->toBe(1);
    expect(decrypt(Secret::query()->findOrFail('llm:api_key')->ciphertext))->toBe('nilai-baru');
});

test('forget removes a secret and tolerates missing keys', function () {
    $writer = new SecretWriter;

    $writer->put('smtp:password', 'rahasia');
    $writer->forget('smtp:password');
    $writer->forget('smtp:password');

    expect(Secret::query()->count())->toBe(0);
    expect($writer->exists('smtp:password'))->toBeFalse();
});

test('exists returns false for missing secret', function () {
    expect((new SecretWriter)->exists('llm:api_key'))->toBeFalse();
});

test('exists returns true even when ciphertext cannot be decrypted', function () {
    Secret::factory()->create(['key' => 'llm:api_key', 'ciphertext' => 'bukan-ciphertext-valid']);

    expect((new SecretWriter)->exists('llm:api_key'))->toBeTrue();
});

test('secret value is never written to logs or serialized', function () {
    $messages = [];
    Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$messages): void {
        $messages[] = $event->message.' '.json_encode($event->context);
    });

    $writer = new SecretWriter;

    Log::info('penanda-log-uji');
    $writer->put('llm:api_key', 'sk-super-rahasia');

    $secret = Secret::query()->findOrFail('llm:api_key');
    $serialized = json_encode($secret);
    $logOutput = implode("\n", $messages);

    $writer->forget('llm:api_key');

    expect($logOutput)->toContain('penanda-log-uji');
    expect($logOutput)->not->toContain('sk-super-rahasia');
    expect($serialized)->not->toContain('sk-super-rahasia');
    expect($serialized)->not->toContain($secret->ciphertext);
    expect($secret->toArray())->not->toHaveKey('ciphertext');
});
