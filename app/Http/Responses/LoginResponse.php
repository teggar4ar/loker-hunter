<?php

namespace App\Http\Responses;

use App\Support\SafeNextPath;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;

class LoginResponse implements LoginResponseContract
{
    /**
     * Create an HTTP response that represents the object.
     *
     * @param  Request  $request
     */
    public function toResponse($request): mixed
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        $next = $request->input('next');
        $safeNext = is_string($next) ? SafeNextPath::resolve($next, '') : '';

        if ($safeNext !== '') {
            return redirect()->to($safeNext);
        }

        return redirect()->intended(Fortify::redirects('login'));
    }
}
