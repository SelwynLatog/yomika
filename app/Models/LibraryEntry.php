<?php

namespace App\Models;

use App\Enums\LibraryStatus;
use App\Enums\MediaType;
use App\Enums\PriorityLevel;
use App\Enums\ProgressMetric;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryEntry extends Model
{
    protected $fillable = [
        'user_id',
        'title_id',
        'status',
        'episodes_watched',
        'chapters_read',
        'volumes_read',
        'rating',
        'is_favorite',
        'priority',
        'started_on',
        'completed_on',
        'last_progress_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => LibraryStatus::class,
            'priority' => PriorityLevel::class,
            'is_favorite' => 'boolean',
            'started_on' => 'date',
            'completed_on' => 'date',
            'last_progress_at' => 'datetime',
            'episodes_watched' => 'integer',
            'chapters_read' => 'integer',
            'volumes_read' => 'integer',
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

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function progressLogs(): HasMany
    {
        return $this->hasMany(ProgressLog::class)->orderByDesc('logged_at');
    }

    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }

    /**
     * High priority first, then medium, low and unset.
     */
    public function scopeOrderByPriority(Builder $query): Builder
    {
        return $query->orderByRaw("CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'low' THEN 3 ELSE 4 END");
    }

    public function scopeStatus(Builder $query, LibraryStatus|string $status): Builder
    {
        $value = $status instanceof LibraryStatus ? $status->value : $status;

        return $query->where('status', $value);
    }

    /**
     * Determine primary progress metric for this entry based on status and media type.
     */
    public function activeMetric(): ProgressMetric
    {
        if (in_array($this->status, [LibraryStatus::Reading, LibraryStatus::PlanToRead], true)) {
            return ProgressMetric::Chapters;
        }

        if (in_array($this->status, [LibraryStatus::Watching, LibraryStatus::PlanToWatch], true)) {
            return ProgressMetric::Episodes;
        }

        if ($this->title && $this->title->media_type === MediaType::Manga) {
            return ProgressMetric::Chapters;
        }

        return ProgressMetric::Episodes;
    }

    public function currentProgressValue(?ProgressMetric $metric = null): int
    {
        $metric ??= $this->activeMetric();

        return match ($metric) {
            ProgressMetric::Episodes => (int) $this->episodes_watched,
            ProgressMetric::Chapters => (int) $this->chapters_read,
            ProgressMetric::Volumes => (int) $this->volumes_read,
        };
    }

    public function totalProgressTarget(?ProgressMetric $metric = null): ?int
    {
        $metric ??= $this->activeMetric();

        if (! $this->title) {
            return null;
        }

        return match ($metric) {
            ProgressMetric::Episodes => $this->title->episodes_total,
            ProgressMetric::Chapters => $this->title->chapters_total,
            ProgressMetric::Volumes => $this->title->volumes_total,
        };
    }

    public function progressPercent(?ProgressMetric $metric = null): int
    {
        $metric ??= $this->activeMetric();
        $current = $this->currentProgressValue($metric);
        $total = $this->totalProgressTarget($metric);

        if ($total === null || $total <= 0) {
            return $this->status === LibraryStatus::Completed ? 100 : ($current > 0 ? 50 : 0);
        }

        return (int) min(100, round(($current / $total) * 100));
    }
}
