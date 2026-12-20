<?php

declare(strict_types=1);

namespace App\Tests;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DatabaseConnectionTest extends KernelTestCase
{
    public function testTestsUseTheTestDatabase(): void
    {
        $connection = self::getContainer()->get(Connection::class);

        self::assertSame('ledger_test', $connection->fetchOne('SELECT DATABASE()'));
    }
}
