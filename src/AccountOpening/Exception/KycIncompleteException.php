<?php

declare(strict_types=1);

namespace App\AccountOpening\Exception;

use App\AccountOpening\Model\AccountApplication;

final class KycIncompleteException extends \DomainException
{
    public function __construct(AccountApplication $application)
    {
        parent::__construct(\sprintf('Le dossier %s ne peut pas être validé : KYC incomplet.', $application->reference));
    }
}
