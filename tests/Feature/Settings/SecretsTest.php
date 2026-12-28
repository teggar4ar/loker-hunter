<?php

use App\Models\Secret;
use App\Settings\SecretReader;
use App\Settings\SecretWriter;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;

test('writer encrypts secret before storing and reader decrypts it', function () {
    $writer = new SecretWriter;
    $reader = new SecretReader(app());

    $writer->put('llm:api_key', 'sk-rahasia-123');

    $secret = Secret::query()->findOrFail('llm:api_key');

    expect($secret->ciphertext)->not->toBe('sk-rahasia-123');
    expect($secret->ciphertext)->not->toContain('sk-rahasia-123');
    expect(decrypt($secret->ciphertext))->toBe('sk-rahasia-123');
    expect($reader->reveal('llm:api_key'))->toBe('sk-rahasia-123');
});

test('writer overwrites existing secret ciphertext', function () {
    $writer = new SecretWriter;
    $reader = new SecretReader(app());

    $writer->put('llm:api_key', 'nilai-lama');
    $firstCiphertext = Secret::query()->findOrFail('llm:api_key')->ciphertext;

    $writer->put('llm:api_key', 'nilai-baru');

    expect(Secret::query()->count())->toBe(1);
    expect(Secret::query()->findOrFail('llm:api_key')->ciphertext)->not->toBe($firstCiphertext);
    expect($reader->reveal('llm:api_key'))->toBe('nilai-baru');
});

test('forget removes a secret and tolerates missing keys', function () {
    $writer = new SecretWriter;

    $writer->put('smtp:password', 'rahasia');
    $writer->forget('smtp:password');
    $writer->forget('smtp:password');

    expect(Secret::query()->count())->toBe(0);
    expect($writer->exists('smtp:password'))->toBeFalse();
});

test('exists checks presence without decrypting ciphertext', function () {
    $writer = new SecretWriter;

    expect($writer->exists('llm:api_key'))->toBeFalse();

    Secret::factory()->create(['key' => 'llm:api_key', 'ciphertext' => 'bukan-ciphertext-valid']);

    expect($writer->exists('llm:api_key'))->toBeTrue();
});

test('reader returns null when secret does not exist', function () {
    $reader = new SecretReader(app());

    expect($reader->reveal('llm:api_key'))->toBeNull();
});

test('reader decrypts secret created by factory', function () {
    Secret::factory()->create(['key' => 'smtp:password', 'ciphertext' => encrypt('rahasia')]);

    expect((new SecretReader(app()))->reveal('smtp:password'))->toBe('rahasia');
});

test('secret value is never written to logs or serialized', function () {
    $messages = [];
    Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$messages): void {
        $messages[] = $event->message.' '.json_encode($event->context);
    });

    $writer = new SecretWriter;
    $reader = new SecretReader(app());

    $writer->put('llm:api_key', 'sk-super-rahasia');
    $reader->reveal('llm:api_key');
    $writer->forget('llm:api_key');

    expect(implode("\n", $messages))->not->toContain('sk-super-rahasia');
});
