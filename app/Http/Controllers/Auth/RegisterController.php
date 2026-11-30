<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\YomikaNotification;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        $registrationOpen = (bool) ((int) Setting::getValue('registration_open', '1'));

        return view('auth.register', compact('registrationOpen'));
    }

    public function store(RegisterRequest $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $registrationOpen = (bool) ((int) Setting::getValue('registration_open', '1'));

        if (! $registrationOpen) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'Public registration is currently closed by an administrator.']);
        }

        $user = User::query()->create([
            'name' => $request->string('name')->trim()->value(),
            'username' => $request->string('username')->trim()->value(),
            'email' => $request->string('email')->trim()->lower()->value(),
            'password' => $request->input('password'),
            'role' => UserRole::User,
            'last_login_at' => now(),
            'notification_preferences' => [
                'completions' => true,
                'reports' => true,
                'account' => true,
                'announcements' => true,
            ],
        ]);

        $activityLogger->log($user, 'registered', 'Created a new YOMIKA account.', $user);

        $user->notify(new YomikaNotification(
            title: 'Welcome to YOMIKA',
            message: 'Start cataloging anime and manga or build your first collection.',
            category: 'account',
            actionUrl: route('catalog.index'),
        ));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')
            ->with('toast', ['type' => 'success', 'message' => 'Your YOMIKA account is ready!']);
    }
}
