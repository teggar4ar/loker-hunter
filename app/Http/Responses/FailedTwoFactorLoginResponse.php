<?php

namespace App\Http\Responses;

use App\Support\FixedWindowFailureLimiter;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse as FailedTwoFactorLoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class FailedTwoFactorLoginResponse implements FailedTwoFactorLoginResponseContract
{
    public function __construct(private readonly FixedWindowFailureLimiter $limiter) {}

    /**
     * Create an HTTP response that represents the object.
     *
     * @param  Request  $request
     *
     * @throws ValidationException
     */
    public function toResponse($request): Response
    {
        $this->limiter->recordFailure(
            FixedWindowFailureLimiter::SCOPE_TWO_FACTOR,
            (string) $request->ip(),
        );

        $message = __('The provided two factor authentication code was invalid.');

        if ($request->wantsJson()) {
            throw ValidationException::withMessages([
                'code' => [$message],
            ]);
        }

        return redirect()->route('two-factor.login')->withErrors(['code' => $message]);
    }
}
