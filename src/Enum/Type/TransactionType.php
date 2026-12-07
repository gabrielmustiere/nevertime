<?php

declare(strict_types=1);

namespace App\Enum\Type;

enum TransactionType: string
{
    case Credit = 'credit';
    case Debit = 'debit';

    public function label(): string
    {
        return match ($this) {
            self::Credit => 'Crédit',
            self::Debit => 'Débit',
        };
    }
}
