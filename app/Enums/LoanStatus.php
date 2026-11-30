<?php

namespace App\Enums;

enum LoanStatus: string
{
    case Owned = 'owned';
    case Lent = 'lent';
    case Borrowed = 'borrowed';

    public function label(): string
    {
        return match ($this) {
            self::Owned => 'On Shelf',
            self::Lent => 'Lent Out',
            self::Borrowed => 'Borrowed',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
