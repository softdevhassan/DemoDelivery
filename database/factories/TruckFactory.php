<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Truck;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Truck>
 */
class TruckFactory extends Factory
{
    protected $model = Truck::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $prefixes = ['LES', 'TKA', 'LX', 'GA', 'LEA', 'FD'];
        $truckNo = fake()->randomElement($prefixes) . '-' . fake()->numberBetween(1000, 9999);

        return [
            'truck_no' => $truckNo,
            'driver_name' => fake()->name(),
            'driver_phone' => '03' . fake()->numberBetween(10, 49) . '-' . fake()->numberBetween(1000000, 9999999),
            'transporter_name' => fake()->company() . ' Goods Forwarding',
            'notes' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
