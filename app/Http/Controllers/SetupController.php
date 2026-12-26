<?php

namespace App\Http\Controllers;

use App\Models\SetupCode;
use App\Models\User;
use App\Support\FixedWindowFailureLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SetupController extends Controller
{
    private const string LIMITER_SCOPE = 'setup';

    /**
     * Show the first-account setup form.
     */
    public function show(): Response
    {
        abort_unless($this->isSetupAvailable(), 404);

        return Inertia::render('auth/setup');
    }

    /**
     * Create or reactivate the single account using an active setup code.
     */
    public function store(Request $request, FixedWindowFailureLimiter $limiter): RedirectResponse
    {
        abort_unless($this->isSetupAvailable(), 404);

        $ip = (string) $request->ip();
        $limiter->ensureNotBlocked(self::LIMITER_SCOPE, $ip);

        $code = $request->input('code');
        $username = $request->input('username');
        $password = $request->input('password');

        $validator = Validator::make([
            'code' => is_string($code) ? trim($code) : $code,
            'username' => is_string($username) ? Str::lower(trim($username)) : $username,
            'password' => $password,
        ], [
            'code' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255', Password::default()],
        ]);

        if ($validator->fails()) {
            $limiter->recordFailure(self::LIMITER_SCOPE, $ip);

            throw new ValidationException($validator);
        }

        /** @var array{code: string, username: string, password: string} $input */
        $input = $validator->validated();

        $result = DB::transaction(function () use ($input): string {
            if (User::query()->where('login_enabled', true)->lockForUpdate()->exists()) {
                return 'unavailable';
            }

            $codeHash = hash('sha256', $input['code']);
            $matched = null;

            foreach (SetupCode::query()->whereNull('used_at')->orderBy('id')->lockForUpdate()->get() as $candidate) {
                if (hash_equals($candidate->code_hash, $codeHash)) {
                    $matched = $candidate;
                }
            }

            if (! $matched instanceof SetupCode) {
                return 'invalid-code';
            }

            $user = User::query()->lockForUpdate()->first();

            if ($user instanceof User) {
                $user->forceFill([
                    'username' => $input['username'],
                    'password' => Hash::make($input['password']),
                    'login_enabled' => true,
                ])->save();
            } else {
                User::query()->create([
                    'username' => $input['username'],
                    'password' => Hash::make($input['password']),
                    'login_enabled' => true,
                ]);
            }

            $matched->forceFill(['used_at' => now()])->save();

            return 'ok';
        });

        if ($result === 'unavailable') {
            abort(404);
        }

        if ($result === 'invalid-code') {
            $limiter->recordFailure(self::LIMITER_SCOPE, $ip);

            throw ValidationException::withMessages([
                'code' => 'Kode setup tidak valid.',
            ]);
        }

        $limiter->reset(self::LIMITER_SCOPE, $ip);

        return redirect()->route('login');
    }

    private function isSetupAvailable(): bool
    {
        return SetupCode::query()->whereNull('used_at')->exists()
            && ! User::query()->where('login_enabled', true)->exists();
    }
}
