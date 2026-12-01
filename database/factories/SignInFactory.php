<?php

namespace Database\Factories;

use App\Enums\SignInMethod;
use App\Models\SignIn;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SignIn>
 */
class SignInFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->safeEmail(),
            'successful' => true,
            'method' => SignInMethod::Password,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }

    /**
     * Indicate that the attempt was refused.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => ['successful' => false]);
    }
}
