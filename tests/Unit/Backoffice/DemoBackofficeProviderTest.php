<?php

declare(strict_types=1);

namespace App\Tests\Unit\Backoffice;

use App\Backoffice\AccountApplication;
use App\Backoffice\BackofficeCard;
use App\Backoffice\BackofficeCustomer;
use App\Backoffice\DemoBackofficeProvider;
use App\Bank\DemoBankProvider;
use PHPUnit\Framework\TestCase;

final class DemoBackofficeProviderTest extends TestCase
{
    private DemoBackofficeProvider $provider;

    protected function setUp(): void
    {
        $this->provider = new DemoBackofficeProvider(new DemoBankProvider());
    }

    public function testIdentifiersAreUnique(): void
    {
        $customerIds = array_map(static fn (BackofficeCustomer $c): string => $c->id, $this->provider->customers());
        $cardIds = array_map(static fn (BackofficeCard $c): string => $c->id, $this->provider->cards());
        $references = array_map(static fn (AccountApplication $a): string => $a->reference, $this->provider->applications());

        self::assertSame($customerIds, array_unique($customerIds));
        self::assertSame($cardIds, array_unique($cardIds));
        self::assertSame($references, array_unique($references));
    }

    public function testMobileAppCustomerIsInPortfolioWithHerAccounts(): void
    {
        $bank = new DemoBankProvider();
        $camille = $this->provider->customer($bank->customer()->customerNumber);

        self::assertNotNull($camille);
        self::assertSame('Camille Moreau', $camille->fullName());
        self::assertSame($bank->totalBalanceCents(), $camille->totalBalanceCents);
        self::assertEquals($bank->accounts(), $this->provider->accountsOf($camille));
    }

    public function testEveryCardBelongsToAKnownCustomer(): void
    {
        foreach ($this->provider->cards() as $card) {
            $customer = $this->provider->customer($card->customerId);
            self::assertNotNull($customer, $card->id);
            self::assertSame($customer->fullName(), $card->customerName);
        }
    }

    public function testGenericAccountsSumToCustomerBalance(): void
    {
        $customer = $this->provider->customer('NS-1187-0254');
        self::assertNotNull($customer);

        $total = array_sum(array_map(static fn ($a): int => $a->balanceCents, $this->provider->accountsOf($customer)));

        self::assertSame($customer->totalBalanceCents, $total);
    }

    public function testSearchFiltersCaseInsensitivelyOnNameEmailCityAndId(): void
    {
        self::assertCount(1, $this->provider->searchCustomers('moreau'));
        self::assertCount(1, $this->provider->searchCustomers('BORDEAUX'));
        self::assertCount(1, $this->provider->searchCustomers('NS-4402'));
        self::assertCount(0, $this->provider->searchCustomers('introuvable'));
        self::assertCount(\count($this->provider->customers()), $this->provider->searchCustomers('  '));
    }

    public function testUnknownIdentifiersReturnNull(): void
    {
        self::assertNull($this->provider->customer('inconnu'));
        self::assertNull($this->provider->card('inconnu'));
        self::assertNull($this->provider->application('inconnu'));
    }

    public function testKpisReflectPendingApplicationsAndBlockedCards(): void
    {
        $kpis = $this->provider->kpis();

        self::assertCount(4, $kpis);
        self::assertSame('4', $kpis[2]->value);
        self::assertSame('2', $kpis[3]->value);
    }
}
