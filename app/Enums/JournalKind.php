<?php

namespace App\Enums;

enum JournalKind: string
{
    case Review = 'review';
    case Journal = 'journal';
    case Moment = 'moment';

    public function label(): string
    {
        return match ($this) {
            self::Review => 'Review',
            self::Journal => 'Journal',
            self::Moment => 'Moment',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
