<?php

namespace App\Settings;

use App\Models\Secret;
use Illuminate\Support\Facades\Crypt;

final class SecretWriter
{
    public function put(string $key, string $value): void
    {
        Secret::query()->updateOrCreate(
            ['key' => $key],
            ['ciphertext' => Crypt::encrypt($value)],
        );
    }

    public function forget(string $key): void
    {
        Secret::query()->whereKey($key)->delete();
    }

    public function exists(string $key): bool
    {
        return Secret::query()->whereKey($key)->exists();
    }
}
