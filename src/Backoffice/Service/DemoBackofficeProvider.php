<?php

declare(strict_types=1);

namespace App\Backoffice\Service;

use App\AccountOpening\Enum\ApplicationStatus;
use App\AccountOpening\Model\AccountApplication;
use App\AccountOpening\Service\AccountApplicationCatalog;
use App\Backoffice\Model\AuditEntry;
use App\Backoffice\Model\BackofficeCustomer;
use App\Backoffice\Model\Kpi;
use App\Bank\Model\Account;
use App\Bank\Service\DemoBankProvider;
use App\Card\Enum\CardStatus;
use App\Card\Model\Card;
use App\Card\Service\CardCatalog;

/**
 * Données 100 % factices du backoffice (story 004), sur le modèle de DemoBankProvider :
 * aucune persistance : les actions du backoffice appliquent les règles partagées sans rien conserver.
 *
 * La cliente de l'app mobile (Camille Moreau) fait partie du portefeuille : sa fiche
 * reprend ses comptes et opérations de DemoBankProvider.
 *
 * Les cartes et les dossiers d'ouverture sont du métier partagé avec le front et l'API :
 * ils vivent dans CardCatalog et AccountApplicationCatalog (story 006).
 */
final readonly class DemoBackofficeProvider
{
    public function __construct(
        private DemoBankProvider $bank,
        private CardCatalog $cards,
        private AccountApplicationCatalog $applications,
    ) {
    }

    /**
     * @return list<BackofficeCustomer>
     */
    public function customers(): array
    {
        $camille = $this->bank->customer();

        return [
            new BackofficeCustomer($camille->customerNumber, $camille->firstName, $camille->lastName, $camille->email, 'Lyon', 'Premium', $this->bank->totalBalanceCents(), $camille->memberSince),
            new BackofficeCustomer('NS-1187-0254', 'Julien', 'Lefèvre', 'julien.lefevre@mail.fr', 'Paris', 'Particulier', 1284530, new \DateTimeImmutable('2021-03-02')),
            new BackofficeCustomer('NS-3320-4471', 'Sophie', 'Garnier', 'sophie.garnier@mail.fr', 'Nantes', 'Particulier', 452090, new \DateTimeImmutable('2023-11-18')),
            new BackofficeCustomer('NS-0915-6630', 'Atelier', 'Durand SARL', 'compta@atelier-durand.fr', 'Bordeaux', 'Professionnel', 8790450, new \DateTimeImmutable('2016-06-27')),
            new BackofficeCustomer('NS-4402-1958', 'Karim', 'Benali', 'karim.benali@mail.fr', 'Marseille', 'Particulier', 87320, new \DateTimeImmutable('2025-01-09'), flagged: true),
            new BackofficeCustomer('NS-2268-3317', 'Élodie', 'Roussel', 'elodie.roussel@mail.fr', 'Lille', 'Premium', 6421875, new \DateTimeImmutable('2014-09-30')),
            new BackofficeCustomer('NS-5531-0782', 'Thomas', 'Mercier', 'thomas.mercier@mail.fr', 'Toulouse', 'Particulier', 315640, new \DateTimeImmutable('2022-05-14')),
            new BackofficeCustomer('NS-6610-2245', 'Inès', 'Fontaine', 'ines.fontaine@mail.fr', 'Rennes', 'Particulier', 1960210, new \DateTimeImmutable('2020-12-01')),
            new BackofficeCustomer('NS-7084-9903', 'Lucas', 'Perrin', 'lucas.perrin@mail.fr', 'Strasbourg', 'Particulier', 23415, new \DateTimeImmutable('2026-02-21'), flagged: true),
            new BackofficeCustomer('NS-8142-5526', 'Boulangerie', 'Chevalier', 'contact@boulangerie-chevalier.fr', 'Nice', 'Professionnel', 2754300, new \DateTimeImmutable('2019-04-11')),
        ];
    }

    /**
     * Filtre texte (nom, e-mail, ville, numéro client), insensible à la casse.
     *
     * @return list<BackofficeCustomer>
     */
    public function searchCustomers(string $query): array
    {
        $query = mb_strtolower(trim($query));
        if ('' === $query) {
            return $this->customers();
        }

        return array_values(array_filter(
            $this->customers(),
            static fn (BackofficeCustomer $c): bool => str_contains(
                mb_strtolower(implode(' ', [$c->fullName(), $c->email, $c->city, $c->id])),
                $query,
            ),
        ));
    }

    public function customer(string $id): ?BackofficeCustomer
    {
        foreach ($this->customers() as $customer) {
            if ($customer->id === $id) {
                return $customer;
            }
        }

        return null;
    }

    /**
     * Comptes du client : ceux de l'app pour Camille Moreau, deux comptes génériques sinon.
     *
     * @return list<Account>
     */
    public function accountsOf(BackofficeCustomer $customer): array
    {
        if ($customer->id === $this->bank->customer()->customerNumber) {
            return $this->bank->accounts();
        }

        $current = intdiv($customer->totalBalanceCents * 35, 100);
        $suffix = substr(str_replace('-', '', $customer->id), -4);

        return [
            new Account('courant', 'Compte courant', 'Compte individuel', 'FR76 3000 4008 2800 0123 4567 ' . $suffix, $current, 'tabler:wallet'),
            new Account('livret', 'Livret A', 'Épargne réglementée', 'FR76 3000 4008 2800 0765 4321 ' . $suffix, $customer->totalBalanceCents - $current, 'tabler:pig-money'),
        ];
    }

    /**
     * @return list<AuditEntry>
     */
    public function auditLog(): array
    {
        return [
            new AuditEntry(new \DateTimeImmutable('2026-12-09 09:41'), 'Alex Martin', 'Connexion au backoffice', '—', 'tabler:login'),
            new AuditEntry(new \DateTimeImmutable('2026-12-08 18:02'), 'Sarah Nguyen', 'Carte bloquée (suspicion de fraude)', 'Lucas Perrin · •••• 6031', 'tabler:credit-card-off'),
            new AuditEntry(new \DateTimeImmutable('2026-12-08 16:20'), 'Alex Martin', 'Dossier d\'ouverture validé', 'OUV-2026-0414 · Léa Dubois', 'tabler:circle-check'),
            new AuditEntry(new \DateTimeImmutable('2026-12-08 14:47'), 'Sarah Nguyen', 'Plafond de paiement relevé', 'Élodie Roussel · •••• 2286', 'tabler:adjustments'),
            new AuditEntry(new \DateTimeImmutable('2026-12-07 11:15'), 'Alex Martin', 'Dossier d\'ouverture refusé', 'OUV-2026-0413 · Maxime Girard', 'tabler:circle-x'),
            new AuditEntry(new \DateTimeImmutable('2026-12-06 09:33'), 'Paul Lemoine', 'Client placé sous surveillance', 'Karim Benali', 'tabler:eye'),
            new AuditEntry(new \DateTimeImmutable('2026-12-05 17:08'), 'Paul Lemoine', 'Carte bloquée (perte déclarée)', 'Karim Benali · •••• 9104', 'tabler:credit-card-off'),
            new AuditEntry(new \DateTimeImmutable('2026-12-05 10:22'), 'Sarah Nguyen', 'Coordonnées client modifiées', 'Inès Fontaine', 'tabler:user-edit'),
        ];
    }

    /**
     * @return list<Kpi>
     */
    public function kpis(): array
    {
        $pending = \count(array_filter(
            $this->applications->applications(),
            static fn (AccountApplication $a): bool => ApplicationStatus::Pending === $a->status,
        ));
        $blocked = \count(array_filter(
            $this->cards->cards(),
            static fn (Card $c): bool => CardStatus::Blocked === $c->status,
        ));

        return [
            new Kpi('Encours total', '1,28 Md€', '+3,4 %', true, 'tabler:building-bank'),
            new Kpi('Clients actifs', '48 312', '+612', true, 'tabler:users'),
            new Kpi('Dossiers à traiter', (string) $pending, '+2 depuis hier', false, 'tabler:file-certificate'),
            new Kpi('Cartes bloquées', (string) $blocked, '−1 sur 7 jours', true, 'tabler:credit-card-off'),
        ];
    }
}
