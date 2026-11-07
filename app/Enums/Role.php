<?php

declare(strict_types=1);

namespace App\Enums;

enum Role: string
{
    case Resident = 'resident';
    case BarangayAdmin = 'barangay_admin';
    case MunicipalAdmin = 'municipal_admin';

    public function label(): string
    {
        return match ($this) {
            self::Resident => __('ui.resident'),
            self::BarangayAdmin => __('ui.barangay_admin'),
            self::MunicipalAdmin => __('ui.municipal_admin'),
        };
    }

    public function portal(): string
    {
        return match ($this) {
            self::Resident => 'resident',
            self::BarangayAdmin => 'barangay',
            self::MunicipalAdmin => 'municipal',
        };
    }

    public function homePath(): string
    {
        return match ($this) {
            self::Resident => '/resident/home',
            self::BarangayAdmin => '/barangay/dashboard',
            self::MunicipalAdmin => '/municipal/dashboard',
        };
    }
}
