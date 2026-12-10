<?php

namespace App\Enums;

enum Direction: string
{
    case ABOVE = 'ABOVE';
    case BELOW = 'BELOW';

    public function correctiveAction(): Action
    {
        return match ($this) {
            self::ABOVE => Action::DECREASE,
            self::BELOW => Action::INCREASE,
        };
    }
}
