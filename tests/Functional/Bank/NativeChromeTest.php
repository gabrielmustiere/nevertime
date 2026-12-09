<?php

declare(strict_types=1);

namespace App\Tests\Functional\Bank;

use App\Search\Service\MeilisearchClientFactory;
use App\Search\Service\TransactionIndex;
use App\Tests\Functional\LogsInAdmin;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Dans l'app Hotwire Native, la page ne rend pas le chrome que le système affiche déjà.
 */
final class NativeChromeTest extends WebTestCase
{
    use LogsInAdmin;

    private const string HOTWIRE_NATIVE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Hotwire Native iOS; Turbo Native iOS';

    public function testNoWebNavigationInsideTheApp(): void
    {
        $crawler = $this->requestAsNativeApp('/');

        self::assertCount(0, $crawler->filter('[data-test="web-tab-bar"]'));
        self::assertCount(0, $crawler->filter('[data-test="sidebar"]'));
    }

    public function testAccountScreenLeavesBackAndTitleToTheSystemBar(): void
    {
        $crawler = $this->requestAsNativeApp('/comptes/courant');

        self::assertCount(0, $crawler->filter('[data-test="account-back"]'));
        self::assertCount(0, $crawler->filter('[data-test="account-name"]'));
        self::assertCount(1, $crawler->filter('[data-test="account-type"]'));
        self::assertSame('Compte courant', $crawler->filter('title')->text());
    }

    public function testCardsScreenDoesNotRepeatTheSystemTitle(): void
    {
        $crawler = $this->requestAsNativeApp('/cartes');

        self::assertSame('Ma carte', $crawler->filter('title')->text());
        self::assertCount(0, $crawler->filter('[data-test="cards-title"]'));
    }

    public function testClientScreensHaveShortTitles(): void
    {
        foreach (['/' => 'Mes comptes', '/profil' => 'Profil', '/sca' => 'SCA'] as $path => $title) {
            self::ensureKernelShutdown();
            self::assertSame($title, $this->requestAsNativeApp($path)->filter('title')->text(), $path);
        }
    }

    private function requestAsNativeApp(string $path): Crawler
    {
        $client = static::createClient(server: ['HTTP_USER_AGENT' => self::HOTWIRE_NATIVE_UA]);
        $this->logInAdmin($client);
        // Le détail de compte interroge Meilisearch : un serveur injoignable le fait
        // basculer sur son état « recherche indisponible », sans dépendre de Docker.
        static::getContainer()->set(TransactionIndex::class, new TransactionIndex(
            (new MeilisearchClientFactory('http://127.0.0.1:1', 'unused'))->create(),
            'unused',
        ));

        $crawler = $client->request('GET', $path);
        self::assertResponseIsSuccessful();

        return $crawler;
    }
}
