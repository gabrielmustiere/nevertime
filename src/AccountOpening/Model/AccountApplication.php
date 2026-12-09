<?php

declare(strict_types=1);

namespace App\AccountOpening\Model;

use App\AccountOpening\Enum\ApplicationStatus;

/**
 * Dossier d'ouverture de compte (score de risque 0–100), partagé par le front client,
 * le backoffice et l'API.
 */
final readonly class AccountApplication
{
    public function __construct(
        public string $reference,
        public string $applicantName,
        public string $offerName,
        public \DateTimeImmutable $submittedAt,
        public ApplicationStatus $status,
        public int $riskScore,
        public bool $kycComplete,
    ) {
    }

    public function withStatus(ApplicationStatus $status): self
    {
        return new self($this->reference, $this->applicantName, $this->offerName, $this->submittedAt, $status, $this->riskScore, $this->kycComplete);
    }
}
