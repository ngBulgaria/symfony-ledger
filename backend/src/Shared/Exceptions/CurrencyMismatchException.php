<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use App\Shared\Enums\Currency;

final class CurrencyMismatchException extends \InvalidArgumentException
{
    public static function between(Currency $expected, Currency $actual): self
    {
        return new self(
            sprintf(
                'Expected currency "%s", got "%s".',
                $expected->value,
                $actual->value
            )
        );
    }
}
