<?php

declare(strict_types=1);

namespace App\Backoffice\Model;

/**
 * Ligne du journal d'audit des actions du backoffice.
 */
final readonly class AuditEntry
{
    public function __construct(
        public \DateTimeImmutable $at,
        public string $actor,
        public string $action,
        public string $target,
        public string $icon,
    ) {
    }
}
