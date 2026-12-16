<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Bilty;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bilty_id' => null,
            'party_id' => null,
            'delivery_staff_id' => null,
            'received_by_user_id' => null,
            'amount' => (float) fake()->numberBetween(500, 5000),
            'payment_date' => Carbon::today(),
            'payment_method' => 'cash',
            'transaction_ref' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Link payment to a bilty.
     */
    public function forBilty(Bilty $bilty, ?float $amount = null): static
    {
        return $this->state(fn (array $attributes) => [
            'bilty_id' => $bilty->id,
            'party_id' => $bilty->party_id,
            'amount' => $amount ?? (float) $bilty->balance_amount,
        ]);
    }
}
