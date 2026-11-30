<?php

namespace App\Policies;

use App\Models\LibraryEntry;
use App\Models\User;

class LibraryEntryPolicy
{
    public function view(User $user, LibraryEntry $libraryEntry): bool
    {
        return $libraryEntry->user_id === $user->id;
    }

    public function update(User $user, LibraryEntry $libraryEntry): bool
    {
        return $libraryEntry->user_id === $user->id;
    }

    public function delete(User $user, LibraryEntry $libraryEntry): bool
    {
        return $libraryEntry->user_id === $user->id;
    }
}
