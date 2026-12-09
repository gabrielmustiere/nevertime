<?php

declare(strict_types=1);

namespace App\Card\Exception;

use App\Card\Enum\CardStatus;
use App\Card\Model\Card;

/**
 * Bloquer une carte déjà bloquée, ou débloquer une carte active.
 */
final class CardStatusUnchangedException extends \DomainException
{
    public function __construct(Card $card)
    {
        parent::__construct(\sprintf(
            'La carte %s est déjà %s.',
            $card->maskedNumber(),
            CardStatus::Blocked === $card->status ? 'bloquée' : 'active',
        ));
    }
}
