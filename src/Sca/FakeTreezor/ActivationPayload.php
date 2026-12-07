<?php

declare(strict_types=1);

namespace App\Sca\FakeTreezor;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ActivationPayload
{
    public function __construct(
        #[Assert\NotBlank]
        public string $activationCode = '',
        #[Assert\NotBlank]
        public string $publicKey = '',
    ) {
    }
}
