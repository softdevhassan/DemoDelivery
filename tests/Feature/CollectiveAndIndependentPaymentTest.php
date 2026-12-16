<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CollectiveAndIndependentPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier;
    private Truck $truck;
    private DeliveryStaff $deliveryBoy;
    private TruckArrival $arrival1;
    private TruckArrival $arrival2;
    private Party $party;
    private Bilty $bilty1;
    private Bilty $bilty2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->cashier = User::factory()->create([
            'name' => 'Cashier Usman',
            'email' => 'usman@demodelivery.test',
            'role' => 'admin',
        ]);

        $this->truck = Truck::create([
            'truck_no' => 'LES-9999',
            'driver_name' => 'Rashid Ali',
            'driver_phone' => '0300-1112233',
            'is_active' => true,
        ]);

        $this->deliveryBoy = DeliveryStaff::create([
            'name' => 'Hamza Rider',
            'phone' => '0321-4445566',
            'cnic' => '35201-1111111-1',
            'is_active' => true,
        ]);

        $this->party = Party::create([
            'name' => 'Standard Auto Traders',
            'phone' => '0333-8888999',
            'city' => 'Sargodha',
            'is_monthly_credit' => true,
            'is_active' => true,
            'balance' => 0.00,
        ]);

        $this->arrival1 = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'challan_no' => 'CH-1001',
            'status' => 'finalized',
        ]);

        $this->arrival2 = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'challan_no' => 'CH-1002',
            'status' => 'finalized',
        ]);

        $this->bilty1 = Bilty::create([
            'truck_arrival_id' => $this->arrival1->id,
            'party_id' => $this->party->id,
            'manual_bilty_no' => '9001',
            'receiver_name' => 'Standard Auto Traders',
            'receiver_phone' => '0333-8888999',
            'item_name' => 'Gear Oil Drums',
            'booked_packages' => 5,
            'received_packages' => 5,
            'freight_amount' => 6000.00,
            'net_amount' => 6000.00,
            'paid_amount' => 0.00,
            'balance_amount' => 6000.00,
            'payment_status' => 'unpaid',
            'payment_type' => 'to_pay',
            'delivery_status' => 'delivered',
        ]);

        $this->bilty2 = Bilty::create([
            'truck_arrival_id' => $this->arrival2->id,
            'party_id' => $this->party->id,
            'manual_bilty_no' => '9002',
            'receiver_name' => 'Standard Auto Traders',
            'receiver_phone' => '0333-8888999',
            'item_name' => 'Brake Fluid Bottles',
            'booked_packages' => 10,
            'received_packages' => 10,
            'freight_amount' => 4000.00,
            'net_amount' => 4000.00,
            'paid_amount' => 0.00,
            'balance_amount' => 4000.00,
            'payment_status' => 'unpaid',
            'payment_type' => 'to_pay',
            'delivery_status' => 'delivered',
        ]);
    }

    public function test_can_view_independent_payment_creation_page(): void
    {
        $this->actingAs($this->cashier);

        $response = $this->get(route('payments.create', ['party_id' => $this->party->id]));

        $response->assertOk();
        $response->assertSee('Receive Payment');
        $response->assertSee('Standard Auto Traders');
        $response->assertSee('9001');
        $response->assertSee('9002');
    }

    public function test_can_record_partial_collective_payment_and_fifo_allocates_correctly(): void
    {
        $this->actingAs($this->cashier);

        // Total balance is 6000 + 4000 = 10,000. Customer pays partial 7,000.
        // FIFO should allocate 6,000 to bilty1 (clearing it), and 1,000 to bilty2 (leaving 3,000 balance).
        $response = $this->post(route('payments.store-independent'), [
            'bilty_ids' => [$this->bilty1->id, $this->bilty2->id],
            'amount' => 7000.00,
            'payment_method' => 'cash',
            'delivery_staff_id' => $this->deliveryBoy->id,
            'notes' => 'Partial collective installment for 2 bilties',
        ]);

        $payment = Payment::where('amount', 7000.00)->firstOrFail();
        $response->assertRedirect(route('payments.show', $payment->code));

        // Refresh bilties
        $this->bilty1->refresh();
        $this->bilty2->refresh();

        // Bilty 1 should be fully paid
        $this->assertEquals(6000.00, (float) $this->bilty1->paid_amount);
        $this->assertEquals(0.00, (float) $this->bilty1->balance_amount);
        $this->assertEquals('paid', $this->bilty1->payment_status);

        // Bilty 2 should be partially paid
        $this->assertEquals(1000.00, (float) $this->bilty2->paid_amount);
        $this->assertEquals(3000.00, (float) $this->bilty2->balance_amount);
        $this->assertEquals('partial', $this->bilty2->payment_status);

        // Check pivot table allocations
        $this->assertDatabaseHas('bilty_payment', [
            'payment_id' => $payment->id,
            'bilty_id' => $this->bilty1->id,
            'allocated_amount' => 6000.00,
        ]);

        $this->assertDatabaseHas('bilty_payment', [
            'payment_id' => $payment->id,
            'bilty_id' => $this->bilty2->id,
            'allocated_amount' => 1000.00,
        ]);

        // Verify Payment Show page
        $showResponse = $this->get(route('payments.show', $payment->code));
        $showResponse->assertOk();
        $showResponse->assertSee($payment->code);
        $showResponse->assertSee('9001');
        $showResponse->assertSee('9002');
        $showResponse->assertSee('7,000.00');

        // Verify Payment Receipt Print page
        $printResponse = $this->get(route('payments.print', $payment->code));
        $printResponse->assertOk();
        $printResponse->assertSee($payment->code);
        $printResponse->assertSee('9001');
        $printResponse->assertSee('9002');

        // Verify Payments Index table displays bulk info
        $indexResponse = $this->get(route('payments.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee($payment->code);
        $indexResponse->assertSee('Bulk (2 Bilties)');
    }

    public function test_can_record_second_partial_installment_to_settle_remaining_balance(): void
    {
        $this->actingAs($this->cashier);

        // Step 1: First payment of 7,000
        $this->post(route('payments.store-independent'), [
            'bilty_ids' => [$this->bilty1->id, $this->bilty2->id],
            'amount' => 7000.00,
            'payment_method' => 'cash',
        ]);

        $this->bilty2->refresh();
        $this->assertEquals(3000.00, (float) $this->bilty2->balance_amount);

        // Step 2: Customer pays remaining 3,000 for bilty2
        $this->post(route('payments.store-independent'), [
            'bilty_ids' => [$this->bilty2->id],
            'amount' => 3000.00,
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'BANK-TR-1234',
        ]);

        $this->bilty2->refresh();
        $this->assertEquals(4000.00, (float) $this->bilty2->paid_amount);
        $this->assertEquals(0.00, (float) $this->bilty2->balance_amount);
        $this->assertEquals('paid', $this->bilty2->payment_status);
    }

    public function test_rejects_negative_or_zero_payment_amount(): void
    {
        $this->actingAs($this->cashier);

        // Negative amount
        $response = $this->post(route('payments.store-independent'), [
            'bilty_ids' => [$this->bilty1->id],
            'amount' => -500.00,
            'payment_method' => 'cash',
        ]);
        $response->assertSessionHasErrors('amount');

        // Zero amount
        $responseZero = $this->post(route('payments.store-independent'), [
            'bilty_ids' => [$this->bilty1->id],
            'amount' => 0.00,
            'payment_method' => 'cash',
        ]);
        $responseZero->assertSessionHasErrors('amount');
    }

    public function test_rejects_payment_amount_exceeding_total_balance(): void
    {
        $this->actingAs($this->cashier);

        // Bilty 1 balance is 6,000. Trying to pay 10,000 must fail.
        $response = $this->post(route('payments.store-independent'), [
            'bilty_ids' => [$this->bilty1->id],
            'amount' => 10000.00,
            'payment_method' => 'cash',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('cannot exceed the total outstanding balance', session('error'));

        // Also test single bilty endpoint
        $singleResponse = $this->postJson(route('payments.store', $this->bilty1), [
            'amount' => 99999.00,
            'payment_method' => 'cash',
        ]);
        $singleResponse->assertStatus(422);
        $singleResponse->assertJsonValidationErrors('amount');
    }
}
