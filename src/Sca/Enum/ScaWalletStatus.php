<?php

declare(strict_types=1);

namespace App\Sca\Enum;

enum ScaWalletStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
}
