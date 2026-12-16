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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PersonaMistakesSimulationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Truck $truck;
    private Party $creditParty;
    private DeliveryStaff $activeStaff1;
    private DeliveryStaff $activeStaff2;
    private DeliveryStaff $inactiveStaff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->admin = User::factory()->create([
            'name' => 'Munshi Supervisor',
            'email' => 'munshi@demodelivery.test',
        ]);

        $this->truck = Truck::create([
            'truck_no' => 'LES-5544',
            'driver_name' => 'Tariq Mehmood',
            'driver_phone' => '0300-4455667',
            'transporter_name' => 'Asad Goods Lahore',
            'is_active' => true,
        ]);

        $this->creditParty = Party::create([
            'name' => 'Haji Kareem Cotton Mills',
            'phone' => '0300-7766554',
            'address' => 'Sargodha Road, Faisalabad',
            'is_monthly_credit' => true,
            'credit_limit' => 500000.0,
            'balance' => 0.0,
            'is_active' => true,
        ]);

        $this->activeStaff1 = DeliveryStaff::create([
            'name' => 'Rashid Ali',
            'phone' => '0312-3344556',
            'vehicle_type' => 'motorcycle',
            'is_active' => true,
        ]);

        $this->activeStaff2 = DeliveryStaff::create([
            'name' => 'Zubair Khan',
            'phone' => '0313-7788990',
            'vehicle_type' => 'suzuki_ravi',
            'is_active' => true,
        ]);

        $this->inactiveStaff = DeliveryStaff::create([
            'name' => 'Faisal Gujjar (Suspended)',
            'phone' => '0315-9988776',
            'vehicle_type' => 'motorcycle',
            'is_active' => false,
        ]);
    }

    // =========================================================================
    // PERSONA 1: "MUNSHI" / DATA ENTRY CLERK
    // Rapid typing, missing required fields, shortages, excesses, tab crash draft recovery
    // =========================================================================

    public function test_persona_1_munshi_missing_required_fields_during_finalization_fails_validation(): void
    {
        $this->actingAs($this->admin);

        // Munshi rushes and leaves header and bilty rows completely empty
        $response = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => null,
            'arrival_date' => null,
            'challan_no' => '',
            'declared_bilty_count' => null,
            'bilties' => [],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['truck_id', 'arrival_date', 'challan_no', 'declared_bilty_count', 'bilties']);

        // Munshi submits header but a bilty row with missing mandatory fields
        $partialRowResponse = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore Hub',
            'driver_name' => 'Tariq Mehmood',
            'driver_phone' => '0300-4455667',
            'challan_no' => 'LHR-CH-9981',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'manual_bilty_no' => '', // missing
                    'receiver_name' => '',   // missing
                    'item_name' => '',       // missing
                    'booked_packages' => 0,  // invalid min:1
                    'received_packages' => -1, // invalid min:0
                    'freight_amount' => '',  // missing
                    'payment_type' => 'invalid_choice', // invalid enum
                ],
            ],
        ]);

        $partialRowResponse->assertStatus(422)
            ->assertJsonValidationErrors([
                'bilties.0.manual_bilty_no',
                'bilties.0.receiver_name',
                'bilties.0.item_name',
                'bilties.0.booked_packages',
                'bilties.0.received_packages',
                'bilties.0.freight_amount',
                'bilties.0.payment_type',
            ]);
    }

    public function test_persona_1_munshi_package_shortages_are_calculated_accurately(): void
    {
        $this->actingAs($this->admin);

        // Munshi enters consignment where booked = 10 but physically received = 7
        $response = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore Hub',
            'driver_name' => $this->truck->driver_name,
            'driver_phone' => $this->truck->driver_phone,
            'challan_no' => 'CH-SHORT-101',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'manual_bilty_no' => 'MN-7701',
                    'receiver_name' => 'Suleman Cloth House',
                    'item_name' => 'Fabric Rolls',
                    'booked_packages' => 10,
                    'received_packages' => 7,
                    'freight_amount' => 3500.0,
                    'labour_amount' => 200.0,
                    'other_charges' => 50.0,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $response->assertStatus(200)
            ->assertJson(['status' => true]);

        $bilty = Bilty::where('manual_bilty_no', 'MN-7701')->firstOrFail();

        $this->assertSame(10, $bilty->booked_packages);
        $this->assertSame(7, $bilty->received_packages);
        // Shortage: booked - received = 3
        $this->assertSame(3, $bilty->shortage_packages);
        $this->assertEquals(3750.0, (float) $bilty->net_amount);
        $this->assertEquals(3750.0, (float) $bilty->balance_amount);
        $this->assertSame('unpaid', $bilty->payment_status);
    }

    public function test_persona_1_munshi_package_excesses_are_handled_cleanly_without_negative_shortage(): void
    {
        $this->actingAs($this->admin);

        // Munshi enters consignment where booked = 5 but received = 7 (extra package / bundled)
        $response = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore Hub',
            'driver_name' => $this->truck->driver_name,
            'driver_phone' => $this->truck->driver_phone,
            'challan_no' => 'CH-EXCESS-202',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'manual_bilty_no' => 'MN-7702',
                    'receiver_name' => 'Madina Machinery Store',
                    'item_name' => 'Motor Parts',
                    'booked_packages' => 5,
                    'received_packages' => 7,
                    'freight_amount' => 4500.0,
                    'labour_amount' => 0.0,
                    'other_charges' => 0.0,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $response->assertStatus(200)
            ->assertJson(['status' => true]);

        $bilty = Bilty::where('manual_bilty_no', 'MN-7702')->firstOrFail();

        $this->assertSame(5, $bilty->booked_packages);
        $this->assertSame(7, $bilty->received_packages);
        // Shortage must never be negative, clamped to 0
        $this->assertSame(0, $bilty->shortage_packages);
    }

    public function test_persona_1_munshi_mid_entry_tab_crash_draft_autosave_and_100_percent_recovery(): void
    {
        $this->actingAs($this->admin);

        // 1. Munshi fills half the manifest and debounced autosave triggers in background
        $autosaveResponse = $this->postJson(route('truck-arrivals.autosave'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore Hub',
            'driver_name' => 'Tariq Mehmood',
            'driver_phone' => '0300-4455667',
            'challan_no' => 'LHR-DRAFT-884',
            'declared_bilty_count' => 3,
            'declared_voucher_amount' => 15000.0,
            'notes' => 'Draft before accidental browser closure',
            'bilties' => [
                [
                    'manual_bilty_no' => 'DFT-001',
                    'receiver_name' => 'Ghani Traders',
                    'item_name' => 'Plastic Granules',
                    'booked_packages' => 20,
                    'received_packages' => 20,
                    'freight_amount' => 8000.0,
                    'payment_type' => 'to_pay',
                ],
                [
                    'manual_bilty_no' => 'DFT-002',
                    'receiver_name' => 'Zia Electric Store',
                    'item_name' => 'Copper Cables',
                    'booked_packages' => 15,
                    'received_packages' => 14,
                    'freight_amount' => 7000.0,
                    'payment_type' => 'paid',
                ],
            ],
        ]);

        $autosaveResponse->assertStatus(200)
            ->assertJson(['status' => true]);

        $draftCode = $autosaveResponse->json('data.code');
        $this->assertNotEmpty($draftCode);

        // Verify draft was saved in DB
        $draftArrival = TruckArrival::where('code', $draftCode)->firstOrFail();
        $this->assertSame('draft', $draftArrival->status);
        $this->assertSame('LHR-DRAFT-884', $draftArrival->challan_no);
        $this->assertCount(2, $draftArrival->bilties);

        // 2. SIMULATE BROWSER TAB CRASH: Munshi reopens browser and visits draft resume URL
        $resumeResponse = $this->get(route('truck-arrivals.draft', $draftCode));

        $resumeResponse->assertStatus(200)
            ->assertViewIs('truck-arrivals.create')
            ->assertViewHas('draft')
            ->assertSee('LHR-DRAFT-884')
            ->assertSee('DFT-001')
            ->assertSee('Ghani Traders')
            ->assertSee('Plastic Granules')
            ->assertSee('DFT-002')
            ->assertSee('Zia Electric Store');

        // 3. Munshi finalizes the draft after recovery
        $finalizeResponse = $this->postJson(route('truck-arrivals.store'), [
            'code' => $draftCode,
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore Hub',
            'driver_name' => 'Tariq Mehmood',
            'driver_phone' => '0300-4455667',
            'challan_no' => 'LHR-DRAFT-884',
            'declared_bilty_count' => 2,
            'declared_voucher_amount' => 15000.0,
            'bilties' => [
                [
                    'manual_bilty_no' => 'DFT-001',
                    'receiver_name' => 'Ghani Traders',
                    'item_name' => 'Plastic Granules',
                    'booked_packages' => 20,
                    'received_packages' => 20,
                    'freight_amount' => 8000.0,
                    'payment_type' => 'to_pay',
                ],
                [
                    'manual_bilty_no' => 'DFT-002',
                    'receiver_name' => 'Zia Electric Store',
                    'item_name' => 'Copper Cables',
                    'booked_packages' => 15,
                    'received_packages' => 14,
                    'freight_amount' => 7000.0,
                    'payment_type' => 'paid',
                ],
            ],
        ]);

        $finalizeResponse->assertStatus(200);

        $finalizedArrival = TruckArrival::where('code', $draftCode)->firstOrFail();
        $this->assertSame('finalized', $finalizedArrival->status);
        $this->assertSame(2, $finalizedArrival->actual_bilty_count);
    }

    // =========================================================================
    // PERSONA 2: DISPATCHER / GATE CLERK
    // Inactive staff assignment, empty staff array, multi-staff assignment, double-dispatching
    // =========================================================================

    public function test_persona_2_dispatcher_assigning_inactive_delivery_staff_fails_validation(): void
    {
        $this->actingAs($this->admin);

        $bilty = $this->createSampleBilty('BIL-DISP-001');

        // Dispatcher mistakenly selects an inactive / suspended delivery boy
        $response = $this->postJson(route('bilties.assign', $bilty), [
            'staff_ids' => [$this->inactiveStaff->id],
            'delivery_status' => 'assigned',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['staff_ids.0']);

        // Assert bilty remains in warehouse, assignment was not created
        $this->assertSame('in_warehouse', $bilty->fresh()->delivery_status);
        $this->assertSame(0, $bilty->deliveryAssignments()->count());
    }

    public function test_persona_2_dispatcher_assigning_empty_staff_array_fails_validation(): void
    {
        $this->actingAs($this->admin);

        $bilty = $this->createSampleBilty('BIL-DISP-002');

        // Dispatcher clicks assign without choosing any delivery boy
        $response = $this->postJson(route('bilties.assign', $bilty), [
            'staff_ids' => [],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['staff_ids']);

        $this->assertSame('in_warehouse', $bilty->fresh()->delivery_status);
    }

    public function test_persona_2_dispatcher_multi_staff_assignment_creates_pivot_records(): void
    {
        $this->actingAs($this->admin);

        $bilty = $this->createSampleBilty('BIL-DISP-003');

        // Dispatcher assigns two delivery boys together for heavy cargo
        $response = $this->postJson(route('bilties.assign', $bilty), [
            'staff_ids' => [$this->activeStaff1->id, $this->activeStaff2->id],
            'delivery_status' => 'out_for_delivery',
            'notes' => 'Heavy crate: requires 2 staff members',
        ]);

        $response->assertStatus(200)
            ->assertJson(['status' => true]);

        $bilty->refresh();
        $this->assertSame('out_for_delivery', $bilty->delivery_status);

        $assignment = $bilty->deliveryAssignments()->firstOrFail();
        $this->assertSame('dispatched', $assignment->status);
        $this->assertCount(2, $assignment->staff);
        $this->assertTrue($assignment->staff->contains($this->activeStaff1));
        $this->assertTrue($assignment->staff->contains($this->activeStaff2));
    }

    public function test_persona_2_dispatcher_double_dispatching_already_delivered_bilty_is_rejected(): void
    {
        $this->actingAs($this->admin);

        $bilty = $this->createSampleBilty('BIL-DISP-004');

        // 1. First assign and dispatch for delivery
        $this->postJson(route('bilties.assign', $bilty), [
            'staff_ids' => [$this->activeStaff1->id],
            'delivery_status' => 'out_for_delivery',
        ])->assertStatus(200);

        // 2. Mark bilty as delivered
        $this->postJson(route('bilties.deliver', $bilty))->assertStatus(200);
        $this->assertSame('delivered', $bilty->fresh()->delivery_status);

        // 3. Dispatcher mistakenly tries to re-dispatch an already delivered bilty
        $response = $this->postJson(route('bilties.assign', $bilty), [
            'staff_ids' => [$this->activeStaff2->id],
            'delivery_status' => 'out_for_delivery',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['bilty']);

        // Assert bilty remains delivered
        $this->assertSame('delivered', $bilty->fresh()->delivery_status);
    }

    // =========================================================================
    // PERSONA 3: CASHIER
    // Overpayment attempt, zero/negative payment, multi-installment sequence, paying settled bilty
    // =========================================================================

    public function test_persona_3_cashier_overpayment_attempt_fails_validation(): void
    {
        $this->actingAs($this->admin);

        // Bilty balance is Rs 3,000
        $bilty = $this->createSampleBilty('BIL-CASH-001', 3000.0);
        $this->assertEquals(3000.0, (float) $bilty->balance_amount);

        // Cashier types Rs 3,500 by mistake
        $response = $this->postJson(route('bilties.payments.store', $bilty), [
            'amount' => 3500.0,
            'payment_method' => 'cash',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);

        // Balance unchanged
        $this->assertEquals(3000.0, (float) $bilty->fresh()->balance_amount);
        $this->assertSame(0, $bilty->payments()->count());
    }

    public function test_persona_3_cashier_zero_or_negative_payment_fails_validation(): void
    {
        $this->actingAs($this->admin);

        $bilty = $this->createSampleBilty('BIL-CASH-002', 2000.0);

        // Zero payment
        $this->postJson(route('bilties.payments.store', $bilty), [
            'amount' => 0,
            'payment_method' => 'cash',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['amount']);

        // Negative payment
        $this->postJson(route('bilties.payments.store', $bilty), [
            'amount' => -250.0,
            'payment_method' => 'cash',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['amount']);
    }

    public function test_persona_3_cashier_multi_installment_payment_sequence(): void
    {
        $this->actingAs($this->admin);

        // Net Rs 5,000 consignment
        $bilty = $this->createSampleBilty('BIL-CASH-003', 5000.0);
        $this->assertEquals(5000.0, (float) $bilty->balance_amount);
        $this->assertSame('unpaid', $bilty->payment_status);

        // Installment 1: Pay Rs 1,500
        $step1 = $this->postJson(route('bilties.payments.store', $bilty), [
            'amount' => 1500.0,
            'payment_method' => 'cash',
            'delivery_staff_id' => $this->activeStaff1->id,
            'notes' => '1st Installment at delivery',
        ]);
        $step1->assertStatus(200);

        $bilty->refresh();
        $this->assertEquals(1500.0, (float) $bilty->paid_amount);
        $this->assertEquals(3500.0, (float) $bilty->balance_amount);
        $this->assertSame('partial', $bilty->payment_status);

        // Installment 2: Pay Rs 1,500
        $step2 = $this->postJson(route('bilties.payments.store', $bilty), [
            'amount' => 1500.0,
            'payment_method' => 'cash',
            'delivery_staff_id' => $this->activeStaff1->id,
            'notes' => '2nd Installment next day',
        ]);
        $step2->assertStatus(200);

        $bilty->refresh();
        $this->assertEquals(3000.0, (float) $bilty->paid_amount);
        $this->assertEquals(2000.0, (float) $bilty->balance_amount);
        $this->assertSame('partial', $bilty->payment_status);

        // Installment 3: Pay Rs 2,000 (Final Settlement)
        $step3 = $this->postJson(route('bilties.payments.store', $bilty), [
            'amount' => 2000.0,
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'MEZAN-9841',
            'notes' => 'Final payment to clear balance',
        ]);
        $step3->assertStatus(200);

        $bilty->refresh();
        $this->assertEquals(5000.0, (float) $bilty->paid_amount);
        $this->assertEquals(0.0, (float) $bilty->balance_amount);
        $this->assertSame('paid', $bilty->payment_status);

        // Verify all 3 payment records exist
        $this->assertCount(3, $bilty->payments);
    }

    public function test_persona_3_cashier_paying_already_settled_bilty_is_rejected(): void
    {
        $this->actingAs($this->admin);

        // Create a settled bilty (balance 0)
        $bilty = $this->createSampleBilty('BIL-CASH-004', 2500.0);
        $this->postJson(route('bilties.payments.store', $bilty), [
            'amount' => 2500.0,
            'payment_method' => 'cash',
        ])->assertStatus(200);

        $bilty->refresh();
        $this->assertSame('paid', $bilty->payment_status);
        $this->assertEquals(0.0, (float) $bilty->balance_amount);

        // Cashier tries to enter another payment of Rs 500 on this settled bilty
        $response = $this->postJson(route('bilties.payments.store', $bilty), [
            'amount' => 500.0,
            'payment_method' => 'cash',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    }

    // =========================================================================
    // PERSONA 4: CORPORATE CREDIT PARTY ACCOUNTANT
    // Monthly credit consignments accumulate balance, bulk payments, ledger date range
    // =========================================================================

    public function test_persona_4_credit_accountant_monthly_credit_accumulates_and_bulk_payment_reduces(): void
    {
        $this->actingAs($this->admin);

        $initialBalance = (float) $this->creditParty->balance;
        $this->assertEquals(0.0, $initialBalance);

        // 1. Munshi books 2 monthly credit consignments for this corporate party
        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->subDays(2),
            'origin_station' => 'Lahore Hub',
            'driver_name' => 'Tariq',
            'driver_phone' => '0300-1111111',
            'challan_no' => 'CH-CREDIT-77',
            'declared_bilty_count' => 2,
            'status' => 'finalized',
        ]);

        // Bilty 1: Rs 3,500 monthly credit (COD bypassed)
        $bilty1 = $arrival->bilties()->create([
            'party_id' => $this->creditParty->id,
            'manual_bilty_no' => 'CR-001',
            'receiver_name' => $this->creditParty->name,
            'sender_name' => 'Lahore Mill',
            'item_name' => 'Yarn Bags',
            'booked_packages' => 10,
            'received_packages' => 10,
            'shortage_packages' => 0,
            'freight_amount' => 3000.0,
            'labour_amount' => 500.0,
            'other_charges' => 0.0,
            'net_amount' => 3500.0,
            'paid_amount' => 0.0,
            'balance_amount' => 3500.0,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // Bilty 2: Rs 4,500 monthly credit (COD bypassed)
        $bilty2 = $arrival->bilties()->create([
            'party_id' => $this->creditParty->id,
            'manual_bilty_no' => 'CR-002',
            'receiver_name' => $this->creditParty->name,
            'sender_name' => 'Lahore Mill',
            'item_name' => 'Chemical Drums',
            'booked_packages' => 5,
            'received_packages' => 5,
            'shortage_packages' => 0,
            'freight_amount' => 4000.0,
            'labour_amount' => 500.0,
            'other_charges' => 0.0,
            'net_amount' => 4500.0,
            'paid_amount' => 0.0,
            'balance_amount' => 4500.0,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // Party balance automatically accumulated to Rs 8,000 (3500 + 4500)
        $this->assertEquals(8000.0, (float) $this->creditParty->fresh()->balance);

        // 2. Corporate accountant sends bulk settlement payment of Rs 5,000 via bank transfer
        $paymentResponse = $this->postJson(route('payments.party', $this->creditParty), [
            'amount' => 5000.0,
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'HBL-FT-788910',
            'notes' => 'Partial monthly ledger clearance',
        ]);

        $paymentResponse->assertStatus(200)
            ->assertJson(['status' => true]);

        // Party balance reduced from 8000 to 3000 (8000 - 5000)
        $this->assertEquals(3000.0, (float) $this->creditParty->fresh()->balance);

        // Verify bulk payment record has no direct bilty_id
        $partyPayment = Payment::where('party_id', $this->creditParty->id)->whereNull('bilty_id')->firstOrFail();
        $this->assertEquals(5000.0, (float) $partyPayment->amount);
        $this->assertSame('HBL-FT-788910', $partyPayment->transaction_ref);
    }

    public function test_persona_4_credit_accountant_date_range_ledger_statement_and_print(): void
    {
        $this->actingAs($this->admin);

        $startDate = Carbon::now()->subDays(7)->toDateString();
        $endDate = Carbon::now()->addDays(1)->toDateString();

        // View party ledger with date range filtering
        $response = $this->get(route('parties.show', [
            'party' => $this->creditParty,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]));

        $response->assertStatus(200)
            ->assertViewIs('parties.show')
            ->assertViewHas(['party', 'bilties', 'payments', 'totalDebit', 'totalCredit']);

        // Access A4 printable ledger statement
        $printResponse = $this->get(route('print.party-ledger.a4', $this->creditParty->code));
        $printResponse->assertStatus(200)
            ->assertSee($this->creditParty->name)
            ->assertSee($this->creditParty->code);
    }

    // =========================================================================
    // PERSONA 5: UNTRUSTED USER / ADVERSARY
    // Numeric ID probe (IDOR defense), tampered codes, XSS sanitization
    // =========================================================================

    public function test_persona_5_adversary_accessing_routes_with_numeric_ids_returns_404(): void
    {
        $this->actingAs($this->admin);

        // Probing numeric IDs on resource and code-based routes must return 404 Not Found
        $this->get('/trucks/1')->assertStatus(404);
        $this->get('/parties/1')->assertStatus(404);
        $this->get('/delivery-staff/1')->assertStatus(404);
        $this->get('/bilties/1')->assertStatus(404);
        $this->get('/truck-arrivals/1')->assertStatus(404);
    }

    public function test_persona_5_adversary_tampered_document_codes_return_404(): void
    {
        $this->actingAs($this->admin);

        // Accessing non-existent / forged document codes
        $this->get('/trucks/TR999999999')->assertStatus(404);
        $this->get('/parties/PR999999999')->assertStatus(404);
        $this->get('/truck-arrivals/TA999999999')->assertStatus(404);
        $this->get('/bilties/BL999999999')->assertStatus(404);
        $this->get('/print/bilty/a4/BL999999999')->assertStatus(404);
        $this->get('/print/manifest/a4/TA999999999')->assertStatus(404);
    }

    public function test_persona_5_adversary_xss_and_script_tags_are_escaped_safely(): void
    {
        $this->actingAs($this->admin);

        // 1. XSS probe in Universal Search
        $searchPayload = '<script>alert("xss-search")</script>';
        $searchResponse = $this->getJson(route('search', ['q' => $searchPayload]));
        $searchResponse->assertStatus(200)
            ->assertJsonStructure(['results']);

        // 2. XSS probe in Bilty creation
        $xssReceiver = '<script>alert("xss-receiver")</script>';
        $xssItem = '<img src=x onerror=alert(1)>';

        $arrivalResponse = $this->postJson(route('truck-arrivals.store'), [
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore Hub',
            'driver_name' => 'Tariq',
            'driver_phone' => '0300-1111111',
            'challan_no' => 'XSS-CHALLAN-99',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'manual_bilty_no' => 'XSS-001',
                    'receiver_name' => $xssReceiver,
                    'item_name' => $xssItem,
                    'booked_packages' => 2,
                    'received_packages' => 2,
                    'freight_amount' => 1000.0,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $arrivalResponse->assertStatus(200);

        $arrival = TruckArrival::where('challan_no', 'XSS-CHALLAN-99')->firstOrFail();

        // 3. View Manifest page and verify that script tag is NOT rendered raw
        $manifestViewResponse = $this->get(route('truck-arrivals.show', $arrival->code));
        $manifestViewResponse->assertStatus(200);

        // Blade escapes strings by default: <script> becomes &lt;script&gt;
        $manifestViewResponse->assertDontSee('<script>alert("xss-receiver")</script>', false);
        $manifestViewResponse->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    // =========================================================================
    // HELPER METHODS
    // =========================================================================

    private function createSampleBilty(string $manualNo, float $netAmount = 3000.0): Bilty
    {
        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now(),
            'origin_station' => 'Lahore Hub',
            'driver_name' => $this->truck->driver_name,
            'driver_phone' => $this->truck->driver_phone,
            'challan_no' => 'CH-' . substr(md5($manualNo), 0, 8),
            'declared_bilty_count' => 1,
            'status' => 'finalized',
        ]);

        return $arrival->bilties()->create([
            'manual_bilty_no' => $manualNo,
            'receiver_name' => 'Sample Receiver Ltd',
            'sender_name' => 'Lahore Supplier',
            'item_name' => 'Commercial Goods',
            'booked_packages' => 10,
            'received_packages' => 10,
            'shortage_packages' => 0,
            'freight_amount' => $netAmount,
            'labour_amount' => 0.0,
            'other_charges' => 0.0,
            'net_amount' => $netAmount,
            'paid_amount' => 0.0,
            'balance_amount' => $netAmount,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);
    }
}
