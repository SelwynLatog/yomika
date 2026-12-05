<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PasswordResetRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Completes a reset from a single-use link an administrator created on the Users page.
 */
class PasswordResetController extends Controller
{
    public function create(Request $request, string $token): View
    {
        $email = (string) $request->query('email', '');
        $user = Password::getUser(['email' => $email]);

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
            'linkIsValid' => $user !== null && Password::tokenExists($user, $token),
        ]);
    }

    public function store(PasswordResetRequest $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use ($activityLogger): void {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $activityLogger->log($user, 'password_reset', 'Reset account password with a link from an administrator.', $user);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['token' => 'This reset link has expired. Ask an administrator for a new one.']);
        }

        return redirect()->route('login')
            ->with('toast', ['type' => 'success', 'message' => 'Password changed. Sign in with your new password.']);
    }
}
