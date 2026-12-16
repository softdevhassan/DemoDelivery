<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Bilty;
use App\Models\Party;
use App\Models\TruckArrival;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bilty>
 */
class BiltyFactory extends Factory
{
    protected $model = Bilty::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $booked = fake()->numberBetween(2, 20);
        $freight = (float) fake()->numberBetween(800, 6000);
        $labour = 100.0;
        $other = 50.0;
        $net = $freight + $labour + $other;

        $items = [
            'Cotton Yarn Bales',
            'Automotive Spare Parts',
            'Lawn Cloth Bundles',
            'Industrial Bearing Sets',
            'Sewing Machine Parts',
            'Textile Chemicals',
            'Stationery Cartons',
            'PVC Pipe Fittings',
            'Electrical Accessories',
            'Leather Footwear Boxes',
        ];

        return [
            'truck_arrival_id' => TruckArrival::factory(),
            'party_id' => null,
            'manual_bilty_no' => (string) fake()->numberBetween(10000, 99999),
            'receiver_name' => fake()->name(),
            'receiver_phone' => '03' . fake()->numberBetween(10, 49) . '-' . fake()->numberBetween(1000000, 9999999),
            'receiver_address' => fake()->address(),
            'sender_name' => 'Lahore Hub',
            'item_name' => fake()->randomElement($items),
            'weight' => (string) fake()->numberBetween(10, 500) . ' kg',
            'booked_packages' => $booked,
            'received_packages' => $booked,
            'shortage_packages' => 0,
            'freight_amount' => $freight,
            'labour_amount' => $labour,
            'other_charges' => $other,
            'net_amount' => $net,
            'paid_amount' => 0.0,
            'balance_amount' => $net,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ];
    }

    /**
     * Consignment is paid at origin station.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_type' => 'paid',
            'paid_amount' => $attributes['net_amount'] ?? 1000.0,
            'balance_amount' => 0.0,
            'payment_status' => 'paid',
        ]);
    }

    /**
     * Consignment is billed to a corporate monthly credit account.
     */
    public function monthlyCredit(Party $party): static
    {
        return $this->state(fn (array $attributes) => [
            'party_id' => $party->id,
            'receiver_name' => $party->name,
            'receiver_phone' => $party->phone,
            'receiver_address' => $party->address,
            'payment_type' => 'monthly_credit',
            'paid_amount' => 0.0,
            'balance_amount' => $attributes['net_amount'] ?? 1000.0,
            'payment_status' => 'unpaid',
        ]);
    }

    /**
     * Consignment has a package shortage.
     */
    public function withShortage(int $missing = 2): static
    {
        return $this->state(function (array $attributes) use ($missing) {
            $booked = $attributes['booked_packages'] ?? 10;
            $received = max(1, $booked - $missing);

            return [
                'booked_packages' => $booked,
                'received_packages' => $received,
                'shortage_packages' => $booked - $received,
            ];
        });
    }
}
