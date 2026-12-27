<?php

namespace App\Providers;

use App\Actions\Fortify\UpdateUserPassword;
use App\Http\Responses\FailedTwoFactorLoginResponse as AppFailedTwoFactorLoginResponse;
use App\Http\Responses\LoginResponse as AppLoginResponse;
use App\Http\Responses\PasswordUpdateResponse as AppPasswordUpdateResponse;
use App\Models\User;
use App\Support\SafeNextPath;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\PasswordUpdateResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PasswordUpdateResponse::class, AppPasswordUpdateResponse::class);
        $this->app->singleton(FailedTwoFactorLoginResponse::class, AppFailedTwoFactorLoginResponse::class);
        $this->app->singleton(LoginResponse::class, AppLoginResponse::class);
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
                ->where('username', Str::lower(trim($username)))
                ->first();

            if (! $user instanceof User || ! $user->login_enabled) {
                return null;
            }

            return Hash::check($password, $user->password) ? $user : null;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(function (Request $request) {
            $next = $request->query('next');

            return Inertia::render('auth/login', [
                'status' => $request->session()->get('status'),
                'next' => is_string($next) ? SafeNextPath::resolve($next, '') : '',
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
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
    }
}
