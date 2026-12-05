<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\YomikaNotification;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FollowController extends Controller
{
    public function store(Request $request, User $user, ActivityLogger $activityLogger): RedirectResponse
    {
        $follower = $request->user();
        abort_if($user->is_suspended, 404);
        abort_if($follower->is($user), 403, "You can't follow yourself.");

        $changes = $follower->following()->syncWithoutDetaching([$user->id]);

        if ($changes['attached'] !== []) {
            $activityLogger->log($follower, 'user_followed', "Followed @{$user->username}.", $user);

            if ($user->wantsNotification('follows')) {
                $user->notify(new YomikaNotification(
                    title: 'New Follower',
                    message: "@{$follower->username} started following you.",
                    category: 'follows',
                    actionUrl: route('users.show', $follower),
                ));
            }
        }

        return back()->with('toast', ['type' => 'success', 'message' => "You're following @{$user->username}."]);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $request->user()->following()->detach($user->id);

        return back()->with('toast', ['type' => 'success', 'message' => "Unfollowed @{$user->username}."]);
    }
}
