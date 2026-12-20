<?php

declare(strict_types=1);

namespace App\Tests\Identity\Entities;

use App\Identity\Entities\Merchant;
use App\Identity\Entities\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class UserTest extends KernelTestCase
{
    public function testMerchantUserIsSavedWithItsMerchant(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $createdAt = new \DateTimeImmutable('2026-01-01');
        $merchant = new Merchant('Shop A', $createdAt);
        $user = User::forMerchant($merchant, 'owner@example.com', 'hash', $createdAt);
        $entityManager->persist($merchant);
        $entityManager->persist($user);
        $entityManager->flush();
        $entityManager->clear();

        $saved = $entityManager->find(User::class, $user->id);

        self::assertNotNull($saved);
        self::assertSame('owner@example.com', $saved->getUserIdentifier());
        self::assertSame('Shop A', $saved->merchant?->name);
        self::assertSame([User::ROLE_MERCHANT], $saved->getRoles());
    }

    public function testStaffUserHasNoMerchant(): void
    {
        $user = User::staff('admin@example.com', 'hash', new \DateTimeImmutable('2026-01-01'));

        self::assertNull($user->merchant);
        self::assertSame([User::ROLE_ADMIN], $user->getRoles());
    }

    public function testEmailCannotBeEmpty(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        User::staff('', 'hash', new \DateTimeImmutable('2026-01-01'));
    }

    public function testEmailIsUniqueIgnoringCase(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $createdAt = new \DateTimeImmutable('2026-01-01');
        $entityManager->persist(User::staff('admin@example.com', 'hash', $createdAt));
        $entityManager->persist(User::staff('Admin@Example.com', 'hash', $createdAt));

        $this->expectException(UniqueConstraintViolationException::class);

        $entityManager->flush();
    }
}
