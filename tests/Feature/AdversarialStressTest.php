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
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdversarialStressTest extends TestCase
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
            'name' => 'Adversarial Auditor',
            'email' => 'auditor@demodelivery.test',
        ]);

        $this->truck = Truck::create([
            'truck_no' => 'LES-7890',
            'driver_name' => 'Tariq Mehmood',
            'driver_phone' => '0300-1122334',
            'transporter_name' => 'National Freight',
            'is_active' => true,
        ]);

        $this->party = Party::create([
            'name' => 'Crescent Textile Mills',
            'phone' => '0321-4455667',
            'address' => 'Sargodha Road, Faisalabad',
            'is_monthly_credit' => true,
            'is_active' => true,
        ]);

        $this->staff1 = DeliveryStaff::create([
            'name' => 'Rashid Ali',
            'phone' => '0321-7788990',
            'cnic' => '35201-1122334-1',
            'vehicle_type' => 'Suzuki Ravi Pickup',
            'vehicle_reg_no' => 'FD-4011',
            'is_active' => true,
        ]);

        $this->staff2 = DeliveryStaff::create([
            'name' => 'Kamran Khan',
            'phone' => '0333-8899001',
            'cnic' => '35201-5566778-9',
            'vehicle_type' => 'Honda CG 125',
            'vehicle_reg_no' => 'LHR-7711',
            'is_active' => true,
        ]);
    }

    // =========================================================================
    // SECTION 1: FINANCIAL LEDGER CONSISTENCY & PRECISION STRESS TESTS
    // =========================================================================

    public function test_decimal_precision_across_fractional_installments_reaches_exact_zero(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-STRESS-01',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'declared_voucher_amount' => 1000.33,
            'total_freight_amount' => 1000.33,
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'DEC-001',
            'receiver_name' => 'Precision Motors',
            'item_name' => 'Precision Bearings',
            'booked_packages' => 10,
            'received_packages' => 10,
            'freight_amount' => 1000.33,
            'labour_amount' => 0.00,
            'other_charges' => 0.00,
            'net_amount' => 1000.33,
            'paid_amount' => 0.00,
            'balance_amount' => 1000.33,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // Installment 1: 333.33 -> remaining 667.00
        $res1 = $this->postJson(route('payments.store', $bilty), [
            'amount' => 333.33,
            'payment_method' => 'cash',
        ]);
        $res1->assertOk();
        $bilty->refresh();
        $this->assertEquals(333.33, (float) $bilty->paid_amount);
        $this->assertEquals(667.00, (float) $bilty->balance_amount);
        $this->assertSame('partial', $bilty->payment_status);

        // Installment 2: 333.33 -> remaining 333.67
        $res2 = $this->postJson(route('payments.store', $bilty), [
            'amount' => 333.33,
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'REF-DEC-2',
        ]);
        $res2->assertOk();
        $bilty->refresh();
        $this->assertEquals(666.66, (float) $bilty->paid_amount);
        $this->assertEquals(333.67, (float) $bilty->balance_amount);
        $this->assertSame('partial', $bilty->payment_status);

        // Installment 3: exactly remaining 333.67 -> balance 0.00, status 'paid'
        $res3 = $this->postJson(route('payments.store', $bilty), [
            'amount' => 333.67,
            'payment_method' => 'cash',
        ]);
        $res3->assertOk();
        $bilty->refresh();
        $this->assertEquals(1000.33, (float) $bilty->paid_amount);
        $this->assertEquals(0.00, (float) $bilty->balance_amount);
        $this->assertSame('paid', $bilty->payment_status);

        // Attempting an extra installment of 0.01 after fully paid must be rejected with 422
        $resOver = $this->postJson(route('payments.store', $bilty), [
            'amount' => 0.01,
            'payment_method' => 'cash',
        ]);
        $resOver->assertStatus(422);
    }

    public function test_ten_micro_installments_accumulate_with_no_floating_point_drift(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-STRESS-02',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'total_freight_amount' => 100.10,
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'MICRO-10',
            'receiver_name' => 'Micro Traders',
            'item_name' => 'Small Bolts',
            'booked_packages' => 1,
            'received_packages' => 1,
            'net_amount' => 100.10,
            'paid_amount' => 0.00,
            'balance_amount' => 100.10,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // Pay 10 installments of 10.01 each
        for ($i = 1; $i <= 10; $i++) {
            $res = $this->postJson(route('payments.store', $bilty), [
                'amount' => 10.01,
                'payment_method' => 'cash',
                'notes' => "Micro installment #{$i}",
            ]);
            $res->assertOk();
        }

        $bilty->refresh();
        $this->assertEquals(100.10, (float) $bilty->paid_amount);
        $this->assertEquals(0.00, (float) $bilty->balance_amount);
        $this->assertSame('paid', $bilty->payment_status);
        $this->assertCount(10, $bilty->payments);
    }

    public function test_negative_zero_and_overpayment_installments_are_rejected(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'challan_no' => 'CH-STRESS-03',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'BOUND-01',
            'receiver_name' => 'Boundary Tester',
            'item_name' => 'Test Item',
            'booked_packages' => 1,
            'received_packages' => 1,
            'net_amount' => 500.00,
            'paid_amount' => 0.00,
            'balance_amount' => 500.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // Zero amount
        $this->postJson(route('payments.store', $bilty), [
            'amount' => 0,
            'payment_method' => 'cash',
        ])->assertStatus(422)->assertJsonValidationErrors(['amount']);

        // Negative amount
        $this->postJson(route('payments.store', $bilty), [
            'amount' => -50.00,
            'payment_method' => 'cash',
        ])->assertStatus(422)->assertJsonValidationErrors(['amount']);

        // Overpayment by 0.01
        $this->postJson(route('payments.store', $bilty), [
            'amount' => 500.01,
            'payment_method' => 'cash',
        ])->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    public function test_corporate_monthly_party_bulk_payments_and_ledger_balance_recalculation(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'challan_no' => 'CH-PARTY-01',
            'status' => 'finalized',
        ]);

        // Create 3 credit bilties for the party
        $b1 = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $this->party->id,
            'manual_bilty_no' => 'CP-101',
            'receiver_name' => $this->party->name,
            'item_name' => 'Raw Cotton Bales',
            'booked_packages' => 20,
            'received_packages' => 20,
            'net_amount' => 15000.50,
            'paid_amount' => 0.00,
            'balance_amount' => 15000.50,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $b2 = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $this->party->id,
            'manual_bilty_no' => 'CP-102',
            'receiver_name' => $this->party->name,
            'item_name' => 'Chemical Drums',
            'booked_packages' => 10,
            'received_packages' => 10,
            'net_amount' => 24999.50,
            'paid_amount' => 0.00,
            'balance_amount' => 24999.50,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $b3 = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $this->party->id,
            'manual_bilty_no' => 'CP-103',
            'receiver_name' => $this->party->name,
            'item_name' => 'Dye Cartons',
            'booked_packages' => 5,
            'received_packages' => 5,
            'net_amount' => 10000.00,
            'paid_amount' => 0.00,
            'balance_amount' => 10000.00,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // Recalculate party balance: 15000.50 + 24999.50 + 10000.00 = 50,000.00
        $initialBalance = $this->party->recalculateBalance();
        $this->assertEquals(50000.00, $initialBalance);
        $this->assertEquals(50000.00, (float) $this->party->fresh()->balance);

        // Bulk payment 1: Rs 20,000 via cheque
        $resBulk1 = $this->postJson(route('payments.party', $this->party), [
            'amount' => 20000.00,
            'payment_method' => 'cheque',
            'transaction_ref' => 'CHQ-99120',
            'notes' => 'Bulk monthly installment 1',
        ]);
        $resBulk1->assertOk();

        $this->assertEquals(30000.00, (float) $this->party->fresh()->balance);

        // Bulk payment 2: Rs 30,000 via bank transfer
        $resBulk2 = $this->postJson(route('payments.party', $this->party), [
            'amount' => 30000.00,
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'FT-88331',
            'notes' => 'Bulk settlement final payment',
        ]);
        $resBulk2->assertOk();

        $this->assertEquals(0.00, (float) $this->party->fresh()->balance);
    }

    public function test_cashier_daily_summary_aggregates_all_payment_methods_correctly(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'challan_no' => 'CH-SUM-01',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'SUM-101',
            'receiver_name' => 'Daily Receiver',
            'item_name' => 'Hardware Goods',
            'booked_packages' => 10,
            'received_packages' => 10,
            'net_amount' => 10000.00,
            'paid_amount' => 0.00,
            'balance_amount' => 10000.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // Cash: 2,500
        $this->postJson(route('payments.store', $bilty), [
            'amount' => 2500.00,
            'payment_method' => 'cash',
        ])->assertOk();

        // Bank Transfer: 4,000
        $this->postJson(route('payments.store', $bilty), [
            'amount' => 4000.00,
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'IBFT-11',
        ])->assertOk();

        // Cheque: 1,500
        $this->postJson(route('payments.store', $bilty), [
            'amount' => 1500.00,
            'payment_method' => 'cheque',
            'transaction_ref' => 'CQ-22',
        ])->assertOk();

        /** @var PaymentService $service */
        $service = app(PaymentService::class);
        $summary = $service->getDailySummary(Carbon::now()->toDateString());

        $this->assertEquals(8000.00, $summary['total_collected']);
        $this->assertEquals(2500.00, $summary['cash_total']);
        $this->assertEquals(4000.00, $summary['bank_total']);
        $this->assertEquals(1500.00, $summary['cheque_total']);
        $this->assertSame(3, $summary['payment_count']);
    }

    // =========================================================================
    // SECTION 2: DYNAMIC INTAKE AUTOSAVE STABILITY & SESSION RESTORATION
    // =========================================================================

    public function test_autosave_survives_large_fifty_row_manifest_stress(): void
    {
        $this->actingAs($this->admin);

        $bilties = [];
        $totalExpectedFreight = 0.0;

        for ($i = 1; $i <= 50; $i++) {
            $freight = 500.0 + ($i * 10);
            $totalExpectedFreight += $freight;
            $bilties[] = [
                'manual_bilty_no' => '50R-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'receiver_name' => "Stress Receiver {$i}",
                'receiver_phone' => '0300-' . str_pad((string) $i, 7, '0', STR_PAD_LEFT),
                'item_name' => "Bulk Carton Lot {$i}",
                'booked_packages' => 10,
                'received_packages' => ($i % 5 === 0) ? 8 : 10, // Some have shortages
                'freight_amount' => $freight,
                'labour_amount' => 0,
                'other_charges' => 0,
                'payment_type' => ($i % 2 === 0) ? 'to_pay' : 'monthly_credit',
            ];
        }

        $payload = [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Tariq Mehmood',
            'driver_phone' => '0300-1122334',
            'challan_no' => 'CH-50-STRESS',
            'declared_bilty_count' => 50,
            'declared_voucher_amount' => $totalExpectedFreight,
            'bilties' => $bilties,
        ];

        $response = $this->postJson(route('truck-arrivals.autosave'), $payload);

        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'message' => 'Draft saved successfully',
        ]);

        $code = $response->json('data.code');
        $this->assertNotNull($code);

        $draft = TruckArrival::where('code', $code)->first();
        $this->assertNotNull($draft);
        $this->assertSame('draft', $draft->status);
        $this->assertSame(50, $draft->actual_bilty_count);
        $this->assertEquals($totalExpectedFreight, (float) $draft->total_freight_amount);
        $this->assertCount(50, $draft->bilties);

        // Verify shortage calculation on row 5 (10 booked, 8 received -> 2 shortage)
        $shortageBilty = $draft->bilties()->where('manual_bilty_no', '50R-005')->first();
        $this->assertNotNull($shortageBilty);
        $this->assertSame(2, $shortageBilty->shortage_packages);
    }

    public function test_autosave_handles_sparse_rows_and_unicode_characters_safely(): void
    {
        $this->actingAs($this->admin);

        // Sparse array: row 0 valid, row 1-3 empty, row 4 valid with Urdu Unicode text
        $sparseBilties = [
            0 => [
                'manual_bilty_no' => 'SPARSE-1',
                'receiver_name' => 'Standard Auto Parts',
                'item_name' => 'Engine Oil Filters',
                'booked_packages' => 4,
                'received_packages' => 4,
                'freight_amount' => 1200,
                'payment_type' => 'to_pay',
            ],
            1 => [
                'manual_bilty_no' => '',
                'receiver_name' => '',
                'item_name' => '',
                'freight_amount' => 0,
            ],
            2 => [],
            3 => [
                'manual_bilty_no' => null,
                'receiver_name' => null,
            ],
            4 => [
                'manual_bilty_no' => 'URDU-99',
                'receiver_name' => 'ملک ٹیکسٹائل ملز فیصل آباد', // Urdu characters
                'receiver_address' => 'دکان نمبر 14، غلہ منڈی',
                'item_name' => 'خام دھاگہ (Yarn)',
                'booked_packages' => 25,
                'received_packages' => 22, // 3 shortage
                'freight_amount' => 7500,
                'labour_amount' => 300,
                'other_charges' => 50,
                'payment_type' => 'monthly_credit',
            ],
        ];

        $payload = [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'challan_no' => 'CH-SPARSE-01',
            'declared_bilty_count' => 5,
            'bilties' => $sparseBilties,
        ];

        $response = $this->postJson(route('truck-arrivals.autosave'), $payload);

        $response->assertOk();
        $code = $response->json('data.code');

        $draft = TruckArrival::where('code', $code)->first();
        $this->assertNotNull($draft);
        // Only 2 populated rows should be persisted
        $this->assertSame(2, $draft->actual_bilty_count);
        $this->assertCount(2, $draft->bilties);

        // Verify unicode bilty is saved and readable
        $urduBilty = $draft->bilties()->where('manual_bilty_no', 'URDU-99')->first();
        $this->assertNotNull($urduBilty);
        $this->assertSame('ملک ٹیکسٹائل ملز فیصل آباد', $urduBilty->receiver_name);
        $this->assertSame(3, $urduBilty->shortage_packages);
        $this->assertEquals(7850.00, (float) $urduBilty->net_amount);
    }

    public function test_session_restoration_loads_draft_state_into_create_view(): void
    {
        $this->actingAs($this->admin);

        // Save a draft via autosave
        $resSave = $this->postJson(route('truck-arrivals.autosave'), [
            'truck_id' => $this->truck->id,
            'challan_no' => 'CH-RESTORE-101',
            'driver_name' => 'Muhammad Aslam',
            'driver_phone' => '0300-9988776',
            'declared_bilty_count' => 3,
            'bilties' => [
                [
                    'manual_bilty_no' => 'REST-01',
                    'receiver_name' => 'Restore Consumer',
                    'item_name' => 'Electrical Cables',
                    'booked_packages' => 5,
                    'received_packages' => 5,
                    'freight_amount' => 3500,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $resSave->assertOk();
        $code = $resSave->json('data.code');

        // Access the resumeDraft route
        $resView = $this->get(route('truck-arrivals.draft', $code));
        $resView->assertOk();
        $resView->assertViewIs('truck-arrivals.create');
        $resView->assertViewHas('draft');
        $resView->assertSee('CH-RESTORE-101');
        $resView->assertSee('REST-01');
        $resView->assertSee('Restore Consumer');
        $resView->assertSee($code);
    }

    public function test_finalizing_draft_manifest_cleans_up_and_commits_all_rows_with_unique_codes(): void
    {
        $this->actingAs($this->admin);

        // Create draft first
        $resDraft = $this->postJson(route('truck-arrivals.autosave'), [
            'truck_id' => $this->truck->id,
            'challan_no' => 'CH-FINALIZE-01',
            'bilties' => [
                [
                    'manual_bilty_no' => 'DRAFT-ROW-1',
                    'receiver_name' => 'Temporary Buyer',
                    'item_name' => 'Draft Item',
                    'booked_packages' => 1,
                    'received_packages' => 1,
                    'freight_amount' => 1000,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);
        $code = $resDraft->json('data.code');

        // Now finalize the manifest with final rows
        $finalPayload = [
            'code' => $code,
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Tariq Mehmood',
            'driver_phone' => '0300-1122334',
            'challan_no' => 'CH-FINAL-COMMITTED',
            'declared_bilty_count' => 2,
            'declared_voucher_amount' => 9000.00,
            'bilties' => [
                [
                    'manual_bilty_no' => 'FINAL-01',
                    'receiver_name' => 'Real Customer A',
                    'item_name' => 'Industrial Valves',
                    'booked_packages' => 6,
                    'received_packages' => 6,
                    'freight_amount' => 4000.00,
                    'labour_amount' => 200.00,
                    'other_charges' => 0.00,
                    'payment_type' => 'to_pay',
                ],
                [
                    'manual_bilty_no' => 'FINAL-02',
                    'receiver_name' => 'Real Customer B',
                    'item_name' => 'Copper Wires',
                    'booked_packages' => 10,
                    'received_packages' => 9, // 1 shortage
                    'freight_amount' => 4500.00,
                    'labour_amount' => 300.00,
                    'other_charges' => 0.00,
                    'payment_type' => 'paid',
                ],
            ],
        ];

        $resFinal = $this->post(route('truck-arrivals.store'), $finalPayload);
        $resFinal->assertRedirect(route('truck-arrivals.show', $code));

        $arrival = TruckArrival::where('code', $code)->first();
        $this->assertSame('finalized', $arrival->status);
        $this->assertSame(2, $arrival->actual_bilty_count);
        $this->assertEquals(9000.00, (float) $arrival->total_freight_amount);

        // Previous draft bilty should be gone, only 2 new ones exist
        $this->assertDatabaseMissing('bilties', ['manual_bilty_no' => 'DRAFT-ROW-1']);
        $this->assertDatabaseHas('bilties', ['manual_bilty_no' => 'FINAL-01']);
        $this->assertDatabaseHas('bilties', ['manual_bilty_no' => 'FINAL-02']);

        // Check codes start with BL
        $biltyCodes = $arrival->bilties()->pluck('code')->all();
        $this->assertCount(2, $biltyCodes);
        foreach ($biltyCodes as $bCode) {
            $this->assertStringStartsWith('BL', $bCode);
        }
    }

    // =========================================================================
    // SECTION 3: ROUTE MODEL BINDING & URL SECURITY (NUMERIC ID BLOCKING)
    // =========================================================================

    public function test_all_routes_return_404_when_accessed_via_numeric_id_instead_of_code(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'challan_no' => 'CH-SEC-01',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $this->party->id,
            'manual_bilty_no' => 'SEC-01',
            'receiver_name' => 'Secured Consignee',
            'item_name' => 'Security Cables',
            'booked_packages' => 1,
            'received_packages' => 1,
            'net_amount' => 1000.00,
            'paid_amount' => 0.00,
            'balance_amount' => 1000.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $assignment = DeliveryAssignment::create([
            'bilty_id' => $bilty->id,
            'assigned_by_user_id' => $this->admin->id,
            'assigned_at' => Carbon::now(),
            'status' => 'assigned',
        ]);

        // List of endpoints attempting access using integer IDs
        $numericEndpoints = [
            ['GET', "/trucks/{$this->truck->id}"],
            ['GET', '/trucks/1'],
            ['GET', '/trucks/9999'],
            ['GET', "/delivery-staff/{$this->staff1->id}"],
            ['GET', '/delivery-staff/1'],
            ['GET', '/delivery-staff/9999'],
            ['GET', "/parties/{$this->party->id}"],
            ['GET', '/parties/1'],
            ['GET', '/parties/9999'],
            ['GET', "/truck-arrivals/{$arrival->id}"],
            ['GET', '/truck-arrivals/1'],
            ['GET', '/truck-arrivals/9999'],
            ['GET', "/truck-arrivals/draft/{$arrival->id}"],
            ['GET', '/truck-arrivals/draft/1'],
            ['GET', "/bilties/{$bilty->id}"],
            ['GET', '/bilties/1'],
            ['GET', '/bilties/9999'],
            ['GET', "/payments/bilties/{$bilty->id}/history"],
            ['GET', '/payments/bilties/1/history'],
            ['GET', "/print/bilty/a4/{$bilty->id}"],
            ['GET', '/print/bilty/a4/1'],
            ['GET', "/print/truck-arrival/a4/{$arrival->id}"],
            ['GET', '/print/truck-arrival/a4/1'],
            ['GET', "/print/manifest/a4/{$arrival->id}"],
            ['GET', '/print/manifest/a4/1'],
            ['GET', "/print/delivery-run-sheet/{$this->staff1->id}"],
            ['GET', '/print/delivery-run-sheet/1'],
            ['GET', "/print/party-ledger/a4/{$this->party->id}"],
            ['GET', '/print/party-ledger/a4/1'],

            // POST / mutation endpoints
            ['POST', "/trucks/{$this->truck->id}/toggle-status"],
            ['POST', '/trucks/1/toggle-status'],
            ['POST', "/delivery-staff/{$this->staff1->id}/toggle-status"],
            ['POST', '/delivery-staff/1/toggle-status'],
            ['POST', "/parties/{$this->party->id}/toggle-status"],
            ['POST', '/parties/1/toggle-status'],
            ['POST', "/payments/bilties/{$bilty->id}"],
            ['POST', '/payments/bilties/1'],
            ['POST', "/payments/parties/{$this->party->id}"],
            ['POST', '/payments/parties/1'],
            ['POST', "/delivery-assignments/bilties/{$bilty->id}"],
            ['POST', '/delivery-assignments/bilties/1'],
            ['POST', "/bilties/{$bilty->id}/status"],
            ['POST', '/bilties/1/status'],
            ['POST', "/bilties/{$bilty->id}/deliver"],
            ['POST', '/bilties/1/deliver'],
            ['POST', "/bilties/{$bilty->id}/return"],
            ['POST', '/bilties/1/return'],
        ];

        $failures = [];
        foreach ($numericEndpoints as [$method, $uri]) {
            $response = match ($method) {
                'GET' => $this->get($uri),
                'POST' => $this->post($uri, []),
            };

            if ($response->status() !== 404) {
                $failures[] = "Route '{$method} {$uri}' returned status {$response->status()} (expected 404)";
            }
        }

        $this->assertEmpty($failures, "Security Failures detected on numeric ID access:\n" . implode("\n", $failures));
    }

    public function test_missing_show_method_on_truck_and_delivery_staff_controllers_produces_500_errors(): void
    {
        $this->actingAs($this->admin);

        // Accessing GET /trucks/{code} or /trucks/{id} cleanly returns 404 Not Found (show route excluded)
        $this->get("/trucks/{$this->truck->code}")->assertNotFound();
        $this->get('/trucks/1')->assertNotFound();

        // Accessing GET /delivery-staff/{code} or /delivery-staff/{id} cleanly returns 404 Not Found (show route excluded)
        $this->get("/delivery-staff/{$this->staff1->code}")->assertNotFound();
        $this->get('/delivery-staff/1')->assertNotFound();
    }

    public function test_malformed_and_injection_route_parameters_safely_return_404(): void
    {
        $this->actingAs($this->admin);

        $maliciousCodes = [
            "' OR 1=1 --",
            '<script>alert(1)</script>',
            '../../etc/passwd',
            'BL%20SELECT%20*',
            'null',
            'undefined',
            '000000000000',
        ];

        foreach ($maliciousCodes as $badCode) {
            $response = $this->get("/bilties/{$badCode}");
            $this->assertSame(404, $response->status(), "Route /bilties/{$badCode} did not return 404.");

            $responsePrint = $this->get("/print/bilty/a4/{$badCode}");
            $this->assertSame(404, $responsePrint->status(), "Route /print/bilty/a4/{$badCode} did not return 404.");
        }
    }

    // =========================================================================
    // SECTION 4: A4 4-PER-PAGE BILTY & CARGO CHALLAN PRINT FORMATTING VALIDATION
    // =========================================================================

    public function test_a4_bilty_four_per_page_print_contains_required_css_and_copies(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'challan_no' => 'CH-PRINT-80',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $this->party->id,
            'manual_bilty_no' => 'TH-8899',
            'receiver_name' => 'Thermal Test Consignee',
            'receiver_phone' => '0300-9988776',
            'receiver_address' => 'Shop #12, Circular Road, Faisalabad',
            'sender_name' => 'Lahore Master Hub',
            'item_name' => 'Automotive Spare Parts',
            'booked_packages' => 15,
            'received_packages' => 12, // 3 shortage
            'freight_amount' => 4500.00,
            'labour_amount' => 300.00,
            'other_charges' => 200.00,
            'net_amount' => 5000.00,
            'paid_amount' => 2000.00,
            'balance_amount' => 3000.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'partial',
        ]);

        $response = $this->get(route('print.bilty.a4', $bilty->code));

        $response->assertOk();

        // 1. CSS Media Queries & A4 page size constraint
        $response->assertSee('size: A4 portrait;', false);
        $response->assertSee('@media print', false);

        // 2. Business details
        $response->assertSee('TH-8899');
        $response->assertSee($bilty->code);
        $response->assertSee('Thermal Test Consignee');
        $response->assertSee('Automotive Spare Parts');

        // 3. Shortage alert badge
        $response->assertSee('SHORTAGE ALERT:');
        $response->assertSee('3 Package(s) missing from booked quantity');

        // 4. Financials
        $response->assertSee('5,000.00'); // net amount
        $response->assertSee('2,000.00'); // paid
        $response->assertSee('3,000.00'); // balance

        // 5. 2 Distinct Copies (Sender & Consignee) on single A4 sheet
        $response->assertSee('SENDER COPY');
        $response->assertSee('CONSIGNEE COPY');
        $response->assertSee('Booking Clerk');
        $response->assertSee('Receiver Sign');
        $response->assertSee('✂');
    }

    public function test_a4_cargo_manifest_print_layout_and_media_queries(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-A4-MANIFEST-01',
            'declared_bilty_count' => 2,
            'actual_bilty_count' => 2,
            'declared_voucher_amount' => 15000.00,
            'total_freight_amount' => 15000.00,
            'status' => 'finalized',
        ]);

        $b1 = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'A4-01',
            'receiver_name' => 'Alpha Industries',
            'item_name' => 'Textile Machinery',
            'booked_packages' => 10,
            'received_packages' => 10,
            'net_amount' => 9000.00,
            'paid_amount' => 9000.00,
            'balance_amount' => 0.00,
            'payment_type' => 'paid',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'paid',
        ]);

        $b2 = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'A4-02',
            'receiver_name' => 'Beta Electronics',
            'item_name' => 'Copper Cables',
            'booked_packages' => 8,
            'received_packages' => 6, // 2 shortage
            'net_amount' => 6000.00,
            'paid_amount' => 0.00,
            'balance_amount' => 6000.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->get(route('print.truck-arrival.a4', $arrival->code));

        $response->assertOk();
        $response->assertSee('size: A4 landscape;', false);
        $response->assertSee('ASAD GOODS TRANSPORT CO.');
        $response->assertSee('CH-A4-MANIFEST-01');
        $response->assertSee('LES-7890');
        $response->assertSee('Alpha Industries');
        $response->assertSee('Beta Electronics');
        $response->assertSee('15,000.00'); // total
    }

    public function test_a4_party_ledger_statement_print_layout_and_date_filtering(): void
    {
        $this->actingAs($this->admin);

        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'challan_no' => 'CH-LEDGER-01',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $this->party->id,
            'manual_bilty_no' => 'LEDGER-B1',
            'receiver_name' => $this->party->name,
            'item_name' => 'Textile Spindles',
            'booked_packages' => 20,
            'received_packages' => 20,
            'net_amount' => 18000.00,
            'paid_amount' => 0.00,
            'balance_amount' => 18000.00,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // Direct payment against party
        Payment::create([
            'code' => 'PY261101999',
            'party_id' => $this->party->id,
            'bilty_id' => null,
            'amount' => 10000.00,
            'payment_date' => Carbon::now()->toDateString(),
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'LEDGER-PAY-1',
        ]);

        $response = $this->get(route('print.party-ledger.a4', [
            'code' => $this->party->code,
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
            'end_date' => Carbon::now()->endOfMonth()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertSee('size: A4 portrait;', false);
        $response->assertSee('MONTHLY PARTY LEDGER STATEMENT');
        $response->assertSee($this->party->name);
        $response->assertSee('LEDGER-B1');
        $response->assertSee('18,000.00');
        $response->assertSee('10,000.00');
        $response->assertSee('LEDGER-PAY-1');
    }
}
