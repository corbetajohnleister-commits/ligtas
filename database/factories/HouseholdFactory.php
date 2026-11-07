<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\Household;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Household>
 */
class HouseholdFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => sprintf('HH-2026-%04d', fake()->unique()->numberBetween(1, 9999)),
            'barangay_id' => Barangay::factory(),
            'address' => fake()->streetAddress(),
        ];
    }
}
