<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function home(Request $request): View|RedirectResponse
    {
        return $request->user() ? to_route('dashboard') : view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (! Auth::attempt($credentials + ['is_active' => true])) {
            activity('auth')
                ->causedByAnonymous()
                ->event('login_failed')
                ->withProperties(['email' => $credentials['email']])
                ->log('Failed sign-in attempt');

            throw ValidationException::withMessages(['email' => __('The email or password is incorrect.')]);
        }
        $request->session()->regenerate();
        $request->session()->put('staff_session_version', $request->user()->session_version);

        activity('auth')
            ->causedBy($request->user())
            ->performedOn($request->user())
            ->event('login')
            ->log('Signed in');

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        if ($user = $request->user()) {
            activity('auth')
                ->causedBy($user)
                ->performedOn($user)
                ->event('logout')
                ->log('Signed out');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
