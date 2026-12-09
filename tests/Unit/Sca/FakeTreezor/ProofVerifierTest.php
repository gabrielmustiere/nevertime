<?php

declare(strict_types=1);

namespace App\Tests\Unit\Sca\FakeTreezor;

use App\Sca\Entity\ScaWallet;
use App\Sca\Exception\InvalidProofException;
use App\Sca\FakeTreezor\ProofVerifier;
use App\Security\Entity\User;
use App\Tests\Unit\Sca\JwsSigner;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProofVerifierTest extends TestCase
{
    private const string URL = 'https://nevertime.wip/sca/transfer';
    private const array BODY = ['amount' => '125.00', 'currency' => 'EUR', 'beneficiary' => ['name' => 'Alice Martin', 'iban' => 'FR7630006000011234567890189']];

    private JwsSigner $signer;

    protected function setUp(): void
    {
        $this->signer = new JwsSigner();
    }

    public function testAcceptsValidProof(): void
    {
        $this->expectNotToPerformAssertions();

        new ProofVerifier()->verify($this->activeWallet($this->signer), $this->signer->sign(self::URL, self::BODY), self::URL, self::BODY);
    }

    public function testAcceptsBodyWithDifferentKeyOrder(): void
    {
        $this->expectNotToPerformAssertions();

        $reordered = ['beneficiary' => ['iban' => 'FR7630006000011234567890189', 'name' => 'Alice Martin'], 'currency' => 'EUR', 'amount' => '125.00'];

        new ProofVerifier()->verify($this->activeWallet($this->signer), $this->signer->sign(self::URL, $reordered), self::URL, self::BODY);
    }

    public function testRejectsSignatureFromAnotherKey(): void
    {
        $this->expectException(InvalidProofException::class);

        new ProofVerifier()->verify($this->activeWallet(new JwsSigner()), $this->signer->sign(self::URL, self::BODY), self::URL, self::BODY);
    }

    public function testRejectsAlteredBody(): void
    {
        $this->expectException(InvalidProofException::class);

        $altered = ['amount' => '9999.00'] + self::BODY;

        new ProofVerifier()->verify($this->activeWallet($this->signer), $this->signer->sign(self::URL, self::BODY), self::URL, $altered);
    }

    public function testRejectsOtherUrl(): void
    {
        $this->expectException(InvalidProofException::class);

        new ProofVerifier()->verify($this->activeWallet($this->signer), $this->signer->sign('https://evil.test/transfer', self::BODY), self::URL, self::BODY);
    }

    public function testRejectsTamperedPayloadKeepingSignature(): void
    {
        $this->expectException(InvalidProofException::class);

        [$header, , $signature] = explode('.', $this->signer->sign(self::URL, self::BODY));
        $forged = JwsSigner::encode((string) json_encode(['url' => self::URL, 'body' => ['amount' => '9999.00'] + self::BODY]));

        new ProofVerifier()->verify($this->activeWallet($this->signer), $header . '.' . $forged . '.' . $signature, self::URL, ['amount' => '9999.00'] + self::BODY);
    }

    public function testRejectsPendingWallet(): void
    {
        $this->expectException(InvalidProofException::class);

        $wallet = new ScaWallet(new User(), 'code', new \DateTimeImmutable('+20 minutes'), new \DateTimeImmutable());

        new ProofVerifier()->verify($wallet, $this->signer->sign(self::URL, self::BODY), self::URL, self::BODY);
    }

    #[DataProvider('malformedJwsProvider')]
    public function testRejectsMalformedJws(string $jws): void
    {
        $this->expectException(InvalidProofException::class);

        new ProofVerifier()->verify($this->activeWallet($this->signer), $jws, self::URL, self::BODY);
    }

    /** @return iterable<string, array{string}> */
    public static function malformedJwsProvider(): iterable
    {
        yield 'vide' => [''];
        yield 'deux segments' => ['abc.def'];
        yield 'header non JSON' => ['%%%.e30.AAAA'];
        yield 'alg none' => [JwsSigner::encode('{"alg":"none"}') . '.' . JwsSigner::encode('{}') . '.'];
        yield 'signature trop courte' => [JwsSigner::encode('{"alg":"ES256"}') . '.' . JwsSigner::encode('{}') . '.' . JwsSigner::encode('short')];
    }

    private function activeWallet(JwsSigner $signer): ScaWallet
    {
        $wallet = new ScaWallet(new User(), 'code', new \DateTimeImmutable('+20 minutes'), new \DateTimeImmutable());
        $wallet->activate($signer->publicKeyPem());

        return $wallet;
    }
}
