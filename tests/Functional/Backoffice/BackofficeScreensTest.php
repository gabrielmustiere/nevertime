<?php

declare(strict_types=1);

namespace App\Tests\Functional\Backoffice;

use App\Tests\Functional\GeneratesCsrfToken;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class BackofficeScreensTest extends WebTestCase
{
    use BackofficeClient;
    use GeneratesCsrfToken;

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function screens(): iterable
    {
        yield 'tableau de bord' => ['/', 'Tableau de bord'];
        yield 'clients' => ['/clients', 'Clients'];
        yield 'fiche client' => ['/clients/NS-2049-7731', 'Fiche client'];
        yield 'cartes' => ['/cartes', 'Cartes'];
        yield 'dossiers' => ['/dossiers', 'Dossiers d\'ouverture'];
        yield 'audit' => ['/audit', 'Journal d\'audit'];
    }

    #[DataProvider('screens')]
    public function testScreenRendersForAdmin(string $uri, string $title): void
    {
        $client = $this->createBackofficeClient();

        $client->request('GET', $uri);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('[data-test="admin-page-title"]', $title);
        self::assertSelectorTextSame('[data-test="admin-current-user"]', 'Alex Martin');
    }

    public function testDashboardShowsKpis(): void
    {
        $client = $this->createBackofficeClient();

        $client->request('GET', '/');

        self::assertSelectorCount(4, '[data-test="admin-kpi"]');
    }

    public function testCustomerSearchFiltersList(): void
    {
        $client = $this->createBackofficeClient();

        $client->request('GET', '/clients?q=moreau');
        self::assertSelectorCount(1, '[data-test="admin-customer-row"]');

        $client->request('GET', '/clients?q=introuvable');
        self::assertSelectorExists('[data-test="admin-customers-empty"]');
    }

    public function testMobileAppCustomerSheetShowsHerTransactions(): void
    {
        $client = $this->createBackofficeClient();

        $client->request('GET', '/clients/NS-2049-7731');

        self::assertSelectorTextSame('[data-test="admin-customer-name"]', 'Camille Moreau');
        self::assertSelectorExists('[data-test="admin-customer-transactions"]');
    }

    public function testUnknownCustomerIs404(): void
    {
        $client = $this->createBackofficeClient();

        $client->request('GET', '/clients/inconnu');

        self::assertResponseStatusCodeSame(404);
    }

    public function testBlockingCardFromCustomerSheetRedirectsBackWithFlash(): void
    {
        $client = $this->createBackofficeClient();
        $crawler = $client->request('GET', '/clients/NS-2049-7731');

        $client->submit($crawler->filter('[data-test="admin-card-toggle-c-1001"]')->form());

        self::assertResponseRedirects('/clients/NS-2049-7731');
        $client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', 'Carte •••• •••• •••• 4821 de Camille Moreau bloquée.');
    }

    public function testUnblockingCardFromCardsListRedirectsToList(): void
    {
        $client = $this->createBackofficeClient();
        $crawler = $client->request('GET', '/cartes');

        $client->submit($crawler->filter('[data-test="admin-card-toggle-c-1006"]')->form());

        self::assertResponseRedirects('/cartes');
        $client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', 'Karim Benali débloquée.');
    }

    public function testCardActionWithInvalidCsrfTokenIsRefused(): void
    {
        $client = $this->createBackofficeClient();

        $client->request('POST', '/cartes/c-1001/statut', ['_token' => 'invalide', 'status' => 'blocked']);

        self::assertResponseStatusCodeSame(403);
    }

    public function testApprovingApplicationRedirectsWithFlash(): void
    {
        $client = $this->createBackofficeClient();
        $crawler = $client->request('GET', '/dossiers');

        $client->submit($crawler->filter('[data-test="admin-application-approve-OUV-2026-0418"]')->form());

        self::assertResponseRedirects('/dossiers');
        $client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', 'Dossier OUV-2026-0418 de Manon Lambert validé.');
    }

    public function testRejectingApplicationRedirectsWithFlash(): void
    {
        $client = $this->createBackofficeClient();
        $crawler = $client->request('GET', '/dossiers');

        $client->submit($crawler->filter('[data-test="admin-application-reject-OUV-2026-0417"]')->form());

        $client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', 'Dossier OUV-2026-0417 de Hugo Bernard refusé.');
    }

    public function testApprovingApplicationWithIncompleteKycShowsError(): void
    {
        $client = $this->createBackofficeClient();
        $crawler = $client->request('GET', '/dossiers');

        $client->submit($crawler->filter('[data-test="admin-application-approve-OUV-2026-0416"]')->form());

        self::assertResponseRedirects('/dossiers');
        $client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', 'Le dossier OUV-2026-0416 ne peut pas être validé : KYC incomplet.');
    }

    public function testBlockingAnAlreadyBlockedCardShowsError(): void
    {
        $client = $this->createBackofficeClient();
        $client->request('GET', '/cartes');

        $client->request('POST', '/cartes/c-1006/statut', ['_token' => $this->csrfToken($client, 'card-c-1006'), 'status' => 'blocked']);

        self::assertResponseRedirects('/cartes');
        $client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', 'La carte •••• •••• •••• 9104 est déjà bloquée.');
    }

    public function testApplicationActionWithInvalidCsrfTokenIsRefused(): void
    {
        $client = $this->createBackofficeClient();

        $client->request('POST', '/dossiers/OUV-2026-0418/decision', ['_token' => 'invalide', 'decision' => 'approved']);

        self::assertResponseStatusCodeSame(403);
    }

    public function testUnknownCardStatusIsBadRequest(): void
    {
        $client = $this->createBackofficeClient();
        $form = $client->request('GET', '/cartes')->filter('[data-test="admin-card-toggle-c-1001"]')->form();

        $client->submit($form, ['status' => 'inconnu']);

        self::assertResponseStatusCodeSame(400);
    }

    public function testPendingIsNotAnAcceptedDecision(): void
    {
        $client = $this->createBackofficeClient();
        $client->request('GET', '/dossiers');

        $client->request('POST', '/dossiers/OUV-2026-0418/decision', [
            '_token' => $this->csrfToken($client, 'application-OUV-2026-0418'),
            'decision' => 'pending',
        ]);

        self::assertResponseStatusCodeSame(400);
    }

    public function testActionsOnUnknownIdentifiersAre404(): void
    {
        $client = $this->createBackofficeClient();
        $client->request('GET', '/cartes');

        $client->request('POST', '/cartes/inconnu/statut', ['_token' => $this->csrfToken($client, 'card-inconnu'), 'status' => 'blocked']);
        self::assertResponseStatusCodeSame(404);

        $client->request('POST', '/dossiers/inconnu/decision', ['_token' => $this->csrfToken($client, 'application-inconnu'), 'decision' => 'approved']);
        self::assertResponseStatusCodeSame(404);
    }
}
