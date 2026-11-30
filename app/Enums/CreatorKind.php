<?php

namespace App\Enums;

enum CreatorKind: string
{
    case Studio = 'studio';
    case Author = 'author';
    case Artist = 'artist';

    public function label(): string
    {
        return match ($this) {
            self::Studio => 'Studio',
            self::Author => 'Author',
            self::Artist => 'Artist',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
