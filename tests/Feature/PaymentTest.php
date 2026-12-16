<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\DeliveryStaff;
use App\Models\Payment;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier;

    private Truck $truck;

    private DeliveryStaff $deliveryBoy;

    private TruckArrival $arrival;

    private Bilty $bilty;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->cashier = User::factory()->create([
            'name' => 'Cashier Ahmad',
            'email' => 'cashier@demodelivery.test',
        ]);

        $this->truck = Truck::create([
            'truck_no' => 'LES-1122',
            'driver_name' => 'Imran Khan',
            'driver_phone' => '0301-2233445',
            'transporter_name' => 'National Express',
            'is_active' => true,
        ]);

        $this->deliveryBoy = DeliveryStaff::create([
            'name' => 'Zubair Shah',
            'phone' => '0322-9988776',
            'cnic' => '35201-9988776-3',
            'vehicle_type' => 'Honda 125',
            'vehicle_reg_no' => 'LHR-9081',
            'is_active' => true,
        ]);

        $this->arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Imran Khan',
            'driver_phone' => '0301-2233445',
            'challan_no' => 'CH-8822',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'declared_voucher_amount' => 5000.00,
            'total_freight_amount' => 5000.00,
            'status' => 'finalized',
        ]);

        $this->bilty = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'manual_bilty_no' => '5541',
            'receiver_name' => 'Malik Spare Parts',
            'receiver_phone' => '0333-1234567',
            'receiver_address' => 'Badami Bagh, Lahore',
            'sender_name' => 'Faisalabad Auto Mart',
            'item_name' => 'Brake Shoes (Cartons)',
            'booked_packages' => 10,
            'received_packages' => 10,
            'shortage_packages' => 0,
            'freight_amount' => 4500.00,
            'labour_amount' => 500.00,
            'other_charges' => 0.00,
            'net_amount' => 5000.00,
            'paid_amount' => 0.00,
            'balance_amount' => 5000.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_cashier_can_record_partial_installment_payment(): void
    {
        $this->actingAs($this->cashier);

        $response = $this->postJson(route('payments.store', $this->bilty), [
            'amount' => 2000.00,
            'payment_method' => 'cash',
            'delivery_staff_id' => $this->deliveryBoy->id,
            'transaction_ref' => 'CASH-REC-01',
            'notes' => 'First partial installment',
        ]);

        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'data' => [
                'bilty' => [
                    'paid_amount' => 2000.00,
                    'balance_amount' => 3000.00,
                    'payment_status' => 'partial',
                ],
            ],
        ]);

        $this->bilty->refresh();
        $this->assertEquals(2000.00, (float) $this->bilty->paid_amount);
        $this->assertEquals(3000.00, (float) $this->bilty->balance_amount);
        $this->assertEquals('partial', $this->bilty->payment_status);

        $this->assertDatabaseHas('payments', [
            'bilty_id' => $this->bilty->id,
            'delivery_staff_id' => $this->deliveryBoy->id,
            'received_by_user_id' => $this->cashier->id,
            'amount' => 2000.00,
            'payment_method' => 'cash',
        ]);
    }

    public function test_cashier_can_record_multiple_installments_until_fully_paid(): void
    {
        $this->actingAs($this->cashier);

        // First installment: Rs 2000
        $this->postJson(route('payments.store', $this->bilty), [
            'amount' => 2000.00,
            'payment_method' => 'cash',
        ])->assertOk();

        $this->bilty->refresh();
        $this->assertEquals('partial', $this->bilty->payment_status);

        // Second installment: Rs 1500
        $this->postJson(route('payments.store', $this->bilty), [
            'amount' => 1500.00,
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'IBFT-7762',
        ])->assertOk();

        $this->bilty->refresh();
        $this->assertEquals(3500.00, (float) $this->bilty->paid_amount);
        $this->assertEquals(1500.00, (float) $this->bilty->balance_amount);
        $this->assertEquals('partial', $this->bilty->payment_status);

        // Third and final installment: Rs 1500
        $this->postJson(route('payments.store', $this->bilty), [
            'amount' => 1500.00,
            'payment_method' => 'cash',
        ])->assertOk();

        $this->bilty->refresh();
        $this->assertEquals(5000.00, (float) $this->bilty->paid_amount);
        $this->assertEquals(0.00, (float) $this->bilty->balance_amount);
        $this->assertEquals('paid', $this->bilty->payment_status);
    }

    public function test_installment_amount_cannot_exceed_balance(): void
    {
        $this->actingAs($this->cashier);

        // Balance is 5000, attempt to pay 6000
        $response = $this->postJson(route('payments.store', $this->bilty), [
            'amount' => 6000.00,
            'payment_method' => 'cash',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['amount']);
    }

    public function test_installment_amount_must_be_greater_than_zero(): void
    {
        $this->actingAs($this->cashier);

        $response = $this->postJson(route('payments.store', $this->bilty), [
            'amount' => 0,
            'payment_method' => 'cash',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['amount']);
    }

    public function test_cashier_ledger_displays_daily_collections_and_summary_metrics(): void
    {
        $this->actingAs($this->cashier);

        // Record a cash payment
        Payment::create([
            'bilty_id' => $this->bilty->id,
            'delivery_staff_id' => $this->deliveryBoy->id,
            'received_by_user_id' => $this->cashier->id,
            'amount' => 2500.00,
            'payment_date' => Carbon::now()->toDateString(),
            'payment_method' => 'cash',
            'transaction_ref' => 'CASH-001',
        ]);

        $response = $this->get(route('payments.index'));

        $response->assertOk();
        $response->assertSee('Cash in Hand');
        $response->assertSee('2,500.00');
        $response->assertSee('Zubair Shah');
        $response->assertSee('Malik Spare Parts');
    }

    public function test_payment_history_endpoint_returns_json_history(): void
    {
        $this->actingAs($this->cashier);

        Payment::create([
            'bilty_id' => $this->bilty->id,
            'delivery_staff_id' => $this->deliveryBoy->id,
            'received_by_user_id' => $this->cashier->id,
            'amount' => 1500.00,
            'payment_date' => Carbon::now()->toDateString(),
            'payment_method' => 'cash',
            'transaction_ref' => 'HIST-REC-1',
        ]);

        $response = $this->getJson(route('payments.history', $this->bilty));

        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'data' => [
                'bilty' => [
                    'code' => $this->bilty->code,
                ],
                'payments' => [
                    [
                        'amount' => 1500.00,
                        'payment_method' => 'Cash',
                        'delivery_boy' => 'Zubair Shah',
                        'transaction_ref' => 'HIST-REC-1',
                    ],
                ],
            ],
        ]);
    }
}
