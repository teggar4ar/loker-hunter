<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication as FortifyConfirmTwoFactorAuthentication;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Fortify;

class ConfirmTwoFactorAuthentication extends FortifyConfirmTwoFactorAuthentication
{
    /**
     * Confirm the two factor authentication configuration for the user.
     *
     * @param  mixed  $user
     * @param  mixed  $code
     *
     * @throws ValidationException
     */
    public function __invoke($user, $code): void
    {
        $secret = $user instanceof User ? $user->two_factor_secret : null;
        $decrypted =
            is_string($secret) && $secret !== ''
                ? Fortify::currentEncrypter()->decrypt($secret)
                : null;

        if (
            ! $user instanceof User ||
            ! is_string($code) ||
            $code === '' ||
            ! is_string($decrypted) ||
            ! $this->provider->verify($decrypted, $code)
        ) {
            throw ValidationException::withMessages([
                'code' => ['Kode autentikasi tidak valid.'],
            ])->errorBag('confirmTwoFactorAuthentication');
        }

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
        ])->save();

        TwoFactorAuthenticationConfirmed::dispatch($user);
    }
}
