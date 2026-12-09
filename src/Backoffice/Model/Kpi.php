<?php

declare(strict_types=1);

namespace App\Backoffice\Model;

/**
 * Indicateur du tableau de bord : valeur déjà formatée et variation sur 30 jours.
 */
final readonly class Kpi
{
    public function __construct(
        public string $label,
        public string $value,
        public string $delta,
        public bool $positive,
        public string $icon,
    ) {
    }
}
