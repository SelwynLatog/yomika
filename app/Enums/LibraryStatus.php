<?php

namespace App\Enums;

enum LibraryStatus: string
{
    case Watching = 'watching';
    case Reading = 'reading';
    case Completed = 'completed';
    case OnHold = 'on_hold';
    case Dropped = 'dropped';
    case PlanToWatch = 'plan_to_watch';
    case PlanToRead = 'plan_to_read';

    public function label(): string
    {
        return match ($this) {
            self::Watching => 'Watching',
            self::Reading => 'Reading',
            self::Completed => 'Completed',
            self::OnHold => 'On Hold',
            self::Dropped => 'Dropped',
            self::PlanToWatch => 'Plan to Watch',
            self::PlanToRead => 'Plan to Read',
        };
    }

    public function colorClass(): string
    {
        return match ($this) {
            self::Watching => 'badge-watching',
            self::Reading => 'badge-reading',
            self::Completed => 'badge-completed',
            self::OnHold => 'badge-on-hold',
            self::Dropped => 'badge-dropped',
            self::PlanToWatch, self::PlanToRead => 'badge-plan',
        };
    }

    public static function forMediaType(MediaType $mediaType): array
    {
        return match ($mediaType) {
            MediaType::Anime => [
                self::Watching,
                self::Completed,
                self::OnHold,
                self::Dropped,
                self::PlanToWatch,
            ],
            MediaType::Manga => [
                self::Reading,
                self::Completed,
                self::OnHold,
                self::Dropped,
                self::PlanToRead,
            ],
            MediaType::Both => self::cases(),
        };
    }

    public function isInProgress(): bool
    {
        return $this === self::Watching || $this === self::Reading;
    }

    public function isPlan(): bool
    {
        return $this === self::PlanToWatch || $this === self::PlanToRead;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
