<?php

declare(strict_types=1);

namespace App\Sca\Service;

use App\Sca\Entity\ScaWallet;
use App\Sca\Enum\ScaWalletStatus;
use App\Sca\Exception\InvalidActivationCodeException;
use App\Sca\Exception\InvalidProofException;
use App\Sca\FakeTreezor\ProofVerifier;
use App\Sca\Repository\ScaWalletRepository;
use App\Security\Entity\User;
use Psr\Clock\ClockInterface;

/**
 * Cycle de vie du wallet SCA factice (POC story 002, ADR-0004) :
 * création avec code d'activation, activation par le SDK, suppression, vérification de preuve.
 */
final readonly class ScaWalletManager
{
    private const string ACTIVATION_CODE_TTL = '+20 minutes';

    public function __construct(
        private ScaWalletRepository $repository,
        private ProofVerifier $proofVerifier,
        private ClockInterface $clock,
    ) {
    }

    public function findForUser(User $user): ?ScaWallet
    {
        return $this->repository->findOneByUser($user);
    }

    /** Un seul wallet par utilisateur : l'existant est remplacé. */
    public function createPending(User $user): ScaWallet
    {
        $this->delete($user);

        $now = $this->clock->now();
        $wallet = new ScaWallet(
            $user,
            bin2hex(random_bytes(16)),
            $now->modify(self::ACTIVATION_CODE_TTL),
            $now,
        );
        $this->repository->save($wallet);

        return $wallet;
    }

    /**
     * @throws InvalidActivationCodeException
     * @throws \InvalidArgumentException      si la clé publique n'est pas une clé EC P-256 en PEM
     */
    public function activate(string $activationCode, string $publicKeyPem): void
    {
        $wallet = $this->repository->findOneByActivationCode($activationCode);
        $expiresAt = $wallet?->getActivationCodeExpiresAt();
        if (null === $wallet || ScaWalletStatus::Pending !== $wallet->getStatus() || null === $expiresAt || $expiresAt <= $this->clock->now()) {
            throw new InvalidActivationCodeException('Code d\'activation invalide, expiré ou déjà utilisé.');
        }

        $key = openssl_pkey_get_public($publicKeyPem);
        $details = false === $key ? false : openssl_pkey_get_details($key);
        if (false === $details || 'prime256v1' !== ($details['ec']['curve_name'] ?? null)) {
            throw new \InvalidArgumentException('Clé publique EC P-256 attendue.');
        }

        $wallet->activate($publicKeyPem);
        $this->repository->save($wallet);
    }

    public function delete(User $user): void
    {
        $wallet = $this->repository->findOneByUser($user);
        if (null !== $wallet) {
            $this->repository->remove($wallet);
        }
    }

    /**
     * @param array<mixed> $body
     *
     * @throws InvalidProofException
     */
    public function verifyProof(User $user, string $jws, string $url, array $body): void
    {
        $wallet = $this->repository->findOneByUser($user) ?? throw new InvalidProofException('Aucun wallet SCA actif.');

        $this->proofVerifier->verify($wallet, $jws, $url, $body);
    }
}
