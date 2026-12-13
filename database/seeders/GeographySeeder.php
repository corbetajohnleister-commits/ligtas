<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Barangay;
use App\Models\Municipality;
use Illuminate\Database\Seeder;

class GeographySeeder extends Seeder
{
    /** Demo-only barangays, created on demand by the demo seeders. The codes are internal keys. */
    public const DEMO_BARANGAYS = [
        'P' => 'Quezon (Pob.)',
        'SI' => 'San Isidro',
        'SA' => 'San Francisco',
        'R' => 'Magsaysay (Pob.)',
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing', 'demo'])) {
            throw new \RuntimeException('Geography seeds are restricted to demo environments.');
        }

        Municipality::updateOrCreate(
            ['code' => 'Mainit'],
            ['name' => 'Mainit', 'timezone' => 'Asia/Manila'],
        );
    }

    public static function demoBarangay(Municipality $municipality, string $code): Barangay
    {
        return Barangay::updateOrCreate(
            ['municipality_id' => $municipality->id, 'code' => $code],
            ['name' => self::DEMO_BARANGAYS[$code]],
        );
    }
}