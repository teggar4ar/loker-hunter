<?php

namespace App\Http\Responses;

use App\Support\FixedWindowFailureLimiter;
use App\Support\SafeNextPath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;

class TwoFactorLoginResponse implements TwoFactorLoginResponseContract
{
    public function __construct(private readonly FixedWindowFailureLimiter $limiter) {}

    /**
     * Create an HTTP response that represents the object.
     *
     * @param  Request  $request
     */
    public function toResponse($request): mixed
    {
        $this->limiter->reset('two-factor', (string) $request->ip());

        $safeNext = SafeNextPath::resolveOrEmpty($request->session()->pull('login.next'));

        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        if ($safeNext !== '') {
            return redirect()->to($safeNext);
        }

        return redirect()->intended(Fortify::redirects('login'));
    }
}
