<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Barangay;
use App\Models\Municipality;
use Illuminate\Database\Seeder;

class GeographySeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing', 'demo'])) {
            throw new \RuntimeException('Geography seeds are restricted to demo environments.');
        }

        $municipality = Municipality::updateOrCreate(
            ['code' => 'MALISBONG'],
            ['name' => 'Malisbong', 'timezone' => 'Asia/Manila'],
        );

        foreach (['P' => 'Poblacion', 'SI' => 'San Isidro', 'SA' => 'Salvacion', 'R' => 'Rizal'] as $code => $name) {
            Barangay::updateOrCreate(
                ['municipality_id' => $municipality->id, 'code' => $code],
                ['name' => $name],
            );
        }
    }
}
