<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ResidentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ResidentProfile>
 */
class ResidentProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'address' => fake()->streetAddress(),
            'notification_sms' => true,
            'notification_email' => true,
        ];
    }
}
