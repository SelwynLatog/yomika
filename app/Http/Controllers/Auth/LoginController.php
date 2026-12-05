<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        $login = trim((string) $request->input('login'));
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        if ($field === 'email') {
            $login = mb_strtolower($login);
        }

        $credentials = [
            $field => $login,
            'password' => (string) $request->input('password'),
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($request->throttleKey());

            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'These credentials do not match our records.']);
        }

        RateLimiter::clear($request->throttleKey());

        /** @var User $authenticated */
        $authenticated = Auth::user();

        // Suspension is only revealed to someone who knows the password.
        if ($authenticated->is_suspended) {
            Auth::logout();

            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Your account has been suspended by an administrator.']);
        }

        $request->session()->regenerate();
        $authenticated->forceFill(['last_login_at' => now()])->save();

        $activityLogger->log($authenticated, 'login', 'Signed in to YOMIKA.');

        return redirect()->intended(route('home'))
            ->with('toast', ['type' => 'success', 'message' => "Welcome back, {$authenticated->name}!"]);
    }

    public function destroy(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $activityLogger->log($user, 'logout', 'Signed out of YOMIKA.');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('toast', ['type' => 'info', 'message' => 'You have been signed out.']);
    }
}
