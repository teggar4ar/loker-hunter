<?php

namespace App\Http\Requests;

use App\Support\FixedWindowFailureLimiter;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest as FortifyTwoFactorLoginRequest;

class TwoFactorLoginRequest extends FortifyTwoFactorLoginRequest
{
    public function __construct(private readonly FixedWindowFailureLimiter $limiter)
    {
        parent::__construct();
    }

    /**
     * Handle a failed validation attempt.
     *
     * @throws ValidationException
     */
    protected function failedValidation(Validator $validator): void
    {
        $this->limiter->recordFailure(
            FixedWindowFailureLimiter::SCOPE_TWO_FACTOR,
            (string) $this->ip(),
        );

        parent::failedValidation($validator);
    }
}
