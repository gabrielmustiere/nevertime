<?php

declare(strict_types=1);

namespace App\Enum\Type;

enum ScaWalletStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
}
