<?php

namespace App\Console\Commands;

use App\Models\SetupCode;
use App\Models\User;
use App\Support\SessionRevoker;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('user:reset')]
#[Description('Nonaktifkan akun, hapus verifikasi dua faktor, dan terbitkan kode setup pemulihan')]
class ResetUser extends Command
{
    public function handle(SessionRevoker $sessions): int
    {
        $code = bin2hex(random_bytes(16));

        DB::transaction(function () use ($code, $sessions): void {
            SetupCode::query()
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            $user = User::query()->orderBy('id')->lockForUpdate()->first();

            if ($user instanceof User) {
                $sessions->revoke($user);

                $user->forceFill([
                    'two_factor_secret' => null,
                    'two_factor_recovery_codes' => null,
                    'two_factor_confirmed_at' => null,
                    'login_enabled' => false,
                ])->save();
            }

            SetupCode::query()->create([
                'code_hash' => hash('sha256', $code),
                'purpose' => 'reset',
            ]);
        });

        $this->line('Kode setup: '.$code);

        return self::SUCCESS;
    }
}
