<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Contracts\PasswordUpdateResponse as PasswordUpdateResponseContract;

class PasswordUpdateResponse implements PasswordUpdateResponseContract
{
    /**
     * Create an HTTP response that represents the object.
     *
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null && config('session.driver') === 'database') {
            $connection = config('session.connection');
            $table = config('session.table', 'sessions');

            DB::connection(is_string($connection) ? $connection : null)
                ->table(is_string($table) ? $table : 'sessions')
                ->where('user_id', $user->getAuthIdentifier())
                ->delete();
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('Password updated. Please log in again.'));
    }
}
