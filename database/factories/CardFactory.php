<?php

namespace Database\Factories;

use App\Models\Card;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Card>
 */
class CardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A fresh card is unclaimed and carries the one-time code printed on it.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'serial' => Card::SERIAL_PREFIX.Str::upper(Str::random(8)),
            'user_id' => null,
            'created_by' => null,
            'issued_to_name' => null,
            'issued_to_email' => null,
            'activation_token' => Str::random(48),
            'type' => 'solo',
            'activation_code' => (string) fake()->numberBetween(100000, 999999),
            'activation_code_expires_at' => null,
            'activated_at' => null,
            'locked_at' => null,
        ];
    }

    /**
     * Indicate that the card has already been claimed.
     */
    public function activated(): static
    {
        return $this->state(fn (array $attributes) => [
            'activation_code' => null,
            'activated_at' => now(),
        ]);
    }

    /**
     * Indicate that a super admin has blocked the card.
     */
    public function blocked(): static
    {
        return $this->state(fn (array $attributes) => ['locked_at' => now()]);
    }
}
