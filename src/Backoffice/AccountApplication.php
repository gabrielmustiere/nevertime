<?php

declare(strict_types=1);

namespace App\Backoffice;

use App\Enum\Type\ApplicationStatus;

/**
 * Dossier d'ouverture de compte en attente de décision (score de risque 0–100).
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
}
