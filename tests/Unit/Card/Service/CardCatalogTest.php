<?php

declare(strict_types=1);

namespace App\Tests\Unit\Card\Service;

use App\Card\Model\Card;
use App\Card\Service\CardCatalog;
use PHPUnit\Framework\TestCase;

final class CardCatalogTest extends TestCase
{
    public function testIdentifiersAreUnique(): void
    {
        $ids = array_map(static fn (Card $c): string => $c->id, (new CardCatalog())->cards());

        self::assertSame($ids, array_unique($ids));
    }

    public function testCardsOfReturnsOnlyTheCustomerCards(): void
    {
        $cards = (new CardCatalog())->cardsOf('NS-2049-7731');

        self::assertSame(['c-1001', 'c-1002'], array_map(static fn (Card $c): string => $c->id, $cards));
    }

    public function testCardOfHidesAnotherCustomerCard(): void
    {
        $catalog = new CardCatalog();

        self::assertSame('c-1001', $catalog->cardOf('NS-2049-7731', 'c-1001')?->id);
        self::assertNull($catalog->cardOf('NS-2049-7731', 'c-1003'));
        self::assertNull($catalog->cardOf('NS-2049-7731', 'inconnu'));
    }

    public function testUnknownCardIsNull(): void
    {
        self::assertNull((new CardCatalog())->card('inconnu'));
    }
}
