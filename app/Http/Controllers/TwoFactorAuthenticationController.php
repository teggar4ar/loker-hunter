<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticationController as FortifyTwoFactorAuthenticationController;

class TwoFactorAuthenticationController extends FortifyTwoFactorAuthenticationController
{
    /**
     * Re-enrollment is only allowed through user:reset, so confirmed accounts are rejected.
     */
    public function store(Request $request, EnableTwoFactorAuthentication $enable): mixed
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->two_factor_confirmed_at === null, 404);
        $request->merge(['force' => false]);

        return parent::store($request, $enable);
    }
}
