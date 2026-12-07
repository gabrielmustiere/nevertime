<?php

declare(strict_types=1);

namespace App\Tests\Unit\Bank;

use App\Bank\Transaction;
use App\Enum\Type\TransactionCategory;
use App\Enum\Type\TransactionType;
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
