<?php

declare(strict_types=1);

namespace App\Tests\Functional\Api;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;

/**
 * API client (story 006) sur l'hôte API : mêmes services métier que le front et le backoffice.
 */
final class ClientApiTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = false;

    private const string TOKEN = 'nevertime-demo-token';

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

    public function testSubmittingAnApplicationUsesTheSharedManager(): void
    {
        $this->api()->request('POST', '/v1/account-applications', ['json' => $this->validApplication()]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            '@id' => '/v1/account-applications/OUV-2026-0419',
            'reference' => 'OUV-2026-0419',
            'applicantName' => 'Juliette Lecomte',
            'offerName' => 'Compte Confort',
            'status' => 'pending',
            'kycComplete' => true,
        ]);
    }

    public function testInvalidApplicationReturnsTheOnboardingFormMessages(): void
    {
        $payload = $this->validApplication();
        $payload['email'] = 'pas-un-email';
        $payload['birthDate'] = (new \DateTimeImmutable('-10 years'))->format('Y-m-d');
        unset($payload['consent']);

        $response = $this->api()->request('POST', '/v1/account-applications', ['json' => $payload]);

        self::assertResponseStatusCodeSame(422);
        $messages = array_column($response->toArray(false)['violations'], 'message', 'propertyPath');
        self::assertSame([
            'birthDate' => 'Vous devez être majeur (18 ans ou plus) pour ouvrir un compte.',
            'email' => "Cette adresse e-mail n'est pas valide.",
            'consent' => 'Vous devez accepter les conditions pour finaliser.',
        ], $messages);
    }

    public function testMalformedApplicationIsABadRequest(): void
    {
        $payload = $this->validApplication();
        $payload['birthDate'] = 'pas-une-date';

        $this->api()->request('POST', '/v1/account-applications', ['json' => $payload]);

        self::assertResponseStatusCodeSame(400);
    }

    public function testUnknownOfferIsUnprocessable(): void
    {
        $payload = $this->validApplication();
        $payload['offer'] = 'platine';

        $this->api()->request('POST', '/v1/account-applications', ['json' => $payload]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['detail' => 'Offre « platine » inconnue.']);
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

    private function api(?string $token = self::TOKEN): Client
    {
        $headers = ['Accept' => 'application/ld+json'];
        if (null !== $token) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        return static::createClient([], ['base_uri' => 'http://api.localhost', 'headers' => $headers]);
    }

    /**
     * @return array<string, string|bool>
     */
    private function validApplication(): array
    {
        return [
            'civility' => 'mme',
            'firstName' => 'Juliette',
            'lastName' => 'Lecomte',
            'birthDate' => '1990-04-12',
            'nationality' => 'FR',
            'email' => 'juliette.lecomte@example.fr',
            'phone' => '06 24 18 53 09',
            'addressLine' => '24 rue des Lilas',
            'postalCode' => '75011',
            'city' => 'Paris',
            'documentProvided' => true,
            'offer' => 'confort',
            'consent' => true,
        ];
    }
}
