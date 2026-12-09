<?php

declare(strict_types=1);

namespace App\Bank\Model;

use App\Bank\Enum\TransactionCategory;
use App\Bank\Enum\TransactionType;

/**
 * Opération bancaire de démo. Montant en centimes (négatif = débit, positif = crédit).
 */
final readonly class Transaction
{
    public function __construct(
        public string $label,
        public int $amountCents,
        public \DateTimeImmutable $date,
        public TransactionCategory $category,
    ) {
    }

    public function isCredit(): bool
    {
        return TransactionType::Credit === $this->type();
    }

    public function type(): TransactionType
    {
        return $this->amountCents < 0 ? TransactionType::Debit : TransactionType::Credit;
    }
}
