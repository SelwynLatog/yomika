<?php

namespace App\Enums;

enum MalKind: string
{
    case Anime = 'anime';
    case Manga = 'manga';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
