<?php

namespace App\Http\Controllers;

use App\Enums\LibraryStatus;
use App\Models\Collection;
use App\Models\JournalEntry;
use App\Models\LibraryEntry;
use App\Models\User;
use Illuminate\View\View;

class UserProfileController extends Controller
{
    /**
     * A member's public profile: library totals, follows, favourites, public collections and public reviews.
     * Private journal entries, private collections, the shelf and activity stay private.
     */
    public function show(User $user): View
    {
        abort_if($user->is_suspended, 404);
        $user->loadCount(['followers', 'following']);

        $totals = LibraryEntry::query()
            ->forUser($user)
            ->selectRaw('count(*) as entries')
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as completed', [LibraryStatus::Completed->value])
            ->selectRaw('coalesce(sum(episodes_watched), 0) as episodes')
            ->selectRaw('coalesce(sum(chapters_read), 0) as chapters')
            ->selectRaw('avg(rating) as mean_score')
            ->toBase()
            ->first();

        $favorites = LibraryEntry::query()
            ->forUser($user)
            ->where('is_favorite', true)
            ->with('title')
            ->latest('updated_at')
            ->limit(12)
            ->get();

        $collections = Collection::query()
            ->forUser($user)
            ->public()
            ->withCount('titles')
            ->latest('updated_at')
            ->limit(6)
            ->get();

        $reviews = JournalEntry::query()
            ->where('user_id', $user->id)
            ->publicReviews()
            ->with('title')
            ->latest('entry_date')
            ->limit(5)
            ->get();

        $following = $user->following()
            ->where('is_suspended', false)
            ->latest('follows.created_at')
            ->limit(12)
            ->get(['users.id', 'users.name', 'users.username', 'users.avatar_path']);

        $isFollowing = auth()->user()?->isFollowing($user) ?? false;

        return view('users.show', compact('user', 'totals', 'favorites', 'collections', 'reviews', 'following', 'isFollowing'));
    }
}
