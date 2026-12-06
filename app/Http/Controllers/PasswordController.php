<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.password');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => User::newPasswordRules(),
        ], ['password.regex' => __('Use a password no longer than 72 bytes with no null characters.')]);

        $version = DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($user->is_active, 403);
            if (! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => __('The current password is incorrect.')]);
            }

            $user->password = $data['password'];
            $user->session_version++;
            $user->save();

            activity('auth')
                ->causedBy($user)
                ->performedOn($user)
                ->event('password_changed')
                ->log('Password changed');

            return $user->session_version;
        }, attempts: 3);

        $request->session()->regenerate(destroy: true);
        $request->session()->put('staff_session_version', $version);

        return to_route('account.password')->with('status', __('Password changed.'));
    }
}
