<?php

namespace App\Enums;

enum Luminosity: string
{
    case LOW = 'LOW';
    case INDIRECT = 'INDIRECT';
    case DIRECT = 'DIRECT';

    public function level(): int
    {
        return match ($this) {
            self::LOW => 1,
            self::INDIRECT => 2,
            self::DIRECT => 3,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'sombra',
            self::INDIRECT => 'luz indireta',
            self::DIRECT => 'luz direta',
        };
    }
}
