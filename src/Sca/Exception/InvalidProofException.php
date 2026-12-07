<?php

declare(strict_types=1);

namespace App\Sca\Exception;

/** Preuve SCA refusée : signature invalide, payload divergent ou wallet inactif. */
final class InvalidProofException extends \RuntimeException
{
}
