<?php

declare(strict_types=1);

namespace App\Payments\Entities;

use App\Identity\Entities\Merchant;
use App\Payments\Enums\TransactionStatus;
use App\Shared\Enums\Currency;
use App\Shared\ValueObjects\Money;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity]
#[ORM\Table(name: 'transaction')]
// The database, not PHP, guarantees that a merchant can use an idempotency key only once.
#[ORM\UniqueConstraint(name: 'uniq_transaction_merchant_key', fields: ['merchant', 'idempotencyKey'])]
#[ORM\Index(name: 'idx_transaction_merchant_created', fields: ['merchant', 'createdAt', 'id'])]
#[ORM\Index(name: 'idx_transaction_merchant_status', fields: ['merchant', 'status', 'createdAt'])]
final class Transaction
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public private(set) Uuid $id;

    #[ORM\Column(type: Types::BIGINT)]
    private int $amountMinor;

    #[ORM\Column(type: Types::STRING, length: 3, enumType: Currency::class)]
    private Currency $currency;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: TransactionStatus::class)]
    public private(set) TransactionStatus $status = TransactionStatus::Pending;

    // The columns below stay empty until the worker has processed the transaction.

    #[ORM\Column(type: Types::STRING, length: 2, nullable: true)]
    public private(set) ?string $cardCountry = null;

    #[ORM\Column(type: Types::BIGINT, nullable: true)]
    private ?int $eurAmountMinor = null;

    #[ORM\Column(type: Types::BIGINT, nullable: true)]
    private ?int $feeMinor = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    public private(set) ?string $failureReason = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public private(set) ?\DateTimeImmutable $calculatedAt = null;

    /**
     * @param string $requestHash SHA-256 of the request body, as 64 hexadecimal characters
     * @param string $bin         first digits of the card number; the full number is never stored
     */
    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        public private(set) Merchant $merchant,

        // Binary collation: "abc" and "ABC" are different keys.
        #[ORM\Column(type: Types::STRING, length: 255, options: ['collation' => 'utf8mb4_0900_bin'])]
        public private(set) string $idempotencyKey,

        #[ORM\Column(type: Types::STRING, length: 64, options: ['fixed' => true])]
        public private(set) string $requestHash,

        Money $amount,

        #[ORM\Column(type: Types::STRING, length: 8)]
        public private(set) string $bin,

        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        public private(set) \DateTimeImmutable $createdAt,
    ) {
        if ($amount->minorUnits <= 0) {
            throw new \InvalidArgumentException('A transaction amount must be greater than zero.');
        }

        $this->id = new UuidV7();
        $this->amountMinor = $amount->minorUnits;
        $this->currency = $amount->currency;
    }

    public function amount(): Money
    {
        return new Money($this->amountMinor, $this->currency);
    }

    public function eurAmount(): ?Money
    {
        return null === $this->eurAmountMinor ? null : new Money($this->eurAmountMinor, Currency::EUR);
    }

    public function fee(): ?Money
    {
        return null === $this->feeMinor ? null : new Money($this->feeMinor, Currency::EUR);
    }
}
