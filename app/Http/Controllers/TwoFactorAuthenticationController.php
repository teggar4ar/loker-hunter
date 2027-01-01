<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticationController as FortifyTwoFactorAuthenticationController;

class TwoFactorAuthenticationController extends FortifyTwoFactorAuthenticationController
{
    /**
     * Enable two factor authentication only for accounts not yet confirmed.
     */
    public function store(Request $request, EnableTwoFactorAuthentication $enable): mixed
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->two_factor_confirmed_at === null, 404);
        $request->merge(['force' => false]);

        return parent::store($request, $enable);
    }
}
