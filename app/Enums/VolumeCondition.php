<?php

namespace App\Enums;

enum VolumeCondition: string
{
    case Mint = 'mint';
    case NearMint = 'near_mint';
    case Good = 'good';
    case Fair = 'fair';
    case Poor = 'poor';

    public function label(): string
    {
        return match ($this) {
            self::Mint => 'Mint',
            self::NearMint => 'Near Mint',
            self::Good => 'Good',
            self::Fair => 'Fair',
            self::Poor => 'Poor',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
