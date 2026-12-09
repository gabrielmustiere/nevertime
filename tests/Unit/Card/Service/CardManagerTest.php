<?php

declare(strict_types=1);

namespace App\Tests\Unit\Card\Service;

use App\Card\Enum\CardStatus;
use App\Card\Exception\CardStatusUnchangedException;
use App\Card\Model\Card;
use App\Card\Service\CardCatalog;
use App\Card\Service\CardManager;
use PHPUnit\Framework\TestCase;

final class CardManagerTest extends TestCase
{
    public function testBlockingAnActiveCard(): void
    {
        $card = $this->card('c-1001');

        $blocked = (new CardManager())->block($card);

        self::assertSame(CardStatus::Blocked, $blocked->status);
        self::assertSame(CardStatus::Active, $card->status, 'La carte d\'origine est immuable.');
    }

    public function testUnblockingABlockedCard(): void
    {
        self::assertSame(CardStatus::Active, (new CardManager())->unblock($this->card('c-1006'))->status);
    }

    public function testBlockingAnAlreadyBlockedCardIsRefused(): void
    {
        $this->expectException(CardStatusUnchangedException::class);
        $this->expectExceptionMessage('La carte •••• •••• •••• 9104 est déjà bloquée.');

        (new CardManager())->block($this->card('c-1006'));
    }

    public function testUnblockingAnActiveCardIsRefused(): void
    {
        $this->expectException(CardStatusUnchangedException::class);
        $this->expectExceptionMessage('La carte •••• •••• •••• 4821 est déjà active.');

        (new CardManager())->unblock($this->card('c-1001'));
    }

    private function card(string $id): Card
    {
        $card = (new CardCatalog())->card($id);
        self::assertNotNull($card);

        return $card;
    }
}
