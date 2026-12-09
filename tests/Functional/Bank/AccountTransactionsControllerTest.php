<?php

declare(strict_types=1);

namespace App\Tests\Functional\Bank;

use App\Tests\Functional\LogsInAdmin;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AccountTransactionsControllerTest extends WebTestCase
{
    use LogsInAdmin;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testAnonymousIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/api/comptes/courant/transactions');

        self::assertResponseRedirects('/login');
    }

    public function testAnonymousXhrIsNotStoredAsLoginTarget(): void
    {
        // Le composant envoie X-Requested-With : sans cet en-tête, l'URL de l'API deviendrait
        // la cible de redirection après login et l'utilisateur atterrirait sur du JSON.
        $this->client->request('GET', '/api/comptes/courant/transactions', server: ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

        self::assertResponseRedirects('/login');
        self::assertNull($this->client->getRequest()->getSession()->get('_security.main.target_path'));
    }

    public function testReturnsAccountTransactionsAsJson(): void
    {
        $this->logInAdmin($this->client);
        $this->client->request('GET', '/api/comptes/courant/transactions');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($data);
        self::assertNotEmpty($data);
        self::assertIsArray($data[0]);
        self::assertEqualsCanonicalizing(['label', 'amountCents', 'date', 'category', 'credit'], array_keys($data[0]));
        self::assertIsString($data[0]['label']);
        self::assertIsInt($data[0]['amountCents']);
        self::assertIsString($data[0]['date']);
        self::assertNotFalse(\DateTimeImmutable::createFromFormat(\DateTimeInterface::RFC3339, $data[0]['date']));
        self::assertIsString($data[0]['category']);
        self::assertIsBool($data[0]['credit']);
    }

    public function testUnknownAccountIsNotFound(): void
    {
        $this->logInAdmin($this->client);
        $this->client->request('GET', '/api/comptes/inconnu/transactions');

        self::assertResponseStatusCodeSame(404);
    }
}
