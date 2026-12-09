<?php

declare(strict_types=1);

namespace App\Backoffice\Model;

/**
 * Client vu du backoffice. Encours total en centimes.
 */
final readonly class BackofficeCustomer
{
    public function __construct(
        public string $id,
        public string $firstName,
        public string $lastName,
        public string $email,
        public string $city,
        public string $segment,
        public int $totalBalanceCents,
        public \DateTimeImmutable $memberSince,
        public bool $flagged = false,
    ) {
    }

    public function fullName(): string
    {
        return $this->firstName . ' ' . $this->lastName;
    }

    public function initials(): string
    {
        return mb_strtoupper(mb_substr($this->firstName, 0, 1) . mb_substr($this->lastName, 0, 1));
    }
}
