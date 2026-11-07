<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Invited = 'invited';

    public function label(): string
    {
        return match ($this) {
            self::Active => __('ui.active'),
            self::Suspended => __('ui.suspended'),
            self::Invited => __('ui.invited'),
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Suspended => 'danger',
            self::Invited => 'warning',
        };
    }
}
