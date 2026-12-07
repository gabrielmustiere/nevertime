<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ScaWallet;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ScaWallet>
 */
class ScaWalletRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ScaWallet::class);
    }

    public function findOneByUser(User $user): ?ScaWallet
    {
        return $this->findOneBy(['user' => $user]);
    }

    public function findOneByActivationCode(string $activationCode): ?ScaWallet
    {
        return $this->findOneBy(['activationCode' => $activationCode]);
    }

    public function save(ScaWallet $wallet): void
    {
        $this->getEntityManager()->persist($wallet);
        $this->getEntityManager()->flush();
    }

    public function remove(ScaWallet $wallet): void
    {
        $this->getEntityManager()->remove($wallet);
        $this->getEntityManager()->flush();
    }
}
