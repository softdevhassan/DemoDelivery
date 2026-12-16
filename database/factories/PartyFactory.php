<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Party;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Party>
 */
class PartyFactory extends Factory
{
    protected $model = Party::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'phone' => '03' . fake()->numberBetween(10, 49) . '-' . fake()->numberBetween(1000000, 9999999),
            'address' => fake()->address(),
            'is_monthly_credit' => false,
            'credit_limit' => null,
            'balance' => 0.0,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the party is on monthly credit.
     */
    public function monthlyCredit(float $creditLimit = 150000.0, float $balance = 0.0): static
    {
        return $this->state(fn (array $attributes) => [
            'is_monthly_credit' => true,
            'credit_limit' => $creditLimit,
            'balance' => $balance,
        ]);
    }
}
