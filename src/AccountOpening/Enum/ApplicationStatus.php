<?php

declare(strict_types=1);

namespace App\AccountOpening\Enum;

enum ApplicationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'À traiter',
            self::Approved => 'Validé',
            self::Rejected => 'Refusé',
        };
    }

    /** Variante du composant `Badge`. */
    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }
}
