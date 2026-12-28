<?php

namespace App\Http\Responses;

use App\Support\FixedWindowFailureLimiter;
use Illuminate\Http\Request;
use Laravel\Fortify\Http\Responses\FailedPasswordConfirmationResponse as FortifyFailedPasswordConfirmationResponse;

class FailedPasswordConfirmationResponse extends FortifyFailedPasswordConfirmationResponse
{
    public function __construct(private readonly FixedWindowFailureLimiter $limiter) {}

    /**
     * Create an HTTP response that represents the object.
     *
     * @param  Request  $request
     */
    public function toResponse($request)
    {
        $this->limiter->recordFailure('confirm-password', (string) $request->ip());

        return parent::toResponse($request);
    }
}
