<?php

declare(strict_types=1);

namespace App\Tests\Functional\Shared;

use ApiPlatform\Test\ApiTestCase;
use App\Tests\Functional\CallsClientApi;

/**
 * Hôte API (story 006) : authentification par jeton, documentation publique et cloisonnement entre hôtes.
 */
final class ApiHostTest extends ApiTestCase
{
    use CallsClientApi;

    protected static ?bool $alwaysBootKernel = false;

    public function testRequestWithoutTokenIsUnauthorized(): void
    {
        $this->api(token: null)->request('GET', '/v1/cards');

        self::assertResponseStatusCodeSame(401);
    }

    public function testRequestWithWrongTokenIsUnauthorized(): void
    {
        $this->api(token: 'mauvais')->request('GET', '/v1/cards');

        self::assertResponseStatusCodeSame(401);
    }

    public function testDocumentationIsPublic(): void
    {
        $this->api(token: null)->request('GET', '/v1/docs', ['headers' => ['Accept' => 'text/html']]);

        self::assertResponseIsSuccessful();
    }

    public function testFrontRoutesAreNotServedOnApiHost(): void
    {
        $this->api()->request('GET', '/profil');

        self::assertResponseStatusCodeSame(404);
    }

    public function testApiRoutesAreNotServedOnClientHost(): void
    {
        static::createClient([], ['base_uri' => 'http://localhost', 'headers' => ['Authorization' => 'Bearer ' . self::TOKEN]])
            ->request('GET', '/v1/cards');

        // Hors de l'hôte API, les routes /v1 n'existent pas.
        self::assertResponseStatusCodeSame(404);
    }
}
