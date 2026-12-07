<?php

declare(strict_types=1);

namespace App\Sca\Exception;

/** Code d'activation inconnu, expiré ou déjà consommé (code SDK 498). */
final class InvalidActivationCodeException extends \RuntimeException
{
}
