<?php

declare(strict_types=1);

namespace App\Card\Service;

use App\Card\Enum\CardStatus;
use App\Card\Model\Card;

/**
 * Cartes de démo, 100 % factices et en mémoire (cf. DemoBankProvider) : aucune persistance.
 *
 * Les deux premières appartiennent à Camille Moreau, la cliente de l'app.
 */
final class CardCatalog
{
    /**
     * @return list<Card>
     */
    public function cards(): array
    {
        return [
            new Card('c-1001', 'NS-2049-7731', 'Camille Moreau', 'Visa Premier', '4821', '09/28', CardStatus::Active, 184250),
            new Card('c-1002', 'NS-2049-7731', 'Camille Moreau', 'Visa Classic (virtuelle)', '7310', '03/27', CardStatus::Active, 12990),
            new Card('c-1003', 'NS-1187-0254', 'Julien Lefèvre', 'Visa Classic', '0458', '11/27', CardStatus::Active, 96430),
            new Card('c-1004', 'NS-3320-4471', 'Sophie Garnier', 'Visa Classic', '6627', '05/29', CardStatus::Active, 41275),
            new Card('c-1005', 'NS-0915-6630', 'Atelier Durand SARL', 'Visa Business', '3392', '01/28', CardStatus::Active, 1268400),
            new Card('c-1006', 'NS-4402-1958', 'Karim Benali', 'Visa Classic', '9104', '07/27', CardStatus::Blocked, 0),
            new Card('c-1007', 'NS-2268-3317', 'Élodie Roussel', 'Visa Infinite', '2286', '10/29', CardStatus::Active, 532180),
            new Card('c-1008', 'NS-5531-0782', 'Thomas Mercier', 'Visa Classic', '5570', '02/28', CardStatus::Active, 68920),
            new Card('c-1009', 'NS-6610-2245', 'Inès Fontaine', 'Visa Premier', '1843', '12/28', CardStatus::Active, 157360),
            new Card('c-1010', 'NS-7084-9903', 'Lucas Perrin', 'Visa Classic', '6031', '04/29', CardStatus::Blocked, 0),
            new Card('c-1011', 'NS-8142-5526', 'Boulangerie Chevalier', 'Visa Business', '7719', '08/28', CardStatus::Active, 845210),
        ];
    }

    public function card(string $id): ?Card
    {
        foreach ($this->cards() as $card) {
            if ($card->id === $id) {
                return $card;
            }
        }

        return null;
    }

    /**
     * Carte d'un client : celle d'un autre client est introuvable (front client et API).
     */
    public function cardOf(string $customerId, string $id): ?Card
    {
        $card = $this->card($id);

        return $card?->customerId === $customerId ? $card : null;
    }

    /**
     * @return list<Card>
     */
    public function cardsOf(string $customerId): array
    {
        return array_values(array_filter(
            $this->cards(),
            static fn (Card $card): bool => $card->customerId === $customerId,
        ));
    }
}
