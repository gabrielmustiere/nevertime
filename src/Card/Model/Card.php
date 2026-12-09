<?php

declare(strict_types=1);

namespace App\Card\Model;

use App\Card\Enum\CardStatus;

/**
 * Carte bancaire, partagée par le front client, le backoffice et l'API. Dépenses du mois en centimes.
 */
final readonly class Card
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

    public function withStatus(CardStatus $status): self
    {
        return new self($this->id, $this->customerId, $this->customerName, $this->product, $this->lastFour, $this->expiresAt, $status, $this->monthlySpendCents);
    }
}
