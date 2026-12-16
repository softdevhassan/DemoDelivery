<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Bilty;
use App\Models\DeliveryAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<DeliveryAssignment>
 */
class DeliveryAssignmentFactory extends Factory
{
    protected $model = DeliveryAssignment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bilty_id' => Bilty::factory(),
            'dispatched_at' => Carbon::now(),
            'completed_at' => null,
            'status' => 'dispatched',
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Mark assignment as delivered.
     */
    public function delivered(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'delivered',
            'completed_at' => Carbon::now(),
        ]);
    }
}
