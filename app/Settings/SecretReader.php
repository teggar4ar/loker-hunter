<?php

namespace App\Settings;

use App\Models\Secret;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

final class SecretReader
{
    public function __construct(private readonly Application $app)
    {
        if (! $this->app->runningInConsole()) {
            throw new RuntimeException('SecretReader hanya tersedia untuk proses console.');
        }
    }

    public function reveal(string $key): ?string
    {
        $ciphertext = Secret::query()->whereKey($key)->value('ciphertext');

        if (! is_string($ciphertext)) {
            return null;
        }

        $value = Crypt::decrypt($ciphertext);

        if (! is_string($value)) {
            throw new RuntimeException('Nilai rahasia tidak valid.');
        }

        return $value;
    }
}
