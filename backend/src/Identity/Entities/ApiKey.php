<?php

declare(strict_types=1);

namespace App\Identity\Entities;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity]
#[ORM\Table(name: 'api_key')]
#[ORM\UniqueConstraint(name: 'uniq_api_key_hash', fields: ['keyHash'])]
final class ApiKey
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public private(set) Uuid $id;

    #[ORM\Column(type: Types::STRING, length: 64, options: ['fixed' => true])]
    public private(set) string $keyHash;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public private(set) ?\DateTimeImmutable $revokedAt = null;

    /**
     * @param string $plainKey only its hash is kept, so the key cannot be shown again later
     */
    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        public private(set) Merchant $merchant,

        #[\SensitiveParameter]
        string $plainKey,

        #[ORM\Column(type: Types::STRING, length: 100)]
        public private(set) string $label,

        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        public private(set) \DateTimeImmutable $createdAt,
    ) {
        $this->id = new UuidV7();
        $this->keyHash = self::hash($plainKey);
    }

    /**
     * A fast hash is safe here because keys are long and random, unlike passwords.
     * It has no salt, so the same key always gives the same hash and can be looked up.
     */
    public static function hash(#[\SensitiveParameter] string $plainKey): string
    {
        return hash('sha256', $plainKey);
    }

    public function revoke(\DateTimeImmutable $revokedAt): void
    {
        // Keep the first date if the key is revoked twice.
        $this->revokedAt ??= $revokedAt;
    }

    public function isRevoked(): bool
    {
        return null !== $this->revokedAt;
    }
}
