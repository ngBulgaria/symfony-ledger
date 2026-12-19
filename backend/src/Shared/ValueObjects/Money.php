<?php

declare(strict_types=1);

namespace App\Shared\ValueObjects;

use App\Shared\Enums\Currency;
use App\Shared\Exceptions\CurrencyMismatchException;

final readonly class Money
{
    public function __construct(
        public int $minorUnits,
        public Currency $currency,
    ) {
    }

    public function add(Money $toBeAdded): Money
    {
        if ($this->currency !== $toBeAdded->currency) {
            throw CurrencyMismatchException::between($this->currency, $toBeAdded->currency);
        }

        return new Money($this->minorUnits + $toBeAdded->minorUnits, $this->currency);
    }
}
