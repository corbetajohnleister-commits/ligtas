<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Role;
use App\Models\AuditEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AuditEvent>
 */
class AuditEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'actor_role' => Role::Resident->value,
            'action' => 'auth.login',
            'ip' => '127.0.0.1',
            'request_id' => (string) Str::ulid(),
        ];
    }
}
