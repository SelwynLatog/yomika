<?php

namespace App\Models;

use App\Enums\ProgressMetric;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'library_entry_id',
        'metric',
        'from_value',
        'to_value',
        'logged_at',
    ];

    protected function casts(): array
    {
        return [
            'metric' => ProgressMetric::class,
            'from_value' => 'integer',
            'to_value' => 'integer',
            'logged_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function libraryEntry(): BelongsTo
    {
        return $this->belongsTo(LibraryEntry::class);
    }

    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }
}
