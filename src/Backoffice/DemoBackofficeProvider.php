<?php

declare(strict_types=1);

namespace App\Backoffice;

use App\Bank\Account;
use App\Bank\DemoBankProvider;
use App\Enum\Type\ApplicationStatus;
use App\Enum\Type\CardStatus;

/**
 * Données 100 % factices du backoffice (story 004), sur le modèle de DemoBankProvider :
 * aucune persistance, les actions du backoffice sont cosmétiques.
 *
 * La cliente de l'app mobile (Camille Moreau) fait partie du portefeuille : sa fiche
 * reprend ses comptes et opérations de DemoBankProvider.
 */
final readonly class DemoBackofficeProvider
{
    public function __construct(
        private DemoBankProvider $bank,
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
     * @return list<BackofficeCard>
     */
    public function cards(): array
    {
        return [
            new BackofficeCard('c-1001', 'NS-2049-7731', 'Camille Moreau', 'Visa Premier', '4821', '09/28', CardStatus::Active, 184250),
            new BackofficeCard('c-1002', 'NS-2049-7731', 'Camille Moreau', 'Visa Classic (virtuelle)', '7310', '03/27', CardStatus::Active, 12990),
            new BackofficeCard('c-1003', 'NS-1187-0254', 'Julien Lefèvre', 'Visa Classic', '0458', '11/27', CardStatus::Active, 96430),
            new BackofficeCard('c-1004', 'NS-3320-4471', 'Sophie Garnier', 'Visa Classic', '6627', '05/29', CardStatus::Active, 41275),
            new BackofficeCard('c-1005', 'NS-0915-6630', 'Atelier Durand SARL', 'Visa Business', '3392', '01/28', CardStatus::Active, 1268400),
            new BackofficeCard('c-1006', 'NS-4402-1958', 'Karim Benali', 'Visa Classic', '9104', '07/27', CardStatus::Blocked, 0),
            new BackofficeCard('c-1007', 'NS-2268-3317', 'Élodie Roussel', 'Visa Infinite', '2286', '10/29', CardStatus::Active, 532180),
            new BackofficeCard('c-1008', 'NS-5531-0782', 'Thomas Mercier', 'Visa Classic', '5570', '02/28', CardStatus::Active, 68920),
            new BackofficeCard('c-1009', 'NS-6610-2245', 'Inès Fontaine', 'Visa Premier', '1843', '12/28', CardStatus::Active, 157360),
            new BackofficeCard('c-1010', 'NS-7084-9903', 'Lucas Perrin', 'Visa Classic', '6031', '04/29', CardStatus::Blocked, 0),
            new BackofficeCard('c-1011', 'NS-8142-5526', 'Boulangerie Chevalier', 'Visa Business', '7719', '08/28', CardStatus::Active, 845210),
        ];
    }

    public function card(string $id): ?BackofficeCard
    {
        foreach ($this->cards() as $card) {
            if ($card->id === $id) {
                return $card;
            }
        }

        return null;
    }

    /**
     * @return list<BackofficeCard>
     */
    public function cardsOf(BackofficeCustomer $customer): array
    {
        return array_values(array_filter(
            $this->cards(),
            static fn (BackofficeCard $card): bool => $card->customerId === $customer->id,
        ));
    }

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
            $this->applications(),
            static fn (AccountApplication $a): bool => ApplicationStatus::Pending === $a->status,
        ));
        $blocked = \count(array_filter(
            $this->cards(),
            static fn (BackofficeCard $c): bool => CardStatus::Blocked === $c->status,
        ));

        return [
            new Kpi('Encours total', '1,28 Md€', '+3,4 %', true, 'tabler:building-bank'),
            new Kpi('Clients actifs', '48 312', '+612', true, 'tabler:users'),
            new Kpi('Dossiers à traiter', (string) $pending, '+2 depuis hier', false, 'tabler:file-certificate'),
            new Kpi('Cartes bloquées', (string) $blocked, '−1 sur 7 jours', true, 'tabler:credit-card-off'),
        ];
    }
}
