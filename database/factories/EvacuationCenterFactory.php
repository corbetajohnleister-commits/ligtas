<?php

namespace Database\Factories;

use App\Enums\CenterOperatingStatus;
use App\Models\Barangay;
use App\Models\EvacuationCenter;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<EvacuationCenter>
 */
class EvacuationCenterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'EC-'.Str::upper(Str::random(8)),
            'barangay_id' => Barangay::factory(),
            'name' => fake()->company().' Center',
            'address' => fake()->streetAddress(),
            'capacity' => 100,
            'operating_status' => CenterOperatingStatus::Active,
            'occupancy_people' => 0,
            'occupancy_households' => 0,
            'version' => 1,
        ];
    }
}
