<?php

namespace App\Enums;

enum MediaType: string
{
    case Anime = 'anime';
    case Manga = 'manga';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Anime => 'Anime',
            self::Manga => 'Manga',
            self::Both => 'Anime & Manga',
        };
    }

    public function supportsAnime(): bool
    {
        return $this === self::Anime || $this === self::Both;
    }

    public function supportsManga(): bool
    {
        return $this === self::Manga || $this === self::Both;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
