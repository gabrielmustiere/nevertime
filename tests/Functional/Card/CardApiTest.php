<?php

declare(strict_types=1);

namespace App\Tests\Functional\Card;

use ApiPlatform\Test\ApiTestCase;
use App\Tests\Functional\CallsClientApi;

/**
 * Cartes exposées par l'API client (story 006) : mêmes règles que le front et le backoffice (CardCatalog, CardManager).
 */
final class CardApiTest extends ApiTestCase
{
    use CallsClientApi;

    protected static ?bool $alwaysBootKernel = false;

    public function testCardsAreOnlyTheCustomerOnes(): void
    {
        $this->api()->request('GET', '/v1/cards');

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['totalItems' => 2, 'member' => [['@id' => '/v1/cards/c-1001', 'lastFour' => '4821', 'status' => 'active']]]);
    }

    public function testAnotherCustomerCardIsNotFound(): void
    {
        $this->api()->request('GET', '/v1/cards/c-1003');
        self::assertResponseStatusCodeSame(404);

        $this->api()->request('POST', '/v1/cards/c-1003/block');
        self::assertResponseStatusCodeSame(404);
    }

    public function testBlockingACardUsesTheSharedRule(): void
    {
        $this->api()->request('POST', '/v1/cards/c-1001/block');

        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['@id' => '/v1/cards/c-1001', 'status' => 'blocked']);
    }

    public function testUnblockingAnActiveCardIsAConflict(): void
    {
        $this->api()->request('POST', '/v1/cards/c-1001/unblock');

        self::assertResponseStatusCodeSame(409);
        // Même message que le flash du front et du backoffice.
        self::assertJsonContains(['detail' => 'La carte •••• •••• •••• 4821 est déjà active.']);
    }
}
