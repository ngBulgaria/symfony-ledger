<?php

declare(strict_types=1);

namespace App\Tests\Shared\ValueObjects;

use App\Shared\Enums\Currency;
use App\Shared\Exceptions\CurrencyMismatchException;
use App\Shared\ValueObjects\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testAddReturnsTheSum(): void
    {
        $initialMoney = new Money(10, Currency::EUR);
        $addedMoney = new Money(20, Currency::EUR);

        $result = $initialMoney->add($addedMoney);

        $expectedResult = new Money(30, Currency::EUR);

        self::assertSame($result->minorUnits, $expectedResult->minorUnits);
        self::assertSame($result->currency, $expectedResult->currency);
    }

    public function testAddDoesNotChangeTheOriginal(): void
    {
        $initialMoney = new Money(10, Currency::EUR);
        $addedMoney = new Money(10, Currency::EUR);

        $initialMoney->add($addedMoney);

        self::assertSame($initialMoney->minorUnits, 10);
        self::assertSame($initialMoney->currency, Currency::EUR);
    }

    public function testAddThrowsWhenCurrenciesDiffer(): void
    {
        $initialMoney = new Money(10, Currency::EUR);
        $addedMoney = new Money(10, Currency::JPY);

        $this->expectException(CurrencyMismatchException::class);

        $initialMoney->add($addedMoney);
    }
}
