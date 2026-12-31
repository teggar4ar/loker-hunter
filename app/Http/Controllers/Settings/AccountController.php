<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\TwoFactorAuthenticationRequest;
use App\Models\User;
use App\Support\SessionRevoker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    /**
     * Show the account settings page.
     */
    public function edit(TwoFactorAuthenticationRequest $request): Response
    {
        $user = $request->user();
        assert($user instanceof User);

        $request->ensureStateIsValid();

        return Inertia::render('settings/account', [
            'username' => $user->username,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            ...$request->twoFactorProps($user),
        ]);
    }

    /**
     * Update the account username and revoke all sessions.
     */
    public function update(Request $request, SessionRevoker $sessions): RedirectResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $username = $request->input('username');
        $currentPassword = $request->input('current_password');

        $validator = Validator::make([
            'username' => is_string($username) ? Str::lower(trim($username)) : $username,
            'current_password' => $currentPassword,
        ], [
            'username' => ['bail', 'required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'current_password' => ['bail', 'required', 'string', 'current_password:web'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.string' => 'Username harus berupa teks.',
            'username.max' => 'Username maksimal 255 karakter.',
            'username.unique' => 'Username sudah dipakai.',
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.string' => 'Password saat ini harus berupa teks.',
            'current_password.current_password' => 'Password saat ini tidak cocok.',
        ]);

        /** @var array{username: string, current_password: string} $input */
        $input = $validator->validate();

        DB::transaction(function () use ($user, $input, $sessions): void {
            $user->forceFill(['username' => $input['username']])->save();
            $sessions->revoke($user);
        });

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Username diperbarui. Silakan masuk kembali.');
    }
}
