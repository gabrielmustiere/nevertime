<?php

declare(strict_types=1);

namespace App\AccountOpening\Exception;

final class UnknownOfferException extends \DomainException
{
    public function __construct(string $slug)
    {
        parent::__construct(\sprintf('Offre « %s » inconnue.', $slug));
    }
}
