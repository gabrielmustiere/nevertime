<?php

declare(strict_types=1);

namespace App\Sca\Entity;

use App\Sca\Enum\ScaWalletStatus;
use App\Sca\Repository\ScaWalletRepository;
use App\Security\Entity\User;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Wallet SCA factice (POC story 002, ADR-0004) : imite le scaWallet Treezor,
 * un par utilisateur.
 */
#[ORM\Entity(repositoryClass: ScaWalletRepository::class)]
#[ORM\Table(name: 'sca_wallet')]
class ScaWallet
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    /** @phpstan-ignore property.unusedType (assigned by Doctrine) */
    private ?int $id = null;

    #[ORM\Column(length: 16, enumType: ScaWalletStatus::class)]
    private ScaWalletStatus $status = ScaWalletStatus::Pending;

    #[ORM\Column(name: 'public_key', type: Types::TEXT, nullable: true)]
    private ?string $publicKey = null;

    public function __construct(
        #[ORM\OneToOne]
        #[ORM\JoinColumn(name: 'user_id', nullable: false, unique: true, onDelete: 'CASCADE')]
        private User $user,
        #[ORM\Column(name: 'activation_code', length: 64, unique: true, nullable: true)]
        private ?string $activationCode,
        #[ORM\Column(name: 'activation_code_expires_at', nullable: true)]
        private ?\DateTimeImmutable $activationCodeExpiresAt,
        #[ORM\Column(name: 'created_at')]
        private \DateTimeImmutable $createdAt,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getStatus(): ScaWalletStatus
    {
        return $this->status;
    }

    public function getActivationCode(): ?string
    {
        return $this->activationCode;
    }

    public function getActivationCodeExpiresAt(): ?\DateTimeImmutable
    {
        return $this->activationCodeExpiresAt;
    }

    public function getPublicKey(): ?string
    {
        return $this->publicKey;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** Consomme le code d'activation : il ne peut plus resservir. */
    public function activate(string $publicKey): void
    {
        $this->status = ScaWalletStatus::Active;
        $this->publicKey = $publicKey;
        $this->activationCode = null;
        $this->activationCodeExpiresAt = null;
    }
}
