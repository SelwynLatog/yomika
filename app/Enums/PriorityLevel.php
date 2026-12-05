<?php

namespace App\Enums;

enum PriorityLevel: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Medium => 'Medium',
            self::High => 'High',
        };
    }

    /**
     * Priority is drawn in neutral glass of rising weight, so it never reads as a library status colour.
     */
    public function colorClass(): string
    {
        return 'badge-priority-'.$this->value;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
