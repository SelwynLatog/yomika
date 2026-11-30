<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordUpdateRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\ActivityLog;
use App\Models\Collection;
use App\Models\LibraryEntry;
use App\Services\ActivityLogger;
use App\Support\Wallpaper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function profile(Request $request): View
    {
        $user = $request->user();

        $favorites = LibraryEntry::query()
            ->forUser($user)
            ->where('is_favorite', true)
            ->with('title')
            ->latest('updated_at')
            ->limit(12)
            ->get();

        $collections = Collection::query()
            ->forUser($user)
            ->withCount('titles')
            ->latest('updated_at')
            ->limit(6)
            ->get();

        $recentActivity = ActivityLog::query()
            ->forUser($user)
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('account.profile', compact('user', 'favorites', 'collections', 'recentActivity'));
    }

    public function settings(Request $request): View
    {
        $user = $request->user();
        $tab = $request->input('tab', 'account');
        if (! in_array($tab, ['account', 'notifications', 'appearance'], true)) {
            $tab = 'account';
        }

        $wallpapers = Wallpaper::all();
        $defaultWallpaper = Wallpaper::currentFilename();

        return view('settings.edit', compact('user', 'tab', 'wallpapers', 'defaultWallpaper'));
    }

    public function updateProfile(ProfileUpdateRequest $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $user = $request->user();
        $data = [
            'name' => $request->string('name')->trim()->value(),
            'username' => $request->string('username')->trim()->value(),
            'bio' => $request->input('bio'),
        ];

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);
        $activityLogger->log($user, 'profile_updated', 'Updated profile information.', $user);

        return redirect()->route('settings.edit', ['tab' => 'account'])
            ->with('toast', ['type' => 'success', 'message' => 'Profile saved.']);
    }

    public function updatePassword(PasswordUpdateRequest $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $user = $request->user();
        $user->update(['password' => $request->input('password')]);
        $activityLogger->log($user, 'password_updated', 'Changed account password.', $user);

        return redirect()->route('settings.edit', ['tab' => 'account'])
            ->with('toast', ['type' => 'success', 'message' => 'Password changed successfully.']);
    }

    public function updateNotifications(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $user = $request->user();

        $prefs = [
            'completions' => $request->boolean('completions'),
            'reports' => $request->boolean('reports'),
            'account' => $request->boolean('account'),
            'announcements' => $request->boolean('announcements'),
        ];

        $user->update(['notification_preferences' => $prefs]);
        $activityLogger->log($user, 'notifications_updated', 'Updated notification preferences.', $user);

        return redirect()->route('settings.edit', ['tab' => 'notifications'])
            ->with('toast', ['type' => 'success', 'message' => 'Notification preferences saved.']);
    }
}
