<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Identity\Entities\ApiKey;
use App\Identity\Entities\Merchant;
use App\Identity\Entities\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;

/**
 * Demo data for local development. These passwords and keys are public, so never load them anywhere else.
 */
final class AppFixtures extends Fixture
{
    public const string PASSWORD = 'password';
    public const string SHOP_A_API_KEY = 'demo-key-shop-a';
    public const string SHOP_B_API_KEY = 'demo-key-shop-b';

    public function __construct(
        private readonly PasswordHasherFactoryInterface $passwordHasherFactory,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $now = new \DateTimeImmutable();
        $passwordHash = $this->passwordHasherFactory->getPasswordHasher(User::class)->hash(self::PASSWORD);

        $shopA = new Merchant('Shop A', $now);
        $manager->persist($shopA);
        $manager->persist(User::forMerchant($shopA, 'shop-a@example.com', $passwordHash, $now));
        $manager->persist(new ApiKey($shopA, self::SHOP_A_API_KEY, 'Demo key', $now));

        $shopB = new Merchant('Shop B', $now);
        $manager->persist($shopB);
        $manager->persist(User::forMerchant($shopB, 'shop-b@example.com', $passwordHash, $now));
        $manager->persist(new ApiKey($shopB, self::SHOP_B_API_KEY, 'Demo key', $now));

        $manager->persist(User::staff('admin@example.com', $passwordHash, $now));

        $manager->flush();
    }
}
