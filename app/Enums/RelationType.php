<?php

namespace App\Enums;

enum RelationType: string
{
    case Adaptation = 'adaptation';
    case Sequel = 'sequel';
    case Prequel = 'prequel';
    case SpinOff = 'spin_off';
    case SideStory = 'side_story';
    case Alternative = 'alternative';

    public function label(): string
    {
        return match ($this) {
            self::Adaptation => 'Adaptation',
            self::Sequel => 'Sequel',
            self::Prequel => 'Prequel',
            self::SpinOff => 'Spin-off',
            self::SideStory => 'Side Story',
            self::Alternative => 'Alternative',
        };
    }

    public function inverse(): self
    {
        return match ($this) {
            self::Sequel => self::Prequel,
            self::Prequel => self::Sequel,
            self::Adaptation => self::Adaptation,
            self::SpinOff => self::SpinOff,
            self::SideStory => self::SideStory,
            self::Alternative => self::Alternative,
        };
    }

    public function inverseLabel(): string
    {
        return match ($this) {
            self::Sequel => 'Prequel',
            self::Prequel => 'Sequel',
            self::Adaptation => 'Adaptation',
            self::SpinOff => 'Parent Story / Spin-off',
            self::SideStory => 'Main Story / Side Story',
            self::Alternative => 'Alternative',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
