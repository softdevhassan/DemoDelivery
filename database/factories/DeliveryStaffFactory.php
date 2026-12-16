<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DeliveryStaff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryStaff>
 */
class DeliveryStaffFactory extends Factory
{
    protected $model = DeliveryStaff::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '03' . fake()->numberBetween(10, 49) . '-' . fake()->numberBetween(1000000, 9999999),
            'cnic' => '3520' . fake()->numberBetween(1, 9) . '-' . fake()->numberBetween(1000000, 9999999) . '-' . fake()->numberBetween(1, 9),
            'vehicle_type' => fake()->randomElement(['Motorcycle', 'Loader Rickshaw', 'Suzuki Ravi Pickup']),
            'vehicle_reg_no' => 'LE' . fake()->randomElement(['A', 'M', 'O', 'S']) . '-' . fake()->numberBetween(1000, 9999),
            'is_active' => true,
        ];
    }
}
