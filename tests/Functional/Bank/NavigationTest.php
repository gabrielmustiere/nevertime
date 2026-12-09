<?php

declare(strict_types=1);

namespace App\Tests\Functional\Bank;

use App\Search\Service\MeilisearchClientFactory;
use App\Search\Service\TransactionIndex;
use App\Tests\Functional\LogsInAdmin;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Navigation de l'espace client dans un navigateur (desktop et mobile).
 */
final class NavigationTest extends WebTestCase
{
    use LogsInAdmin;

    public function testNavigationListsExactlyAccountsCardsAndProfile(): void
    {
        $client = static::createClient();
        $this->logInAdmin($client);

        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        foreach (['[data-test="sidebar"]', '[data-test="web-tab-bar"]'] as $navigation) {
            self::assertSame(
                ['Comptes', 'Cartes', 'Profil'],
                $crawler->filter($navigation . ' a[data-test^="nav-"]')->each(static fn ($link): string => trim($link->text())),
                $navigation,
            );
        }
    }

    public function testProfileOffersTheThreeLabDemos(): void
    {
        $client = static::createClient();
        $this->logInAdmin($client);

        $crawler = $client->request('GET', '/profil');

        self::assertResponseIsSuccessful();
        self::assertSame(
            ['/webauthn', '/sca', '/react'],
            $crawler->filter('[data-test="labo"] a')->each(static fn ($link): ?string => $link->attr('href')),
        );
    }

    public function testBrowserKeepsWebBackLinkAndSuffixedTitle(): void
    {
        $client = static::createClient();
        $this->logInAdmin($client);
        // Meilisearch injoignable : la page s'affiche avec son état « recherche indisponible ».
        static::getContainer()->set(TransactionIndex::class, new TransactionIndex(
            (new MeilisearchClientFactory('http://127.0.0.1:1', 'unused'))->create(),
            'unused',
        ));

        $crawler = $client->request('GET', '/comptes/courant');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('[data-test="account-back"]'));
        self::assertStringEndsWith(' · Nevertime Solutions', $crawler->filter('title')->text());
    }
}
