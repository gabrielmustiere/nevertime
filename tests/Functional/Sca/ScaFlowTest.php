<?php

declare(strict_types=1);

namespace App\Tests\Functional\Sca;

use App\Repository\UserRepository;
use App\Tests\Unit\Sca\JwsSigner;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ScaFlowTest extends WebTestCase
{
    private const array TRANSFER = [
        'amount' => '125.00',
        'currency' => 'EUR',
        'beneficiary' => ['name' => 'Alice Martin', 'iban' => 'FR76 3000 6000 0112 3456 7890 189'],
        'label' => 'Remboursement week-end',
    ];

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    protected function tearDown(): void
    {
        $this->json('DELETE', '/sca/wallet');
        parent::tearDown();
    }

    public function testAnonymousIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/sca');

        self::assertResponseRedirects('/login');
    }

    public function testPageExplainsItOnlyWorksInTheApp(): void
    {
        $this->login();
        $this->client->request('GET', '/sca');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-test="sca-unavailable"]');
        self::assertSelectorTextContains('[data-test="sca-wallet-status"]', 'Aucun wallet.');
    }

    public function testWriteEndpointsRequireJson(): void
    {
        $this->login();
        $this->client->request('POST', '/sca/wallet');

        self::assertResponseStatusCodeSame(404);
    }

    public function testEnrollThenSignTransfer(): void
    {
        $this->login();
        $signer = new JwsSigner();
        $activationCode = $this->createWallet();

        $this->json('POST', '/fake-treezor/sca/activate', ['activationCode' => $activationCode, 'publicKey' => $signer->publicKeyPem()]);
        self::assertResponseStatusCodeSame(204);

        $jws = $signer->sign('http://localhost/sca/transfer', self::TRANSFER);
        $this->json('POST', '/sca/transfer', ['body' => self::TRANSFER, 'sca' => $jws]);
        self::assertResponseIsSuccessful();
        self::assertSame(['status' => 'accepted'], $this->responseData());

        $this->client->request('GET', '/sca');
        self::assertSelectorTextContains('[data-test="sca-wallet-status"]', 'Wallet actif.');
    }

    public function testTransferWithAlteredBodyIsRejected(): void
    {
        $this->login();
        $signer = new JwsSigner();
        $this->json('POST', '/fake-treezor/sca/activate', ['activationCode' => $this->createWallet(), 'publicKey' => $signer->publicKeyPem()]);

        $jws = $signer->sign('http://localhost/sca/transfer', self::TRANSFER);
        $this->json('POST', '/sca/transfer', ['body' => ['amount' => '9999.00'] + self::TRANSFER, 'sca' => $jws]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testActivationCodeIsSingleUse(): void
    {
        $this->login();
        $activationCode = $this->createWallet();
        $this->json('POST', '/fake-treezor/sca/activate', ['activationCode' => $activationCode, 'publicKey' => new JwsSigner()->publicKeyPem()]);

        $this->json('POST', '/fake-treezor/sca/activate', ['activationCode' => $activationCode, 'publicKey' => new JwsSigner()->publicKeyPem()]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['error' => 498], $this->responseData());
    }

    public function testDeletedWalletNoLongerSigns(): void
    {
        $this->login();
        $signer = new JwsSigner();
        $this->json('POST', '/fake-treezor/sca/activate', ['activationCode' => $this->createWallet(), 'publicKey' => $signer->publicKeyPem()]);

        $this->json('DELETE', '/sca/wallet');
        self::assertResponseStatusCodeSame(204);

        $this->json('POST', '/sca/transfer', ['body' => self::TRANSFER, 'sca' => $signer->sign('http://localhost/sca/transfer', self::TRANSFER)]);
        self::assertResponseStatusCodeSame(422);
    }

    private function login(): void
    {
        $repository = static::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $repository);
        $user = $repository->findOneBy(['email' => 'admin@example.com']);
        self::assertNotNull($user, 'La fixture admin@example.com doit être chargée en base de test.');
        $this->client->loginUser($user);
    }

    private function createWallet(): string
    {
        $this->json('POST', '/sca/wallet');
        self::assertResponseIsSuccessful();
        $data = $this->responseData();
        self::assertIsString($data['activationCode'] ?? null);
        self::assertSame('http://localhost/fake-treezor/sca/activate', $data['activationUrl'] ?? null);

        return $data['activationCode'];
    }

    /** @param array<mixed> $payload */
    private function json(string $method, string $uri, array $payload = []): void
    {
        $this->client->request($method, $uri, server: ['CONTENT_TYPE' => 'application/json'], content: (string) json_encode($payload));
    }

    /** @return array<mixed> */
    private function responseData(): array
    {
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($data);

        return $data;
    }
}
