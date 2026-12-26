<?php

namespace App\Console\Commands;

use App\Models\SetupCode;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('setup-code:issue')]
#[Description('Terbitkan kode setup akun pertama')]
class IssueSetupCode extends Command
{
    public function handle(): int
    {
        $code = bin2hex(random_bytes(16));

        $issued = DB::transaction(function () use ($code): bool {
            if (User::query()->exists()) {
                return false;
            }

            SetupCode::query()
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            SetupCode::query()->create([
                'code_hash' => hash('sha256', $code),
                'purpose' => 'create_account',
            ]);

            return true;
        });

        if (! $issued) {
            $this->error('Akun sudah ada; kode setup tidak diterbitkan.');

            return self::FAILURE;
        }

        $this->line('Kode setup: '.$code);

        return self::SUCCESS;
    }
}
