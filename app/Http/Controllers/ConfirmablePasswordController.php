<?php

namespace App\Http\Controllers;

use App\Support\FixedWindowFailureLimiter;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Http\Controllers\ConfirmablePasswordController as FortifyConfirmablePasswordController;

class ConfirmablePasswordController extends FortifyConfirmablePasswordController
{
    public function __construct(
        StatefulGuard $guard,
        private readonly FixedWindowFailureLimiter $limiter,
    ) {
        parent::__construct($guard);
    }

    public function store(Request $request): Responsable
    {
        try {
            return parent::store($request);
        } catch (ValidationException $exception) {
            $this->limiter->recordFailure(
                FixedWindowFailureLimiter::SCOPE_CONFIRM_PASSWORD,
                (string) $request->ip(),
            );

            throw $exception;
        }
    }
}
