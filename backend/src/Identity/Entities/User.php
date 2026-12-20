<?php

declare(strict_types=1);

namespace App\Identity\Entities;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity]
#[ORM\Table(name: 'user')]
#[ORM\UniqueConstraint(name: 'uniq_user_email', fields: ['email'])]
final class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const string ROLE_MERCHANT = 'ROLE_MERCHANT';
    public const string ROLE_ADMIN = 'ROLE_ADMIN';

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public private(set) Uuid $id;

    /**
     * Private: a user is created with forMerchant() or staff(), so the role and the merchant always match.
     *
     * @param list<string> $roles
     */
    private function __construct(
        #[ORM\Column(type: Types::STRING, length: 180)]
        public private(set) string $email,

        #[ORM\Column(type: Types::STRING, length: 255)]
        private string $passwordHash,

        #[ORM\Column(type: Types::JSON)]
        private array $roles,

        // Empty for staff.
        #[ORM\ManyToOne]
        public private(set) ?Merchant $merchant,

        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        public private(set) \DateTimeImmutable $createdAt,
    ) {
        if ('' === $email) {
            throw new \InvalidArgumentException('A user needs an email.');
        }

        $this->id = new UuidV7();
    }

    public static function forMerchant(
        Merchant $merchant,
        string $email,
        #[\SensitiveParameter] string $passwordHash,
        \DateTimeImmutable $createdAt,
    ): self {
        return new self($email, $passwordHash, [self::ROLE_MERCHANT], $merchant, $createdAt);
    }

    public static function staff(
        string $email,
        #[\SensitiveParameter] string $passwordHash,
        \DateTimeImmutable $createdAt,
    ): self {
        return new self($email, $passwordHash, [self::ROLE_ADMIN], null, $createdAt);
    }

    // The methods below are required by Symfony Security.

    public function getUserIdentifier(): string
    {
        // Guaranteed by the constructor; tells PHPStan so.
        \assert('' !== $this->email);

        return $this->email;
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return $this->roles;
    }

    #[\Deprecated('Still required by UserInterface in Symfony 7.4, removed in 8.0.')]
    public function eraseCredentials(): void
    {
    }
}
