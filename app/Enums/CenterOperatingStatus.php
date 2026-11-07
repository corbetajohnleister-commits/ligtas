<?php

declare(strict_types=1);

namespace App\Enums;

enum CenterOperatingStatus: string
{
    case Active = 'active';
    case Closed = 'closed';
    case Standby = 'standby';
}
