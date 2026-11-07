<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing', 'demo'])) {
            throw new \RuntimeException('Demo seeders may only run in local, testing, or demo environments.');
        }

        $this->call(GeographySeeder::class);
        $this->call(ReferenceHouseholdsSeeder::class);
        $this->call(ReferenceOperationsSeeder::class);
    }
}
