<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use App\Services\CodeGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ChallengerStressTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Truck $truck;
    private Party $party;
    private DeliveryStaff $staff1;
    private DeliveryStaff $staff2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->admin = User::factory()->create([
            'name' => 'Challenger Lead',
            'email' => 'challenger@demodelivery.test',
        ]);

        $this->truck = Truck::create([
            'truck_no' => 'LES-9999',
            'driver_name' => 'Muhammad Aslam',
            'driver_phone' => '0300-9876543',
            'transporter_name' => 'Asad Express',
            'is_active' => true,
        ]);

        $this->party = Party::create([
            'name' => 'Naveed Enterprises',
            'phone' => '0301-1122334',
            'address' => 'Clock Tower, Faisalabad',
            'is_monthly_credit' => true,
            'credit_limit' => 500000.0,
            'balance' => 0.0,
            'is_active' => true,
        ]);

        $this->staff1 = DeliveryStaff::create([
            'name' => 'Akram Raza',
            'phone' => '0311-2233445',
            'cnic' => '33100-1234567-1',
            'vehicle_type' => 'Motorcycle Loader',
            'vehicle_reg_no' => 'FSD-1122',
            'is_active' => true,
        ]);

        $this->staff2 = DeliveryStaff::create([
            'name' => 'Shahbaz Ahmad',
            'phone' => '0322-3344556',
            'cnic' => '33100-7654321-2',
            'vehicle_type' => 'Pickup Van',
            'vehicle_reg_no' => 'FSD-3344',
            'is_active' => true,
        ]);
    }

    // =========================================================================
    // 1. DYNAMIC AUTO-ROW GENERATOR & HIGH BILTY COUNT STRESS TESTS
    // =========================================================================

    public function test_stress_high_bilty_count_manifest_with_55_rows(): void
    {
        $this->actingAs($this->admin);

        $bilties = [];
        $expectedTotalFreight = 0.0;

        for ($i = 1; $i <= 55; $i++) {
            $freight = 1000.0 + ($i * 10);
            $labour = 50.0;
            $other = 25.0;
            $net = $freight + $labour + $other;
            $expectedTotalFreight += $net;

            $bilties[] = [
                'manual_bilty_no' => 'B-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'receiver_name' => 'Consignee #' . $i,
                'receiver_phone' => '0300-00000' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'receiver_address' => 'Market Lane #' . $i,
                'item_name' => 'Cargo Batch ' . $i,
                'booked_packages' => 10,
                'received_packages' => 10,
                'freight_amount' => $freight,
                'labour_amount' => $labour,
                'other_charges' => $other,
                'payment_type' => ($i % 3 === 0) ? 'paid' : (($i % 3 === 1) ? 'to_pay' : 'monthly_credit'),
            ];
        }

        $response = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => $this->truck->driver_name,
            'driver_phone' => $this->truck->driver_phone,
            'challan_no' => 'CH-STRESS-55',
            'declared_bilty_count' => 55,
            'declared_voucher_amount' => $expectedTotalFreight,
            'bilties' => $bilties,
        ]);

        $response->assertOk();
        $response->assertJson(['status' => true]);

        $arrival = TruckArrival::where('challan_no', 'CH-STRESS-55')->first();
        $this->assertNotNull($arrival);
        $this->assertEquals(55, $arrival->actual_bilty_count);
        $this->assertEquals($expectedTotalFreight, (float) $arrival->total_freight_amount);
        $this->assertCount(55, $arrival->bilties);

        // Verify all 55 generated bilty codes are non-empty and unique
        $codes = $arrival->bilties->pluck('code')->all();
        $this->assertCount(55, array_unique($codes), 'All 55 bilty codes must be strictly unique.');
    }

    public function test_package_shortages_and_zero_received_packages(): void
    {
        $this->actingAs($this->admin);

        // Case A: Booked 15, Received 10 -> Shortage 5
        // Case B: Booked 10, Received 0 (Zero packages) -> Shortage 10
        // Case C: Booked 8, Received 8 -> Shortage 0
        $bilties = [
            [
                'manual_bilty_no' => 'SHORT-01',
                'receiver_name' => 'Shortage Receiver 1',
                'item_name' => 'Fabric Rolls',
                'booked_packages' => 15,
                'received_packages' => 10,
                'freight_amount' => 3000.0,
                'payment_type' => 'to_pay',
            ],
            [
                'manual_bilty_no' => 'SHORT-02',
                'receiver_name' => 'Shortage Receiver 2',
                'item_name' => 'Machine Parts',
                'booked_packages' => 10,
                'received_packages' => 0, // completely missing
                'freight_amount' => 4000.0,
                'payment_type' => 'to_pay',
            ],
            [
                'manual_bilty_no' => 'SHORT-03',
                'receiver_name' => 'Exact Receiver',
                'item_name' => 'Electronics',
                'booked_packages' => 8,
                'received_packages' => 8,
                'freight_amount' => 2000.0,
                'payment_type' => 'to_pay',
            ],
        ];

        $response = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => $this->truck->driver_name,
            'driver_phone' => $this->truck->driver_phone,
            'challan_no' => 'CH-SHORTAGE-TEST',
            'declared_bilty_count' => 3,
            'bilties' => $bilties,
        ]);

        $response->assertOk();

        $arrival = TruckArrival::where('challan_no', 'CH-SHORTAGE-TEST')->firstOrFail();
        $bilty1 = $arrival->bilties()->where('manual_bilty_no', 'SHORT-01')->firstOrFail();
        $bilty2 = $arrival->bilties()->where('manual_bilty_no', 'SHORT-02')->firstOrFail();
        $bilty3 = $arrival->bilties()->where('manual_bilty_no', 'SHORT-03')->firstOrFail();

        $this->assertEquals(5, $bilty1->shortage_packages);
        $this->assertEquals(10, $bilty2->shortage_packages);
        $this->assertEquals(0, $bilty3->shortage_packages);
    }

    public function test_validation_rejects_zero_booked_packages(): void
    {
        $this->actingAs($this->admin);

        $response = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Driver',
            'driver_phone' => '0300-1234567',
            'challan_no' => 'CH-INVALID-PKGS',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'manual_bilty_no' => 'INV-01',
                    'receiver_name' => 'Zero Receiver',
                    'item_name' => 'Ghost Cargo',
                    'booked_packages' => 0, // Invalid: must be at least 1
                    'received_packages' => 0,
                    'freight_amount' => 1000.0,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('bilties.0.booked_packages');
    }

    public function test_blank_rows_in_finalize_rejected_with_422(): void
    {
        $this->actingAs($this->admin);

        $response = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Driver',
            'driver_phone' => '0300-1234567',
            'challan_no' => 'CH-BLANK-TEST',
            'declared_bilty_count' => 2,
            'bilties' => [
                [
                    'manual_bilty_no' => '',
                    'receiver_name' => '',
                    'item_name' => '',
                    'booked_packages' => 1,
                    'received_packages' => 1,
                    'freight_amount' => 0,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['bilties.0.manual_bilty_no', 'bilties.0.receiver_name', 'bilties.0.item_name']);
    }

    // =========================================================================
    // 2. AUTOSAVE ENGINE STRESS TESTS
    // =========================================================================

    public function test_autosave_skips_blank_rows_and_saves_valid_rows(): void
    {
        $this->actingAs($this->admin);

        $rows = [
            [
                'manual_bilty_no' => 'VALID-01',
                'receiver_name' => 'Receiver 1',
                'item_name' => 'Auto Parts',
                'booked_packages' => 5,
                'received_packages' => 5,
                'freight_amount' => 2500.0,
                'payment_type' => 'to_pay',
            ],
            [
                'manual_bilty_no' => '',
                'receiver_name' => '',
                'item_name' => '',
                'booked_packages' => 1,
                'received_packages' => 1,
                'freight_amount' => 0,
                'payment_type' => 'to_pay',
            ],
            [
                'manual_bilty_no' => '',
                'receiver_name' => '',
                'item_name' => '',
                'booked_packages' => 1,
                'received_packages' => 1,
                'freight_amount' => 0,
                'payment_type' => 'to_pay',
            ],
            [
                'manual_bilty_no' => 'VALID-02',
                'receiver_name' => 'Receiver 2',
                'item_name' => 'Hardware',
                'booked_packages' => 3,
                'received_packages' => 3,
                'freight_amount' => 1500.0,
                'payment_type' => 'paid',
            ],
        ];

        $response = $this->postJson(route('truck-arrivals.autosave'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Tariq',
            'driver_phone' => '0300-1122334',
            'challan_no' => 'CH-DRAFT-01',
            'declared_bilty_count' => 4,
            'bilties' => $rows,
        ]);

        $response->assertOk();
        $response->assertJson(['status' => true]);

        $draftCode = $response->json('data.code');
        $arrival = TruckArrival::where('code', $draftCode)->firstOrFail();
        $this->assertSame('draft', $arrival->status);
        $this->assertEquals(2, $arrival->actual_bilty_count, 'Autosave must ignore completely blank rows.');
        $this->assertCount(2, $arrival->bilties);
    }

    public function test_rapid_consecutive_autosave_updates_same_draft_without_duplicates(): void
    {
        $this->actingAs($this->admin);

        // First autosave burst (e.g. typing row 1)
        $burst1 = $this->postJson(route('truck-arrivals.autosave'), [
            'truck_id' => $this->truck->id,
            'challan_no' => 'CH-BURST',
            'bilties' => [
                [
                    'manual_bilty_no' => 'BURST-01',
                    'receiver_name' => 'Burst Receiver 1',
                    'item_name' => 'Items 1',
                    'booked_packages' => 5,
                    'received_packages' => 5,
                    'freight_amount' => 1000.0,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);
        $burst1->assertOk();
        $code = $burst1->json('data.code');

        // Second autosave burst 2.5s later passing same code and adding row 2
        $burst2 = $this->postJson(route('truck-arrivals.autosave'), [
            'code' => $code,
            'truck_id' => $this->truck->id,
            'challan_no' => 'CH-BURST',
            'bilties' => [
                [
                    'manual_bilty_no' => 'BURST-01',
                    'receiver_name' => 'Burst Receiver 1',
                    'item_name' => 'Items 1',
                    'booked_packages' => 5,
                    'received_packages' => 5,
                    'freight_amount' => 1000.0,
                    'payment_type' => 'to_pay',
                ],
                [
                    'manual_bilty_no' => 'BURST-02',
                    'receiver_name' => 'Burst Receiver 2',
                    'item_name' => 'Items 2',
                    'booked_packages' => 8,
                    'received_packages' => 8,
                    'freight_amount' => 2000.0,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);
        $burst2->assertOk();
        $this->assertSame($code, $burst2->json('data.code'));

        // Check DB: exactly 1 manifest, 2 bilties
        $this->assertEquals(1, TruckArrival::where('code', $code)->count());
        $arrival = TruckArrival::where('code', $code)->firstOrFail();
        $this->assertSame('draft', $arrival->status);
        $this->assertEquals(2, $arrival->actual_bilty_count);
        $this->assertEquals(3000.0, (float) $arrival->total_freight_amount);
        $this->assertCount(2, $arrival->bilties);
    }

    // =========================================================================
    // 3. CASHIER MULTI-INSTALLMENT PAYMENTS EMPIRICAL CHALLENGES
    // =========================================================================

    public function test_installment_payment_strictly_bounded_by_remaining_balance(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-PAY-BOUNDS',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'BOUND-3000',
            'receiver_name' => 'Bounded Customer',
            'item_name' => 'Chemicals',
            'booked_packages' => 5,
            'received_packages' => 5,
            'freight_amount' => 3000.0,
            'labour_amount' => 0.0,
            'other_charges' => 0.0,
            'net_amount' => 3000.0,
            'paid_amount' => 0.0,
            'balance_amount' => 3000.0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // Attempting to overpay by even Rs 1 (Rs 3,001 against balance of Rs 3,000) MUST be rejected with 422
        $overpayResponse = $this->postJson(route('payments.store', $bilty->code), [
            'amount' => 3001.0,
            'payment_method' => 'cash',
        ]);

        $overpayResponse->assertStatus(422);
        $overpayResponse->assertJsonValidationErrors('amount');
        $this->assertStringContainsString('cannot exceed the outstanding balance', $overpayResponse->json('errors.amount.0'));

        // Attempting to pay zero (0) MUST be rejected with 422
        $zeroResponse = $this->postJson(route('payments.store', $bilty->code), [
            'amount' => 0,
            'payment_method' => 'cash',
        ]);
        $zeroResponse->assertStatus(422);

        // Attempting to pay negative (-500) MUST be rejected with 422
        $negativeResponse = $this->postJson(route('payments.store', $bilty->code), [
            'amount' => -500,
            'payment_method' => 'cash',
        ]);
        $negativeResponse->assertStatus(422);
    }

    public function test_multiple_partial_payments_transition_status_and_recalculate_balance_to_zero(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-PARTIAL-PAY',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'MULTI-PAY-5000',
            'receiver_name' => 'Multi Installment Buyer',
            'item_name' => 'Textile Bales',
            'booked_packages' => 10,
            'received_packages' => 10,
            'freight_amount' => 5000.0,
            'net_amount' => 5000.0,
            'paid_amount' => 0.0,
            'balance_amount' => 5000.0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // Stage 0: Initial state
        $this->assertSame('unpaid', $bilty->payment_status);
        $this->assertEquals(5000.0, (float) $bilty->balance_amount);
        $this->assertEquals(0.0, (float) $bilty->paid_amount);

        // Stage 1: Installment #1 = Rs 2,000 -> status transitions to 'partial'
        $pay1 = $this->postJson(route('payments.store', $bilty->code), [
            'amount' => 2000.0,
            'payment_method' => 'cash',
            'delivery_staff_id' => $this->staff1->id,
            'notes' => 'Installment 1 at delivery point',
        ]);
        $pay1->assertOk();
        $bilty->refresh();
        $this->assertSame('partial', $bilty->payment_status);
        $this->assertEquals(2000.0, (float) $bilty->paid_amount);
        $this->assertEquals(3000.0, (float) $bilty->balance_amount);

        // Stage 2: Installment #2 = Rs 1,500 -> status remains 'partial'
        $pay2 = $this->postJson(route('payments.store', $bilty->code), [
            'amount' => 1500.0,
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'TXN-IBFT-991',
            'notes' => 'Installment 2 online transfer',
        ]);
        $pay2->assertOk();
        $bilty->refresh();
        $this->assertSame('partial', $bilty->payment_status);
        $this->assertEquals(3500.0, (float) $bilty->paid_amount);
        $this->assertEquals(1500.0, (float) $bilty->balance_amount);

        // Attempting to pay Rs 1,501 (exceeding remaining Rs 1,500) MUST be rejected with 422
        $overpayRemaining = $this->postJson(route('payments.store', $bilty->code), [
            'amount' => 1501.0,
            'payment_method' => 'cash',
        ]);
        $overpayRemaining->assertStatus(422);

        // Stage 3: Installment #3 = Rs 1,500 (exact remaining balance) -> status transitions to 'paid'
        $pay3 = $this->postJson(route('payments.store', $bilty->code), [
            'amount' => 1500.0,
            'payment_method' => 'cash',
            'notes' => 'Final installment clear',
        ]);
        $pay3->assertOk();
        $bilty->refresh();
        $this->assertSame('paid', $bilty->payment_status);
        $this->assertEquals(5000.0, (float) $bilty->paid_amount);
        $this->assertEquals(0.0, (float) $bilty->balance_amount);

        // Verify total payment records in DB
        $this->assertEquals(3, $bilty->payments()->count());

        // Stage 4: Attempting to pay any amount once balance is 0 MUST be rejected with 422
        $payAfterFull = $this->postJson(route('payments.store', $bilty->code), [
            'amount' => 10.0,
            'payment_method' => 'cash',
        ]);
        $payAfterFull->assertStatus(422);
    }

    // =========================================================================
    // 4. DELIVERY STAFF ASSIGNMENT EMPIRICAL CHALLENGES
    // =========================================================================

    public function test_single_and_multi_staff_delivery_assignments(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-ASSIGN-TEST',
            'declared_bilty_count' => 2,
            'actual_bilty_count' => 2,
            'status' => 'finalized',
        ]);

        $bilty1 = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'STAFF-01',
            'receiver_name' => 'Customer A',
            'item_name' => 'Goods A',
            'booked_packages' => 5,
            'received_packages' => 5,
            'freight_amount' => 1500.0,
            'net_amount' => 1500.0,
            'paid_amount' => 0.0,
            'balance_amount' => 1500.0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $bilty2 = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'STAFF-02',
            'receiver_name' => 'Customer B',
            'item_name' => 'Goods B',
            'booked_packages' => 12,
            'received_packages' => 12,
            'freight_amount' => 3500.0,
            'net_amount' => 3500.0,
            'paid_amount' => 0.0,
            'balance_amount' => 3500.0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // 1. Single staff assignment to bilty 1
        $singleAssign = $this->postJson(route('delivery-assignments.store', $bilty1->code), [
            'staff_ids' => [$this->staff1->id],
            'delivery_status' => 'assigned',
            'notes' => 'Assigned to Akram',
        ]);
        $singleAssign->assertOk();
        $bilty1->refresh();
        $this->assertSame('assigned', $bilty1->delivery_status);
        $this->assertEquals(1, $bilty1->deliveryAssignments()->count());
        $assignment1 = $bilty1->deliveryAssignments()->first();
        $this->assertEquals([$this->staff1->id], $assignment1->staff->pluck('id')->all());

        // 2. Multi-staff assignment to bilty 2 (two delivery boys for heavy cargo)
        $multiAssign = $this->postJson(route('delivery-assignments.store', $bilty2->code), [
            'staff_ids' => [$this->staff1->id, $this->staff2->id],
            'delivery_status' => 'out_for_delivery',
            'notes' => 'Heavy parcel dispatched with 2 delivery staff',
        ]);
        $multiAssign->assertOk();
        $bilty2->refresh();
        $this->assertSame('out_for_delivery', $bilty2->delivery_status);
        $assignment2 = $bilty2->deliveryAssignments()->latest('id')->first();
        $assignedStaffIds = $assignment2->staff->pluck('id')->sort()->values()->all();
        $expectedStaffIds = collect([$this->staff1->id, $this->staff2->id])->sort()->values()->all();
        $this->assertEquals($expectedStaffIds, $assignedStaffIds);
    }

    public function test_bulk_delivery_assignment_to_multiple_bilties(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-BULK-ASSIGN',
            'declared_bilty_count' => 3,
            'actual_bilty_count' => 3,
            'status' => 'finalized',
        ]);

        $biltyCodes = [];
        for ($i = 1; $i <= 3; $i++) {
            $b = Bilty::create([
                'truck_arrival_id' => $arrival->id,
                'manual_bilty_no' => 'BULK-' . $i,
                'receiver_name' => 'Receiver Bulk ' . $i,
                'item_name' => 'Bulk Item ' . $i,
                'booked_packages' => 2,
                'received_packages' => 2,
                'freight_amount' => 1000.0,
                'net_amount' => 1000.0,
                'paid_amount' => 0.0,
                'balance_amount' => 1000.0,
                'payment_type' => 'to_pay',
                'delivery_status' => 'in_warehouse',
                'payment_status' => 'unpaid',
            ]);
            $biltyCodes[] = $b->code;
        }

        $bulkRes = $this->postJson(route('delivery-assignments.bulk'), [
            'bilty_codes' => $biltyCodes,
            'staff_ids' => [$this->staff1->id, $this->staff2->id],
            'delivery_status' => 'assigned',
            'notes' => 'Bulk morning dispatch',
        ]);

        $bulkRes->assertOk();
        $bulkRes->assertJson(['status' => true, 'data' => ['count' => 3]]);

        foreach ($biltyCodes as $code) {
            $b = Bilty::where('code', $code)->firstOrFail();
            $this->assertSame('assigned', $b->delivery_status);
            $this->assertEquals(1, $b->deliveryAssignments()->count());
        }
    }

    // =========================================================================
    // 5. CORPORATE MONTHLY CREDIT LEDGER EMPIRICAL CHALLENGES
    // =========================================================================

    public function test_corporate_monthly_credit_consignments_accrue_balance_and_payments_decrease(): void
    {
        $this->actingAs($this->admin);

        // Check initial party balance
        $this->assertEquals(0.0, (float) $this->party->balance);

        // Create an inward manifest with 2 monthly credit bilties linked to this party
        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-CREDIT-LEDGER',
            'declared_bilty_count' => 2,
            'actual_bilty_count' => 2,
            'status' => 'finalized',
        ]);

        $bilty1 = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $this->party->id,
            'manual_bilty_no' => 'CRED-01',
            'receiver_name' => $this->party->name,
            'item_name' => 'Textile Yarn',
            'booked_packages' => 20,
            'received_packages' => 20,
            'freight_amount' => 8000.0,
            'labour_amount' => 300.0,
            'other_charges' => 100.0,
            'net_amount' => 8400.0,
            'paid_amount' => 0.0,
            'balance_amount' => 8400.0,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $bilty2 = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $this->party->id,
            'manual_bilty_no' => 'CRED-02',
            'receiver_name' => $this->party->name,
            'item_name' => 'Dyes & Inks',
            'booked_packages' => 10,
            'received_packages' => 10,
            'freight_amount' => 3600.0,
            'labour_amount' => 150.0,
            'other_charges' => 50.0,
            'net_amount' => 3800.0,
            'paid_amount' => 0.0,
            'balance_amount' => 3800.0,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // Recalculate balance for the party based on credit bilties
        $accruedBalance = $this->party->recalculateBalance();
        $this->assertEquals(12200.0, $accruedBalance, 'Party balance must accrue from 8400 + 3800 = 12200.');
        $this->assertEquals(12200.0, (float) $this->party->fresh()->balance);

        // Now test bulk monthly settlement payment against the party (e.g. paying Rs 10,000 via bank transfer)
        $settlementRes = $this->postJson(route('payments.party', $this->party->code), [
            'amount' => 10000.0,
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'IBFT-SETTLE-001',
            'notes' => 'Partial monthly settlement for November',
        ]);
        $settlementRes->assertOk();
        $settlementRes->assertJson(['status' => true]);

        // Remaining balance must now be 12,200 - 10,000 = 2,200
        $this->assertEquals(2200.0, (float) $this->party->fresh()->balance, 'Party balance must decrease to 2200 after 10000 payment.');

        // Now pay remaining Rs 2,200
        $finalSettleRes = $this->postJson(route('payments.party', $this->party->code), [
            'amount' => 2200.0,
            'payment_method' => 'cash',
            'notes' => 'Final monthly settlement',
        ]);
        $finalSettleRes->assertOk();
        $this->assertEquals(0.0, (float) $this->party->fresh()->balance, 'Party balance must reach exactly 0.00 after full settlement.');
    }

    public function test_party_balance_accrual_via_truck_arrival_store_api(): void
    {
        $this->actingAs($this->admin);

        $initialPartyBalance = (float) $this->party->balance; // 0.00

        $res = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => $this->truck->driver_name,
            'driver_phone' => $this->truck->driver_phone,
            'challan_no' => 'CH-PARTY-ACCRUAL-AUTO',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'manual_bilty_no' => 'ACCRUE-001',
                    'party_id' => $this->party->id,
                    'receiver_name' => $this->party->name,
                    'item_name' => 'Raw Materials',
                    'booked_packages' => 10,
                    'received_packages' => 10,
                    'freight_amount' => 7500.0,
                    'labour_amount' => 300.0,
                    'other_charges' => 200.0,
                    'payment_type' => 'monthly_credit',
                ],
            ],
        ]);

        $res->assertOk();

        // Check if party balance in the database accrued automatically
        $partyFresh = $this->party->fresh();
        $this->assertEquals(
            8000.0,
            (float) $partyFresh->balance,
            'Party stored balance must automatically accrue to Rs 8,000 when a monthly credit bilty is finalized via TruckArrivalController.'
        );
    }


    // =========================================================================
    // 6. DUAL PRINTING ENGINE EMPIRICAL CHALLENGES
    // =========================================================================

    public function test_dual_printing_thermal_80mm_and_a4_documents_return_http_200(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::today(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-PRINT-TEST',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $this->party->id,
            'manual_bilty_no' => 'PRINT-01',
            'receiver_name' => 'Thermal Test Receiver',
            'item_name' => 'Packaging Materials',
            'booked_packages' => 10,
            'received_packages' => 10,
            'freight_amount' => 2500.0,
            'net_amount' => 2500.0,
            'paid_amount' => 0.0,
            'balance_amount' => 2500.0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // 1. A4 Bilty 2-per-page Slip Print (bilty.a4)
        $a4Res = $this->get(route('print.bilty.a4', $bilty->code));
        $a4Res->assertOk();
        $a4Res->assertSee('Bilty #' . $bilty->manual_bilty_no);
        $a4Res->assertSee('SENDER COPY');
        $a4Res->assertSee('CONSIGNEE COPY');
        $a4Res->assertSee('Booking Clerk');
        $a4Res->assertSee('Receiver Sign');

        // 2. A4 Inward Cargo Manifest (manifest.a4 / truck-arrival.a4)
        $manifestRes = $this->get(route('print.manifest.a4', $arrival->code));
        $manifestRes->assertOk();
        $manifestRes->assertSee('Truck Challan');
        $manifestRes->assertSee($arrival->challan_no);
        $manifestRes->assertSee($bilty->manual_bilty_no);

        // 3. A4 Delivery Run Sheet (delivery-run-sheet / run-sheet.a4)
        $runSheetRes = $this->get(route('print.run-sheet.a4', $this->staff1->code));
        $runSheetRes->assertOk();
        $runSheetRes->assertSee('DELIVERY RUN SHEET');
        $runSheetRes->assertSee($this->staff1->name);

        // 4. A4 Monthly Party Ledger (party-ledger.a4)
        $partyLedgerRes = $this->get(route('print.party-ledger.a4', $this->party->code));
        $partyLedgerRes->assertOk();
        $partyLedgerRes->assertSee('PARTY LEDGER STATEMENT');
        $partyLedgerRes->assertSee($this->party->name);
    }

    public function test_resource_routes_without_show_method_cause_500_on_show_endpoints(): void
    {
        $this->actingAs($this->admin);

        // GET /trucks/{code} will attempt to invoke TruckController::show()
        // which does not exist in TruckController because it was registered via Route::resource('trucks', ...)
        // without ->except(['show'])
        $truckShowRes = $this->get('/trucks/' . $this->truck->code);
        
        // This fails with 500 BadMethodCallException if show() is not implemented or not excluded!
        $this->assertNotEquals(
            500,
            $truckShowRes->status(),
            "Route 'GET /trucks/{code}' must not throw 500 BadMethodCallException when show() is missing."
        );
        $truckShowRes->assertNotFound();

        $staffShowRes = $this->get('/delivery-staff/' . $this->staff1->code);
        $this->assertNotEquals(
            500,
            $staffShowRes->status(),
            "Route 'GET /delivery-staff/{code}' must not throw 500 BadMethodCallException when show() is missing."
        );
        $staffShowRes->assertNotFound();
    }
}

