<?php

declare(strict_types=1);

namespace App\Backoffice;

use App\Enum\Type\CardStatus;

/**
 * Carte bancaire vue du backoffice. Dépenses du mois en centimes.
 */
final readonly class BackofficeCard
{
    public function __construct(
        public string $id,
        public string $customerId,
        public string $customerName,
        public string $product,
        public string $lastFour,
        public string $expiresAt,
        public CardStatus $status,
        public int $monthlySpendCents,
    ) {
    }

    public function maskedNumber(): string
    {
        return '•••• •••• •••• ' . $this->lastFour;
    }
}
