<?php

declare(strict_types=1);

namespace App\Tests\Functional\Bank;

use App\Tests\Functional\GeneratesCsrfToken;
use App\Tests\Functional\LogsInAdmin;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Verrouillage de carte côté client : même règle (CardManager) que le backoffice et l'API.
 */
final class CardLockTest extends WebTestCase
{
    use GeneratesCsrfToken;
    use LogsInAdmin;

    public function testCardsPageShowsTheCustomerCardFromTheCatalog(): void
    {
        $client = static::createClient();
        $this->logInAdmin($client);

        $client->request('GET', '/cartes');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[data-test="card-number"]', '4821');
        self::assertSelectorExists('[data-test="card-lock-toggle"]');
    }

    public function testLockingTheCardRedirectsWithFlash(): void
    {
        $client = static::createClient();
        $this->logInAdmin($client);
        $crawler = $client->request('GET', '/cartes');

        $client->submit($crawler->filter('[data-test="card-lock-toggle"]')->form());

        self::assertResponseRedirects('/cartes');
        $client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', 'Votre carte est verrouillée.');
    }

    public function testUnlockingAnActiveCardShowsTheSharedRuleError(): void
    {
        $client = static::createClient();
        $this->logInAdmin($client);
        $form = $client->request('GET', '/cartes')->filter('[data-test="card-lock-toggle"]')->form();

        $client->submit($form, ['status' => 'active']);

        $client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', 'La carte •••• •••• •••• 4821 est déjà active.');
    }

    public function testAnotherCustomerCardIsNotFound(): void
    {
        $client = static::createClient();
        $this->logInAdmin($client);
        $client->request('GET', '/cartes');

        // c-1003 appartient à Julien Lefèvre : jeton CSRF valide, mais la carte n'est pas la sienne.
        $client->request('POST', '/cartes/c-1003/statut', ['_token' => $this->csrfToken($client, 'card-c-1003'), 'status' => 'blocked']);

        self::assertResponseStatusCodeSame(404);
    }

    public function testInvalidCsrfTokenIsRefused(): void
    {
        $client = static::createClient();
        $this->logInAdmin($client);

        $client->request('POST', '/cartes/c-1001/statut', ['_token' => 'invalide', 'status' => 'blocked']);

        self::assertResponseStatusCodeSame(403);
    }
}
