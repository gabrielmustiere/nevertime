<?php

declare(strict_types=1);

namespace App\AccountOpening\Exception;

use App\AccountOpening\Enum\ApplicationStatus;

/**
 * Seules les décisions « validé » et « refusé » sont acceptées.
 */
final class InvalidDecisionException extends \DomainException
{
    public function __construct(ApplicationStatus $decision)
    {
        parent::__construct(\sprintf('Décision « %s » inconnue.', $decision->value));
    }
}
