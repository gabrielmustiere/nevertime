<?php

declare(strict_types=1);

namespace App\Card\Enum;

enum CardStatus: string
{
    case Active = 'active';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Blocked => 'Bloquée',
        };
    }

    /** Variante du composant `Badge`. */
    public function badge(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Blocked => 'danger',
        };
    }
}
