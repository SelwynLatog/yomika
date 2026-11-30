<?php

namespace App\Policies;

use App\Enums\JournalKind;
use App\Models\JournalEntry;
use App\Models\User;

class JournalEntryPolicy
{
    public function view(?User $user, JournalEntry $journalEntry): bool
    {
        if ($journalEntry->kind === JournalKind::Review && $journalEntry->is_public) {
            return true;
        }

        return $user !== null && $journalEntry->user_id === $user->id;
    }

    public function update(User $user, JournalEntry $journalEntry): bool
    {
        return $journalEntry->user_id === $user->id;
    }

    public function delete(User $user, JournalEntry $journalEntry): bool
    {
        return $journalEntry->user_id === $user->id;
    }
}
