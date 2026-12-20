<?php

declare(strict_types=1);

namespace App\Tests\Identity\Entities;

use App\Identity\Entities\ApiKey;
use App\Identity\Entities\Merchant;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ApiKeyTest extends KernelTestCase
{
    public function testOnlyTheHashIsSaved(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $apiKey = $this->apiKey('secret-key');
        $entityManager->persist($apiKey->merchant);
        $entityManager->persist($apiKey);
        $entityManager->flush();

        $row = $entityManager->getConnection()->fetchAssociative('SELECT * FROM api_key');

        self::assertIsArray($row);
        self::assertSame(hash('sha256', 'secret-key'), $row['key_hash']);
        self::assertNotContains('secret-key', $row);
    }

    public function testTheSameKeyCannotBeSavedTwice(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        foreach ([$this->apiKey('secret-key'), $this->apiKey('secret-key')] as $apiKey) {
            $entityManager->persist($apiKey->merchant);
            $entityManager->persist($apiKey);
        }

        $this->expectException(UniqueConstraintViolationException::class);

        $entityManager->flush();
    }

    public function testRevokingTwiceKeepsTheFirstDate(): void
    {
        $apiKey = $this->apiKey('secret-key');
        self::assertFalse($apiKey->isRevoked());

        $firstDate = new \DateTimeImmutable('2026-02-01');
        $apiKey->revoke($firstDate);
        $apiKey->revoke(new \DateTimeImmutable('2026-03-01'));

        self::assertTrue($apiKey->isRevoked());
        self::assertSame($firstDate, $apiKey->revokedAt);
    }

    private function apiKey(string $plainKey): ApiKey
    {
        $createdAt = new \DateTimeImmutable('2026-01-01');

        return new ApiKey(new Merchant('Shop A', $createdAt), $plainKey, 'Test key', $createdAt);
    }
}
