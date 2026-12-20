<?php

declare(strict_types=1);

namespace App\Tests\Payments\Entities;

use App\Payments\Entities\Merchant;
use App\Payments\Entities\Transaction;
use App\Payments\Enums\TransactionStatus;
use App\Shared\Enums\Currency;
use App\Shared\ValueObjects\Money;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class TransactionTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
    }

    public function testNewTransactionIsSavedAsPending(): void
    {
        $transaction = $this->transaction($this->merchant('Shop A'), 'order-1');
        $this->entityManager->persist($transaction);
        $this->entityManager->flush();

        // Without clear(), find() would return the same object from memory instead of reading the database.
        $this->entityManager->clear();
        $saved = $this->entityManager->find(Transaction::class, $transaction->id);

        self::assertNotNull($saved);
        self::assertNotSame($transaction, $saved);
        self::assertSame('Shop A', $saved->merchant->name);
        self::assertSame(1000, $saved->amount()->minorUnits);
        self::assertSame(Currency::JPY, $saved->amount()->currency);
        self::assertSame(TransactionStatus::Pending, $saved->status);
        self::assertNull($saved->eurAmount());
        self::assertNull($saved->fee());
    }

    public function testMerchantCannotReuseAnIdempotencyKey(): void
    {
        $merchant = $this->merchant('Shop A');
        $this->entityManager->persist($this->transaction($merchant, 'order-1'));
        $this->entityManager->persist($this->transaction($merchant, 'order-1'));

        $this->expectException(UniqueConstraintViolationException::class);

        $this->entityManager->flush();
    }

    public function testDifferentMerchantsCanUseTheSameIdempotencyKey(): void
    {
        $this->entityManager->persist($this->transaction($this->merchant('Shop A'), 'order-1'));
        $this->entityManager->persist($this->transaction($this->merchant('Shop B'), 'order-1'));
        $this->entityManager->flush();

        self::assertSame(2, $this->entityManager->getRepository(Transaction::class)->count());
    }

    public function testIdempotencyKeysAreCaseSensitive(): void
    {
        $merchant = $this->merchant('Shop A');
        $this->entityManager->persist($this->transaction($merchant, 'order-a'));
        $this->entityManager->persist($this->transaction($merchant, 'order-A'));
        $this->entityManager->flush();

        self::assertSame(2, $this->entityManager->getRepository(Transaction::class)->count());
    }

    public function testAmountMustBeGreaterThanZero(): void
    {
        $merchant = $this->merchant('Shop A');

        $this->expectException(\InvalidArgumentException::class);

        $this->transaction($merchant, 'order-1', 0);
    }

    private function merchant(string $name): Merchant
    {
        $merchant = new Merchant($name, new \DateTimeImmutable('2026-01-01 12:00:00'));
        $this->entityManager->persist($merchant);

        return $merchant;
    }

    private function transaction(Merchant $merchant, string $idempotencyKey, int $minorUnits = 1000): Transaction
    {
        return new Transaction(
            $merchant,
            $idempotencyKey,
            hash('sha256', 'request body'),
            new Money($minorUnits, Currency::JPY),
            '45717360',
            new \DateTimeImmutable('2026-01-01 12:00:00'),
        );
    }
}
