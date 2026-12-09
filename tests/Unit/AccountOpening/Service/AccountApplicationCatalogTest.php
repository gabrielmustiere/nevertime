<?php

declare(strict_types=1);

namespace App\Tests\Unit\AccountOpening\Service;

use App\AccountOpening\Model\AccountApplication;
use App\AccountOpening\Service\AccountApplicationCatalog;
use PHPUnit\Framework\TestCase;

final class AccountApplicationCatalogTest extends TestCase
{
    public function testReferencesAreUnique(): void
    {
        $references = array_map(static fn (AccountApplication $a): string => $a->reference, (new AccountApplicationCatalog())->applications());

        self::assertSame($references, array_unique($references));
    }

    public function testNextReferenceFollowsTheHighestOne(): void
    {
        self::assertSame('OUV-2026-0419', (new AccountApplicationCatalog())->nextReference());
    }

    public function testUnknownReferenceIsNull(): void
    {
        self::assertNull((new AccountApplicationCatalog())->application('inconnu'));
    }
}
