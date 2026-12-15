<?php

declare(strict_types=1);

namespace App\Domain\Model;

enum Position: string
{
    case OUTSIDE_HITTER = 'OH';
    case MIDDLE_BLOCKER = 'MB';
    case OPPOSITE = 'OPP';
    case SETTER = 'S';
    case LIBERO = 'L';

    public function label(): string
    {
        return match ($this) {
            self::OUTSIDE_HITTER => 'Przyjmujący',
            self::MIDDLE_BLOCKER => 'Środkowy',
            self::OPPOSITE => 'Atakujący',
            self::SETTER => 'Rozgrywający',
            self::LIBERO => 'Libero',
        };
    }
}
