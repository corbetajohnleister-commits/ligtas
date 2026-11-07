<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Household;
use App\Models\HouseholdMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HouseholdMember>
 */
class HouseholdMemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'full_name' => fake()->name(),
            'relation' => 'Head',
            'is_head' => true,
            'support_flags' => [],
        ];
    }
}
