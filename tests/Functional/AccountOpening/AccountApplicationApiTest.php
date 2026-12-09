<?php

declare(strict_types=1);

namespace App\Tests\Functional\AccountOpening;

use ApiPlatform\Test\ApiTestCase;
use App\Tests\Functional\CallsClientApi;

/**
 * Dépôt de dossier par l'API client (story 006) : même manager et mêmes contraintes que l'onboarding du front.
 */
final class AccountApplicationApiTest extends ApiTestCase
{
    use CallsClientApi;

    protected static ?bool $alwaysBootKernel = false;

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
