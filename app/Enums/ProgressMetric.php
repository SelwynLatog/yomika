<?php

namespace App\Enums;

enum ProgressMetric: string
{
    case Episodes = 'episodes';
    case Chapters = 'chapters';
    case Volumes = 'volumes';

    public function label(): string
    {
        return match ($this) {
            self::Episodes => 'Episodes',
            self::Chapters => 'Chapters',
            self::Volumes => 'Volumes',
        };
    }

    public function singularLabel(): string
    {
        return match ($this) {
            self::Episodes => 'ep',
            self::Chapters => 'ch',
            self::Volumes => 'vol',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
