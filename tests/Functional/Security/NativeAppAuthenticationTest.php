<?php

declare(strict_types=1);

namespace App\Tests\Functional\Security;

use App\Tests\Functional\LogsInAdmin;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Dans l'app, la connexion s'ouvre en modale par-dessus l'onglet (règle 8 du pitch 005).
 */
final class NativeAppAuthenticationTest extends WebTestCase
{
    use LogsInAdmin;

    private const string HOTWIRE_NATIVE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Hotwire Native iOS; Turbo Native iOS';

    public function testAppReceivesUnauthorizedInsteadOfARedirect(): void
    {
        $client = static::createClient(server: ['HTTP_USER_AGENT' => self::HOTWIRE_NATIVE_UA]);
        $client->request('GET', '/cartes');

        self::assertResponseStatusCodeSame(401);
    }

    public function testBrowserIsStillRedirectedToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/cartes');

        self::assertResponseRedirects('/login');
    }

    public function testLoginInsideTheAppClosesTheModalAndRefreshesTheScreenBelow(): void
    {
        $client = static::createClient(server: ['HTTP_USER_AGENT' => self::HOTWIRE_NATIVE_UA]);
        $this->submitLogin($client);

        self::assertResponseStatusCodeSame(303);
        self::assertResponseRedirects('/refresh_historical_location');
    }

    public function testLoginInABrowserKeepsTheDefaultTarget(): void
    {
        $client = static::createClient();
        $this->submitLogin($client);

        self::assertResponseRedirects('/');
    }

    public function testLoginPageSendsAnAuthenticatedUserHome(): void
    {
        $client = static::createClient();
        $this->logInAdmin($client);
        $client->request('GET', '/login');

        self::assertResponseRedirects('/');
    }

    public function testLogoutLeadsToTheLoginPage(): void
    {
        $client = static::createClient();
        $this->logInAdmin($client);
        $client->request('GET', '/logout');

        self::assertResponseRedirects('/login');
    }

    private function submitLogin(KernelBrowser $client): void
    {
        $crawler = $client->request('GET', '/login');
        $client->submit($crawler->filter('form')->form([
            '_username' => 'admin@example.com',
            '_password' => 'password',
        ]));
    }
}
