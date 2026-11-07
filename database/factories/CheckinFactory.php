<?php

namespace Database\Factories;

use App\Enums\CheckinState;
use App\Models\Checkin;
use App\Models\EvacuationCenter;
use App\Models\Household;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Checkin>
 */
class CheckinFactory extends Factory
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
            'evacuation_center_id' => EvacuationCenter::factory(),
            'checked_in_at' => now(),
            'checked_in_by' => User::factory(),
            'state' => CheckinState::Active,
        ];
    }
}
