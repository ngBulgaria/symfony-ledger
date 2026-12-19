<?php

declare(strict_types=1);

namespace App\Shared\Enums;

enum Currency: string
{
    case EUR = 'EUR';
    case JPY = 'JPY';

    public function exponent(): int
    {
        return match ($this) {
            self::EUR => 2,
            self::JPY => 0,
        };
    }
}
