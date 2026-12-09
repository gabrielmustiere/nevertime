<?php

declare(strict_types=1);

namespace App\Sca\Model;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ScaTransferPayload
{
    /**
     * @param array<mixed> $body opération signée, telle qu'affichée dans le récapitulatif natif
     */
    public function __construct(
        #[Assert\NotBlank]
        public string $sca = '',
        #[Assert\NotBlank]
        public array $body = [],
    ) {
    }
}
