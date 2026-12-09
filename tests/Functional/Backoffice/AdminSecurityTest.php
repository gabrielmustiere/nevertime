<?php

declare(strict_types=1);

namespace App\Tests\Functional\Backoffice;

use App\Security\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AdminSecurityTest extends WebTestCase
{
    use BackofficeClient;

    public function testAnonymousIsRedirectedToAdminLogin(): void
    {
        $client = $this->createBackofficeClient(loggedIn: false);

        $client->request('GET', '/');

        self::assertResponseRedirects('http://admin.localhost/login');
    }

    public function testAdminLoginPageIsServedOnAdminHost(): void
    {
        $client = $this->createBackofficeClient(loggedIn: false);

        $client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-test="admin-login-form"]');
    }

    public function testAdminCanLogInAndReachDashboard(): void
    {
        $client = $this->createBackofficeClient(loggedIn: false);
        $client->request('GET', '/login');

        $client->submitForm('Se connecter', [
            '_username' => 'backoffice@example.com',
            '_password' => 'password',
        ]);

        self::assertResponseRedirects('http://admin.localhost/');
        $client->followRedirect();
        self::assertSelectorTextSame('[data-test="admin-page-title"]', 'Tableau de bord');
    }

    public function testWrongPasswordShowsError(): void
    {
        $client = $this->createBackofficeClient(loggedIn: false);
        $client->request('GET', '/login');

        $client->submitForm('Se connecter', [
            '_username' => 'backoffice@example.com',
            '_password' => 'wrong',
        ]);
        $client->followRedirect();

        self::assertSelectorExists('[data-test="admin-login-error"]');
    }

    public function testClientCredentialsAreRejectedByAdminFirewall(): void
    {
        $client = $this->createBackofficeClient(loggedIn: false);
        $client->request('GET', '/login');

        $client->submitForm('Se connecter', [
            '_username' => 'admin@example.com',
            '_password' => 'password',
        ]);
        $client->followRedirect();

        self::assertSelectorExists('[data-test="admin-login-error"]');
    }

    public function testClientSessionDoesNotOpenBackoffice(): void
    {
        $client = $this->createBackofficeClient(loggedIn: false);
        $repository = static::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $repository);
        $user = $repository->findOneBy(['email' => 'admin@example.com']);
        self::assertNotNull($user);
        $client->loginUser($user, 'main');

        $client->request('GET', '/');

        self::assertResponseRedirects('http://admin.localhost/login');
    }

    public function testAdminSessionDoesNotOpenClientApp(): void
    {
        $client = $this->createBackofficeClient();

        $client->request('GET', '/', [], [], ['HTTP_HOST' => 'localhost']);

        self::assertResponseRedirects('http://localhost/login');
    }
}
