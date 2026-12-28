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
    private const string RESULT_OK = 'ok';

    private const string RESULT_UNAVAILABLE = 'unavailable';

    private const string RESULT_INVALID_CODE = 'invalid-code';

    /**
     * Show the first-account setup form.
     */
    public function show(): Response
    {
        abort_unless($this->isSetupAvailable(), 404);

        return Inertia::render('auth/setup', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Create or reactivate the single account using an active setup code.
     */
    public function store(Request $request, FixedWindowFailureLimiter $limiter): RedirectResponse
    {
        abort_unless($this->isSetupAvailable(), 404);

        $ip = (string) $request->ip();
        $limiter->ensureNotBlocked(FixedWindowFailureLimiter::SCOPE_SETUP, $ip);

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
        ], [
            'code.required' => 'Kode setup wajib diisi.',
            'code.string' => 'Kode setup harus berupa teks.',
            'code.max' => 'Kode setup maksimal 255 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.string' => 'Username harus berupa teks.',
            'username.max' => 'Username maksimal 255 karakter.',
            'password.required' => 'Password wajib diisi.',
            'password.string' => 'Password harus berupa teks.',
            'password.max' => 'Password maksimal 255 karakter.',
            'password.min' => 'Password minimal :min karakter.',
            'password.mixed' => 'Password harus memuat huruf besar dan kecil.',
            'password.letters' => 'Password harus memuat huruf.',
            'password.numbers' => 'Password harus memuat angka.',
            'password.symbols' => 'Password harus memuat simbol.',
            'password.uncompromised' => 'Password pernah bocor; gunakan password lain.',
        ]);

        if ($validator->fails()) {
            $limiter->recordFailure(FixedWindowFailureLimiter::SCOPE_SETUP, $ip);

            throw new ValidationException($validator);
        }

        /** @var array{code: string, username: string, password: string} $input */
        $input = $validator->validated();

        $outcome = DB::transaction(function () use ($input): string {
            $activeCodes = SetupCode::query()
                ->whereNull('used_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($activeCodes->isEmpty()) {
                return self::RESULT_UNAVAILABLE;
            }

            $codeHash = hash('sha256', $input['code']);
            $matched = null;

            foreach ($activeCodes as $candidate) {
                if (hash_equals($candidate->code_hash, $codeHash)) {
                    $matched = $candidate;
                }
            }

            if (! $matched instanceof SetupCode) {
                return self::RESULT_INVALID_CODE;
            }

            $user = User::query()->lockForUpdate()->first() ?? new User;

            if ($user->exists && $user->login_enabled) {
                return self::RESULT_UNAVAILABLE;
            }

            $user->forceFill([
                'username' => $input['username'],
                'password' => Hash::make($input['password']),
                'login_enabled' => true,
            ])->save();

            $matched->forceFill(['used_at' => now()])->save();

            return self::RESULT_OK;
        }, 3);

        if ($outcome === self::RESULT_UNAVAILABLE) {
            abort(404);
        }

        if ($outcome === self::RESULT_INVALID_CODE) {
            $limiter->recordFailure(FixedWindowFailureLimiter::SCOPE_SETUP, $ip);

            throw ValidationException::withMessages([
                'code' => 'Kode setup tidak valid.',
            ]);
        }

        $limiter->reset(FixedWindowFailureLimiter::SCOPE_SETUP, $ip);

        return redirect()->route('login');
    }

    private function isSetupAvailable(): bool
    {
        return SetupCode::query()->whereNull('used_at')->exists()
            && ! User::query()->where('login_enabled', true)->exists();
    }
}
