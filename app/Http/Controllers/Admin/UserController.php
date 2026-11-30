<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\YomikaNotification;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()
            ->withCount(['libraryEntries', 'collections', 'journalEntries']);

        if ($q = trim((string) $request->input('q', ''))) {
            $query->where(function ($sq) use ($q) {
                $sq->where('name', 'like', "%{$q}%")
                    ->orWhere('username', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        if ($role = $request->input('role')) {
            if (in_array($role, UserRole::values(), true)) {
                $query->where('role', $role);
            }
        }

        if ($request->filled('suspended')) {
            $query->where('is_suspended', $request->boolean('suspended'));
        }

        $users = $query->orderBy('id')->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function updateRole(Request $request, User $user, ActivityLogger $activityLogger): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        $newRole = UserRole::from($validated['role']);

        if ($user->isPrimaryAdmin() && $newRole !== UserRole::Admin) {
            return back()->with('toast', ['type' => 'error', 'message' => 'The primary seeded admin cannot be demoted.']);
        }

        if ((int) $user->id === (int) $request->user()->id && $newRole !== UserRole::Admin) {
            return back()->with('toast', ['type' => 'error', 'message' => 'You cannot demote your own account.']);
        }

        $user->update(['role' => $newRole]);

        $activityLogger->log(
            $request->user(),
            'admin_user_role_changed',
            "Changed role of @{$user->username} to {$newRole->label()}.",
            $user
        );

        if ($user->wantsNotification('account')) {
            $user->notify(new YomikaNotification(
                title: 'Account Role Updated',
                message: "Your account role was updated to {$newRole->label()} by an administrator.",
                category: 'account',
                actionUrl: route('profile.show'),
            ));
        }

        return back()->with('toast', ['type' => 'success', 'message' => "Updated @{$user->username} to {$newRole->label()}."]);
    }

    public function toggleSuspend(Request $request, User $user, ActivityLogger $activityLogger): RedirectResponse
    {
        if ($user->isPrimaryAdmin()) {
            return back()->with('toast', ['type' => 'error', 'message' => 'The primary seeded admin cannot be suspended.']);
        }

        if ((int) $user->id === (int) $request->user()->id) {
            return back()->with('toast', ['type' => 'error', 'message' => 'You cannot suspend yourself.']);
        }

        $user->is_suspended = ! $user->is_suspended;
        $user->save();

        $stateLabel = $user->is_suspended ? 'suspended' : 'unsuspended';
        $activityLogger->log($request->user(), "admin_user_{$stateLabel}", ucfirst($stateLabel) . " user @{$user->username}.", $user);

        if (! $user->is_suspended && $user->wantsNotification('account')) {
            $user->notify(new YomikaNotification(
                title: 'Account Reinstated',
                message: 'Your account suspension has been lifted by an administrator.',
                category: 'account',
                actionUrl: route('home'),
            ));
        }

        return back()->with('toast', ['type' => 'success', 'message' => "User @{$user->username} has been {$stateLabel}."]);
    }

    public function destroy(Request $request, User $user, ActivityLogger $activityLogger): RedirectResponse
    {
        if ($user->isPrimaryAdmin()) {
            return back()->with('toast', ['type' => 'error', 'message' => 'The primary seeded admin cannot be deleted.']);
        }

        if ((int) $user->id === (int) $request->user()->id) {
            return back()->with('toast', ['type' => 'error', 'message' => 'You cannot delete your own account from the admin panel.']);
        }

        $username = $user->username;
        $user->delete();

        $activityLogger->log($request->user(), 'admin_user_deleted', "Deleted user account @{$username}.");

        return back()->with('toast', ['type' => 'info', 'message' => "Deleted user @{$username}."]);
    }
}
