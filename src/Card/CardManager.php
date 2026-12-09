<?php

declare(strict_types=1);

namespace App\Card;

use App\Card\Exception\CardStatusUnchangedException;
use App\Enum\Type\CardStatus;

/**
 * Règles de blocage des cartes, appelées à l'identique par le front client, le backoffice et l'API.
 *
 * Tout est en mémoire (POC) : la carte renvoyée porte le nouveau statut, rien n'est conservé.
 */
final class CardManager
{
    public function block(Card $card): Card
    {
        return $this->changeStatus($card, CardStatus::Blocked);
    }

    public function unblock(Card $card): Card
    {
        return $this->changeStatus($card, CardStatus::Active);
    }

    public function changeStatus(Card $card, CardStatus $status): Card
    {
        if ($card->status === $status) {
            throw new CardStatusUnchangedException($card);
        }

        return $card->withStatus($status);
    }
}
