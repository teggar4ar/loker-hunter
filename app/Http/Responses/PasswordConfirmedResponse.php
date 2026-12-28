<?php

namespace App\Http\Responses;

use App\Support\FixedWindowFailureLimiter;
use Illuminate\Http\Request;
use Laravel\Fortify\Http\Responses\PasswordConfirmedResponse as FortifyPasswordConfirmedResponse;

class PasswordConfirmedResponse extends FortifyPasswordConfirmedResponse
{
    public function __construct(private readonly FixedWindowFailureLimiter $limiter) {}

    /**
     * Create an HTTP response that represents the object.
     *
     * @param  Request  $request
     */
    public function toResponse($request)
    {
        $this->limiter->reset('confirm-password', (string) $request->ip());

        return parent::toResponse($request);
    }
}
