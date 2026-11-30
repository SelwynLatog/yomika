<?php

namespace App\Models;

use App\Enums\JournalKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class JournalEntry extends Model
{
    protected $fillable = [
        'user_id',
        'title_id',
        'kind',
        'heading',
        'body',
        'rating',
        'contains_spoilers',
        'is_public',
        'entry_date',
    ];

    protected function casts(): array
    {
        return [
            'kind' => JournalKind::class,
            'contains_spoilers' => 'boolean',
            'is_public' => 'boolean',
            'entry_date' => 'date',
            'rating' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function title(): BelongsTo
    {
        return $this->belongsTo(Title::class);
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }

    public function scopePublicReviews(Builder $query): Builder
    {
        return $query->where('kind', JournalKind::Review->value)
            ->where('is_public', true);
    }
}
