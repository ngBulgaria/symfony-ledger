<?php

declare(strict_types=1);

namespace App\Shared\ValueObjects;

use App\Shared\Enums\Currency;
use App\Shared\Exceptions\CurrencyMismatchException;

final readonly class Money
{
    // 1 basis point = 0.01%, so 100% = 10,000 basis points.
    private const int BASIS_POINTS_IN_WHOLE = 10_000;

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

    /**
     * Returns a share of this amount, with any fraction of a minor unit rounded up.
     *
     * @param int $basisPoints 100 = 1%, 150 = 1.5%
     */
    public function percentageRoundedUp(int $basisPoints): Money
    {
        if ($this->minorUnits < 0 || $basisPoints < 0) {
            throw new \InvalidArgumentException('The amount and the basis points must not be negative.');
        }

        $product = $this->minorUnits * $basisPoints;
        $share = intdiv($product, self::BASIS_POINTS_IN_WHOLE);

        if (0 !== $product % self::BASIS_POINTS_IN_WHOLE) {
            ++$share;
        }

        return new Money($share, $this->currency);
    }
}
