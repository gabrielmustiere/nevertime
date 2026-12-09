<?php

declare(strict_types=1);

namespace App\Tests\Unit\Sca\Service;

use App\Sca\Entity\ScaWallet;
use App\Sca\Enum\ScaWalletStatus;
use App\Sca\Exception\InvalidActivationCodeException;
use App\Sca\FakeTreezor\ProofVerifier;
use App\Sca\Repository\ScaWalletRepository;
use App\Sca\Service\ScaWalletManager;
use App\Security\Entity\User;
use App\Tests\Unit\Sca\JwsSigner;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class ScaWalletManagerTest extends TestCase
{
    private MockClock $clock;

    protected function setUp(): void
    {
        $this->clock = new MockClock('2026-12-07 10:00:00');
    }

    public function testCreatePendingReplacesExistingWalletWithFreshCode(): void
    {
        $user = new User();
        $existing = new ScaWallet($user, 'old', null, $this->clock->now());

        $repository = $this->createMock(ScaWalletRepository::class);
        $repository->method('findOneByUser')->willReturn($existing);
        $repository->expects($this->once())->method('remove')->with($existing);
        $repository->expects($this->once())->method('save');

        $wallet = $this->manager($repository)->createPending($user);

        self::assertSame(ScaWalletStatus::Pending, $wallet->getStatus());
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', (string) $wallet->getActivationCode());
        self::assertEquals($this->clock->now()->modify('+20 minutes'), $wallet->getActivationCodeExpiresAt());
    }

    public function testActivateConsumesCodeAndStoresKey(): void
    {
        $wallet = $this->pendingWallet();
        $repository = $this->createMock(ScaWalletRepository::class);
        $repository->method('findOneByActivationCode')->willReturn($wallet);
        $repository->expects($this->once())->method('save')->with($wallet);

        $publicKey = new JwsSigner()->publicKeyPem();
        $this->manager($repository)->activate('code', $publicKey);

        self::assertSame(ScaWalletStatus::Active, $wallet->getStatus());
        self::assertSame($publicKey, $wallet->getPublicKey());
        self::assertNull($wallet->getActivationCode());
    }

    public function testActivateRejectsUnknownCode(): void
    {
        $this->expectException(InvalidActivationCodeException::class);

        $repository = $this->createStub(ScaWalletRepository::class);
        $repository->method('findOneByActivationCode')->willReturn(null);

        $this->manager($repository)->activate('unknown', new JwsSigner()->publicKeyPem());
    }

    public function testActivateRejectsExpiredCode(): void
    {
        $this->expectException(InvalidActivationCodeException::class);

        $repository = $this->createStub(ScaWalletRepository::class);
        $repository->method('findOneByActivationCode')->willReturn($this->pendingWallet());
        $this->clock->modify('+21 minutes');

        $this->manager($repository)->activate('code', new JwsSigner()->publicKeyPem());
    }

    public function testActivateRejectsAlreadyActiveWallet(): void
    {
        $this->expectException(InvalidActivationCodeException::class);

        $wallet = $this->pendingWallet();
        $wallet->activate(new JwsSigner()->publicKeyPem());
        $repository = $this->createStub(ScaWalletRepository::class);
        $repository->method('findOneByActivationCode')->willReturn($wallet);

        $this->manager($repository)->activate('code', new JwsSigner()->publicKeyPem());
    }

    public function testActivateRejectsNonP256Key(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $repository = $this->createStub(ScaWalletRepository::class);
        $repository->method('findOneByActivationCode')->willReturn($this->pendingWallet());

        $this->manager($repository)->activate('code', 'not a key');
    }

    private function pendingWallet(): ScaWallet
    {
        return new ScaWallet(new User(), 'code', $this->clock->now()->modify('+20 minutes'), $this->clock->now());
    }

    private function manager(ScaWalletRepository $repository): ScaWalletManager
    {
        return new ScaWalletManager($repository, new ProofVerifier(), $this->clock);
    }
}
