<?php

declare(strict_types=1);

namespace App\Tests\Shared\ValueObjects;

use App\Shared\Enums\Currency;
use App\Shared\Exceptions\CurrencyMismatchException;
use App\Shared\ValueObjects\Money;
use PHPUnit\Framework\Attributes\DataProvider;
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

    #[DataProvider('percentages')]
    public function testPercentageIsRoundedUp(int $minorUnits, int $basisPoints, int $expected): void
    {
        $result = new Money($minorUnits, Currency::EUR)->percentageRoundedUp($basisPoints);

        self::assertSame($expected, $result->minorUnits);
        self::assertSame(Currency::EUR, $result->currency);
    }

    /**
     * @return iterable<string, array{int, int, int}>
     */
    public static function percentages(): iterable
    {
        yield 'exact result is not rounded' => [10_000, 100, 100];
        yield 'smallest remainder rounds up' => [10_001, 100, 101];
        yield 'largest remainder rounds up once' => [10_099, 100, 101];
        yield 'less than one cent becomes one cent' => [1, 100, 1];
        yield '2% rate' => [10_001, 200, 201];
        yield 'fractional rate of 1.5%' => [10_000, 150, 150];
        yield 'zero amount' => [0, 100, 0];
        yield 'zero rate' => [10_000, 0, 0];
    }

    public function testPercentageRejectsANegativeAmount(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Money(-1, Currency::EUR)->percentageRoundedUp(100);
    }

    public function testPercentageRejectsANegativeRate(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Money(1, Currency::EUR)->percentageRoundedUp(-100);
    }
}
