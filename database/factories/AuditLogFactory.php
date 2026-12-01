<?php

namespace Database\Factories;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * Define the model's default state: a change made from the console.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event' => AuditEvent::UserDeactivated,
            'subject_type' => 'user',
            'subject_id' => fake()->numberBetween(1, 1000),
            'subject_label' => fake()->safeEmail(),
        ];
    }
}
