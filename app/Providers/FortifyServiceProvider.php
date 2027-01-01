<?php

namespace App\Providers;

use App\Actions\Fortify\ConfirmTwoFactorAuthentication;
use App\Actions\Fortify\UpdateUserPassword;
use App\Http\Controllers\ConfirmablePasswordController as AppConfirmablePasswordController;
use App\Http\Controllers\TwoFactorAuthenticationController as AppTwoFactorAuthenticationController;
use App\Http\Requests\TwoFactorLoginRequest as AppTwoFactorLoginRequest;
use App\Http\Responses\FailedPasswordConfirmationResponse as AppFailedPasswordConfirmationResponse;
use App\Http\Responses\FailedTwoFactorLoginResponse as AppFailedTwoFactorLoginResponse;
use App\Http\Responses\LoginResponse as AppLoginResponse;
use App\Http\Responses\PasswordUpdateResponse as AppPasswordUpdateResponse;
use App\Http\Responses\TwoFactorLoginResponse as AppTwoFactorLoginResponse;
use App\Models\User;
use App\Support\FixedWindowFailureLimiter;
use App\Support\SafeNextPath;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication as FortifyConfirmTwoFactorAuthentication;
use Laravel\Fortify\Contracts\FailedPasswordConfirmationResponse;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\PasswordUpdateResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Controllers\ConfirmablePasswordController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticationController;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PasswordUpdateResponse::class, AppPasswordUpdateResponse::class);
        $this->app->singleton(FailedTwoFactorLoginResponse::class, AppFailedTwoFactorLoginResponse::class);
        $this->app->singleton(FailedPasswordConfirmationResponse::class, AppFailedPasswordConfirmationResponse::class);
        $this->app->singleton(LoginResponse::class, AppLoginResponse::class);
        $this->app->singleton(TwoFactorLoginResponse::class, AppTwoFactorLoginResponse::class);
        $this->app->bind(FortifyConfirmTwoFactorAuthentication::class, ConfirmTwoFactorAuthentication::class);
        $this->app->bind(ConfirmablePasswordController::class, AppConfirmablePasswordController::class);
        $this->app->bind(TwoFactorAuthenticationController::class, AppTwoFactorAuthenticationController::class);
        $this->app->bind(TwoFactorLoginRequest::class, AppTwoFactorLoginRequest::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);

        Fortify::authenticateUsing(function (Request $request): ?User {
            $username = $request->input(Fortify::username());
            $password = $request->input('password');

            if (! is_string($username) || ! is_string($password)) {
                return null;
            }

            $user = User::query()
                ->where('username', $username)
                ->first();

            if (! $user instanceof User || ! $user->login_enabled) {
                return null;
            }

            if (! Hash::check($password, $user->password)) {
                return null;
            }

            if (config('hashing.rehash_on_login', true) && Hash::needsRehash($user->password)) {
                $user->forceFill(['password' => $password])->save();
            }

            if ($request->hasSession()) {
                $safeNext = SafeNextPath::resolveOrEmpty($request->input('next'));

                if ($safeNext !== '') {
                    $request->session()->put('login.next', $safeNext);
                } else {
                    $request->session()->forget('login.next');
                }
            }

            return $user;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(function (Request $request) {
            return Inertia::render('auth/login', [
                'status' => $request->session()->get('status'),
                'next' => SafeNextPath::resolveOrEmpty($request->query('next')),
            ]);
        });

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        $limiter = $this->app->make(FixedWindowFailureLimiter::class);

        $scopes = [
            FixedWindowFailureLimiter::SCOPE_TWO_FACTOR,
            FixedWindowFailureLimiter::SCOPE_CONFIRM_PASSWORD,
        ];

        foreach ($scopes as $scope) {
            RateLimiter::for($scope, function (Request $request) use ($limiter, $scope) {
                $limiter->ensureNotBlocked($scope, (string) $request->ip());

                return Limit::none();
            });
        }
    }
}
