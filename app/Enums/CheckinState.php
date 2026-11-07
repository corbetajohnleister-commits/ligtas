<?php

declare(strict_types=1);

namespace App\Enums;

enum CheckinState: string
{
    case Active = 'active';
    case CheckedOut = 'checked_out';
    case Transferred = 'transferred';
}
