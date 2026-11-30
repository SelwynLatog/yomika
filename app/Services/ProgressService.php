<?php

namespace App\Services;

use App\Enums\LibraryStatus;
use App\Enums\MediaType;
use App\Enums\ProgressMetric;
use App\Models\LibraryEntry;
use App\Models\ProgressLog;
use App\Models\User;
use App\Notifications\YomikaNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProgressService
{
    public function __construct(
        protected ActivityLogger $activityLogger,
    ) {}

    /**
     * Update progress for a library entry, applying business rules and logging history.
     *
     * @return array<string, mixed>
     */
    public function updateProgress(LibraryEntry $entry, ProgressMetric $metric, int $targetValue, ?User $actor = null): array
    {
        $entry->loadMissing(['title', 'user']);
        $actor ??= $entry->user;

        if ($targetValue < 0) {
            throw ValidationException::withMessages([
                'value' => 'Progress cannot be negative.',
            ]);
        }

        $total = $entry->totalProgressTarget($metric);

        if ($total !== null && $targetValue > $total) {
            throw ValidationException::withMessages([
                'value' => "Progress cannot exceed the known total of {$total}.",
            ]);
        }

        return DB::transaction(function () use ($entry, $metric, $targetValue, $total, $actor) {
            $fromValue = $entry->currentProgressValue($metric);
            $completedNow = false;
            $statusChangedTo = null;

            $column = match ($metric) {
                ProgressMetric::Episodes => 'episodes_watched',
                ProgressMetric::Chapters => 'chapters_read',
                ProgressMetric::Volumes => 'volumes_read',
            };

            $entry->{$column} = $targetValue;
            $entry->last_progress_at = now();

            if ($targetValue > 0 && $entry->started_on === null) {
                $entry->started_on = today();
            }

            if ($entry->status->isPlan() && $targetValue > 0) {
                $entry->status = $this->inProgressStatusFor($entry, $metric);
                $statusChangedTo = $entry->status;
            }

            $trackedMetric = $entry->activeMetric();
            $shouldAutoComplete = $metric === $trackedMetric
                && $total !== null
                && $total > 0
                && $targetValue >= $total
                && in_array($entry->status, [
                    LibraryStatus::Watching,
                    LibraryStatus::Reading,
                    LibraryStatus::OnHold,
                    LibraryStatus::PlanToWatch,
                    LibraryStatus::PlanToRead,
                ], true);

            if ($shouldAutoComplete) {
                $entry->status = LibraryStatus::Completed;
                $entry->completed_on = today();
                $completedNow = true;
            }

            $entry->save();

            if ($fromValue !== $targetValue) {
                ProgressLog::query()->create([
                    'user_id' => $entry->user_id,
                    'library_entry_id' => $entry->id,
                    'metric' => $metric,
                    'from_value' => $fromValue,
                    'to_value' => $targetValue,
                    'logged_at' => now(),
                ]);

                $titleName = $entry->title?->title ?? 'Title';

                if ($completedNow) {
                    $this->activityLogger->log(
                        $actor,
                        'completed',
                        "Completed {$titleName} ({$targetValue}/{$total} {$metric->label()}).",
                        $entry->title ?? $entry,
                        ['metric' => $metric->value, 'from' => $fromValue, 'to' => $targetValue]
                    );

                    if ($entry->user && $entry->user->wantsNotification('completions')) {
                        $entry->user->notify(new YomikaNotification(
                            title: 'Title Completed!',
                            message: "You finished {$titleName}.",
                            category: 'completions',
                            actionUrl: $entry->title ? route('catalog.show', $entry->title->slug) : route('library.index'),
                        ));
                    }
                } else {
                    $this->activityLogger->log(
                        $actor,
                        'progress_updated',
                        "Updated {$titleName} {$metric->label()}: {$fromValue} → {$targetValue}.",
                        $entry->title ?? $entry,
                        ['metric' => $metric->value, 'from' => $fromValue, 'to' => $targetValue]
                    );
                }
            }

            return [
                'entry' => $entry->fresh(['title']),
                'metric' => $metric->value,
                'value' => $targetValue,
                'total' => $total,
                'percent' => $entry->progressPercent($metric),
                'status' => $entry->status->value,
                'status_label' => $entry->status->label(),
                'status_color_class' => $entry->status->colorClass(),
                'completed_now' => $completedNow,
                'started_now' => $statusChangedTo !== null,
            ];
        });
    }

    public function startFromBacklog(LibraryEntry $entry, ?User $actor = null): LibraryEntry
    {
        $entry->loadMissing(['title', 'user']);
        $actor ??= $entry->user;

        return DB::transaction(function () use ($entry, $actor) {
            $newStatus = ($entry->status === LibraryStatus::PlanToRead || $entry->title?->media_type === MediaType::Manga)
                ? LibraryStatus::Reading
                : LibraryStatus::Watching;

            $entry->status = $newStatus;
            $entry->started_on ??= today();
            $entry->last_progress_at = now();
            $entry->save();

            $titleName = $entry->title?->title ?? 'Title';
            $this->activityLogger->log(
                $actor,
                'started',
                "Started {$titleName} ({$newStatus->label()}).",
                $entry->title ?? $entry
            );

            return $entry->fresh(['title']);
        });
    }

    protected function inProgressStatusFor(LibraryEntry $entry, ProgressMetric $metric): LibraryStatus
    {
        if ($metric === ProgressMetric::Chapters || $metric === ProgressMetric::Volumes) {
            return LibraryStatus::Reading;
        }

        if ($entry->status === LibraryStatus::PlanToRead) {
            return LibraryStatus::Reading;
        }

        if ($entry->title?->media_type === MediaType::Manga) {
            return LibraryStatus::Reading;
        }

        return LibraryStatus::Watching;
    }
}
