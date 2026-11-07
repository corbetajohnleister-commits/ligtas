<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\AdminInvitation;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdminInvitation>
 */
class AdminInvitationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->userName().'@ligtas.gov',
            'role' => Role::MunicipalAdmin,
            'municipality_id' => Municipality::factory(),
            'invited_by' => User::factory(),
        ];
    }
}
