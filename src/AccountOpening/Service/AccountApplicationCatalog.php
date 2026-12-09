<?php

declare(strict_types=1);

namespace App\AccountOpening\Service;

use App\AccountOpening\Enum\ApplicationStatus;
use App\AccountOpening\Model\AccountApplication;

/**
 * Dossiers d'ouverture de démo, 100 % factices et en mémoire : aucune persistance.
 */
final class AccountApplicationCatalog
{
    /**
     * @return list<AccountApplication>
     */
    public function applications(): array
    {
        return [
            new AccountApplication('OUV-2026-0418', 'Manon Lambert', 'Compte Confort', new \DateTimeImmutable('2026-12-09 09:12'), ApplicationStatus::Pending, 18, true),
            new AccountApplication('OUV-2026-0417', 'Hugo Bernard', 'Compte Essentiel', new \DateTimeImmutable('2026-12-08 17:45'), ApplicationStatus::Pending, 42, true),
            new AccountApplication('OUV-2026-0416', 'Clara Petit', 'Compte Premium', new \DateTimeImmutable('2026-12-08 11:03'), ApplicationStatus::Pending, 71, false),
            new AccountApplication('OUV-2026-0415', 'Nathan Robert', 'Compte Essentiel', new \DateTimeImmutable('2026-12-07 15:27'), ApplicationStatus::Pending, 9, true),
            new AccountApplication('OUV-2026-0414', 'Léa Dubois', 'Compte Confort', new \DateTimeImmutable('2026-12-06 10:58'), ApplicationStatus::Approved, 12, true),
            new AccountApplication('OUV-2026-0413', 'Maxime Girard', 'Compte Premium', new \DateTimeImmutable('2026-12-05 16:31'), ApplicationStatus::Rejected, 88, false),
        ];
    }

    public function application(string $reference): ?AccountApplication
    {
        foreach ($this->applications() as $application) {
            if ($application->reference === $reference) {
                return $application;
            }
        }

        return null;
    }

    /**
     * Référence du prochain dossier : la plus haute existante + 1 (OUV-2026-0419).
     */
    public function nextReference(): string
    {
        $last = max([0, ...array_map(
            static fn (AccountApplication $a): int => (int) substr($a->reference, -4),
            $this->applications(),
        )]);

        return \sprintf('OUV-2026-%04d', $last + 1);
    }
}
