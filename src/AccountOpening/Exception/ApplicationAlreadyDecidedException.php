<?php

declare(strict_types=1);

namespace App\AccountOpening\Exception;

use App\AccountOpening\Model\AccountApplication;

final class ApplicationAlreadyDecidedException extends \DomainException
{
    public function __construct(AccountApplication $application)
    {
        parent::__construct(\sprintf('Le dossier %s est déjà %s.', $application->reference, mb_strtolower($application->status->label())));
    }
}
