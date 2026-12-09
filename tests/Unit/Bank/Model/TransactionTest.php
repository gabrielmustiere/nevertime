<?php

declare(strict_types=1);

namespace App\Tests\Unit\Bank\Model;

use App\Bank\Enum\TransactionCategory;
use App\Bank\Enum\TransactionType;
use App\Bank\Model\Transaction;
use PHPUnit\Framework\TestCase;

final class TransactionTest extends TestCase
{
    public function testNegativeAmountIsDebit(): void
    {
        $transaction = new Transaction('Carrefour', -1299, new \DateTimeImmutable(), TransactionCategory::Groceries);

        self::assertSame(TransactionType::Debit, $transaction->type());
        self::assertFalse($transaction->isCredit());
    }

    public function testPositiveAmountIsCredit(): void
    {
        $transaction = new Transaction('Salaire', 328000, new \DateTimeImmutable(), TransactionCategory::Income);

        self::assertSame(TransactionType::Credit, $transaction->type());
        self::assertTrue($transaction->isCredit());
    }

    public function testZeroAmountIsCredit(): void
    {
        $transaction = new Transaction('Régularisation', 0, new \DateTimeImmutable(), TransactionCategory::Transfer);

        self::assertSame(TransactionType::Credit, $transaction->type());
        self::assertTrue($transaction->isCredit());
    }
}
