<?php

declare(strict_types=1);

namespace App\Tests\Functional\Backoffice;

use App\Tests\Functional\LogsInAdmin;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AdminHostIsolationTest extends WebTestCase
{
    use BackofficeClient;
    use LogsInAdmin;

    private const string HOTWIRE_NATIVE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Hotwire Native iOS; Turbo Native iOS';

    public function testClientRouteIsNotServedOnAdminHost(): void
    {
        $client = $this->createBackofficeClient();

        $client->request('GET', '/profil');

        self::assertResponseStatusCodeSame(404);
    }

    public function testClientRouteReturns404EvenAnonymously(): void
    {
        $client = $this->createBackofficeClient(loggedIn: false);

        $client->request('GET', '/profil');

        self::assertResponseStatusCodeSame(404);
    }

    public function testRootAndLoginResolveToAdminScreensOnAdminHost(): void
    {
        $client = $this->createBackofficeClient();

        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertRouteSame('admin_dashboard');

        $client->request('GET', '/login');
        self::assertResponseIsSuccessful();
        self::assertRouteSame('admin_login');
    }

    public function testBackofficeIsNotServedOnClientHost(): void
    {
        $client = static::createClient();
        $this->logInAdmin($client);

        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertRouteSame('app_bank_home');
    }

    public function testHotwireNativeAppIsBlockedOnAdminHost(): void
    {
        $client = $this->createBackofficeClient(loggedIn: false);

        $client->request('GET', '/login', [], [], ['HTTP_USER_AGENT' => self::HOTWIRE_NATIVE_UA]);

        self::assertResponseStatusCodeSame(403);
        self::assertSelectorExists('[data-test="admin-mobile-blocked"]');
    }

    public function testHotwireNativeAppIsBlockedEvenWhenLoggedIn(): void
    {
        $client = $this->createBackofficeClient();

        $client->request('GET', '/', [], [], ['HTTP_USER_AGENT' => self::HOTWIRE_NATIVE_UA]);

        self::assertResponseStatusCodeSame(403);
    }

    public function testHotwireNativeAppIsUnaffectedOnClientHost(): void
    {
        $client = static::createClient();
        $this->logInAdmin($client);

        $client->request('GET', '/', [], [], ['HTTP_USER_AGENT' => self::HOTWIRE_NATIVE_UA]);

        self::assertResponseIsSuccessful();
    }
}
