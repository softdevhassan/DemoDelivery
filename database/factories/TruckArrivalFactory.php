<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Truck;
use App\Models\TruckArrival;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<TruckArrival>
 */
class TruckArrivalFactory extends Factory
{
    protected $model = TruckArrival::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $declaredCount = fake()->numberBetween(10, 25);
        $declaredAmount = fake()->numberBetween(25000, 90000);

        return [
            'truck_id' => Truck::factory(),
            'arrival_date' => Carbon::today(),
            'origin_station' => 'Lahore',
            'driver_name' => fake()->name(),
            'driver_phone' => '03' . fake()->numberBetween(10, 49) . '-' . fake()->numberBetween(1000000, 9999999),
            'challan_no' => 'LHR-' . fake()->numberBetween(1000, 9999),
            'declared_bilty_count' => $declaredCount,
            'actual_bilty_count' => 0,
            'declared_voucher_amount' => $declaredAmount,
            'total_freight_amount' => 0.0,
            'status' => 'draft',
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Indicate that the arrival manifest is finalized.
     */
    public function finalized(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'finalized',
        ]);
    }
}
