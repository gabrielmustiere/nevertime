<?php

declare(strict_types=1);

namespace App\Tests\Functional\AccountOpening;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class OnboardingCloseTest extends WebTestCase
{
    private const string HOTWIRE_NATIVE_UA = 'Mozilla/5.0 (Linux; Android 16) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Mobile Safari/537.36 Hotwire Native Android; Turbo Native Android';

    public function testAppClosesTheModalAndRefreshesTheScreenBelow(): void
    {
        $client = static::createClient(server: ['HTTP_USER_AGENT' => self::HOTWIRE_NATIVE_UA]);
        $client->request('GET', '/ouverture-de-compte/fermer');

        self::assertResponseStatusCodeSame(303);
        self::assertResponseRedirects('/refresh_historical_location');

        // Visiteur anonyme : la cible reste accessible, sinon l'app ouvrirait /login au lieu de fermer la modale.
        $client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    public function testBrowserIsRedirectedToTheHomePage(): void
    {
        // Route publique comme le reste du parcours : pas de redirection vers /login.
        $client = static::createClient();
        $client->request('GET', '/ouverture-de-compte/fermer');

        self::assertResponseStatusCodeSame(303);
        self::assertResponseRedirects('/');
    }

    public function testExitLinksPointToTheCloseRoute(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/ouverture-de-compte');

        self::assertSame('/ouverture-de-compte/fermer', $crawler->filter('[data-test="onboarding-quit"]')->attr('href'));
    }
}
