<?php

declare(strict_types=1);

namespace App\Tests\Functional\Bank;

use ApiPlatform\Test\ApiTestCase;
use App\Tests\Functional\CallsClientApi;

/**
 * Comptes exposés par l'API client (story 006) : même source que le front (DemoBankProvider).
 */
final class AccountApiTest extends ApiTestCase
{
    use CallsClientApi;

    protected static ?bool $alwaysBootKernel = false;

    public function testAccountsComeFromTheSameSourceAsTheFront(): void
    {
        $this->api()->request('GET', '/v1/accounts');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/ld+json');
        self::assertJsonContains(['totalItems' => 4, 'member' => [['@id' => '/v1/accounts/courant', 'name' => 'Compte courant']]]);
    }

    public function testAccountShowsItsTransactions(): void
    {
        $response = $this->api()->request('GET', '/v1/accounts/livret-a');

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['id' => 'livret-a', 'balanceCents' => 1240000]);
        self::assertCount(4, $response->toArray()['transactions']);
    }

    public function testUnknownAccountIsNotFound(): void
    {
        $this->api()->request('GET', '/v1/accounts/inconnu');

        self::assertResponseStatusCodeSame(404);
    }
}
