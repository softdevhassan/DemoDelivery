<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bilty;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryStaff;
use App\Models\JournalEntry;
use App\Models\Party;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPayment;
use App\Services\AccountingService;
use Database\Seeders\ChartOfAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EndToEndFinancialWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected PaymentMethod $cashMethod;
    protected AccountingService $accountingService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ChartOfAccountsSeeder::class);

        $this->admin = User::factory()->create([
            'email' => 'admin@demodelivery.test',
            'role' => 'admin',
        ]);

        $this->cashMethod = PaymentMethod::where('code', 'PM-CASH')->firstOrFail();
        $this->accountingService = app(AccountingService::class);
    }

    /**
     * Scenario 1:
     * Vendor truck arrival with Total Freight = 10,000, Commission = 6% (600),
     * Gross Payable = 9,400, Driver Spot Cash = 4,000.
     * Assert initial net vendor payable = 5,400.
     */
    public function test_voucher_case_2_intake_financial_calculations(): void
    {
        $vendor = Vendor::create([
            'name' => 'Faisalabad Cargo Link',
            'contact_person' => 'Chaudhry Akram',
            'phone' => '03001122334',
            'city' => 'Faisalabad',
            'is_active' => true,
        ]);
        $this->accountingService->ensureAccountForVendor($vendor);

        $truck = Truck::create([
            'truck_no' => 'FSD-5522',
            'driver_name' => 'Mohammad Asif',
            'driver_phone' => '03215566778',
            'is_active' => true,
        ]);

        $sender = Party::create([
            'name' => 'Chenab Textile Mills',
            'phone' => '03007788990',
            'is_active' => true,
        ]);

        $receiver = Party::create([
            'name' => 'Daska Garment Wholesalers',
            'phone' => '03008899001',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->post(route('truck-arrivals.store'), [
            'vendor_id' => $vendor->id,
            'truck_id' => $truck->id,
            'truck_no' => $truck->truck_no,
            'challan_no' => 'CH-FSD-1001',
            'origin_station' => 'Faisalabad',
            'arrival_date' => now()->toDateString(),
            'driver_name' => 'Mohammad Asif',
            'driver_phone' => '03215566778',
            'case_type' => 'vendor_truck',
            'commission_type' => 'vendor_truck',
            'commission_rate' => 6.00,
            'commission_amount' => 600.00,
            'total_freight' => 10000.00,
            'driver_paid_amount' => 4000.00,
            'payment_method_id' => $this->cashMethod->id,
            'declared_bilty_count' => 1,
            'status' => 'finalized',
            'bilties' => [
                [
                    'manual_bilty_no' => 'FSD-901',
                    'sender_name' => $sender->name,
                    'receiver_name' => $receiver->name,
                    'receiver_phone' => $receiver->phone,
                    'item_name' => 'Yarn Rolls',
                    'booked_packages' => 20,
                    'received_packages' => 20,
                    'weight' => '1200',
                    'freight_amount' => 10000.00,
                    'labour_amount' => 0.00,
                    'other_charges' => 0.00,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $arrival = TruckArrival::latest('id')->firstOrFail();
        $this->assertEquals('finalized', $arrival->status);
        $this->assertEquals('vendor_truck', $arrival->commission_type);
        $this->assertEquals(600.00, (float) $arrival->commission_amount);
        $this->assertEquals(9400.00, (float) $arrival->subtotal_balance);
        $this->assertEquals(4000.00, (float) $arrival->driver_paid_amount);
        $this->assertEquals(5400.00, (float) $arrival->net_vendor_payable);

        // Verify balanced double-entry journal entry was posted
        $this->assertNotNull($arrival->journal_entry_id);
        $journalEntry = $arrival->journalEntry;
        $this->assertNotNull($journalEntry);
        $this->assertTrue($journalEntry->isBalanced());

        $vendorAccount = $vendor->account->fresh();
        $this->assertEquals(5400.00, (float) $vendorAccount->current_balance);
    }

    /**
     * Scenario 2:
     * Create bilty with delivery status `in_warehouse`.
     * Post to delivery assignment endpoint with staff_id.
     * Assert bilty delivery status becomes `out_for_delivery` and delivery assignment record is created.
     */
    public function test_bilty_inline_assignment_to_delivery_staff_auto_transitions_status(): void
    {
        $arrival = TruckArrival::create([
            'code' => 'TA261100010',
            'truck_no' => 'LHR-4433',
            'challan_no' => 'CH-8821',
            'origin_station' => 'Lahore',
            'arrival_date' => now()->toDateString(),
            'status' => 'finalized',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
        ]);

        $bilty = Bilty::create([
            'code' => 'BL261100010',
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'MN-5501',
            'receiver_name' => 'Sialkot Surgical Emporium',
            'receiver_phone' => '03001239876',
            'item_name' => 'Surgical Steel Raw Bars',
            'booked_packages' => 10,
            'received_packages' => 10,
            'freight_amount' => 5000.00,
            'net_amount' => 5000.00,
            'balance_amount' => 5000.00,
            'paid_amount' => 0.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $staff = DeliveryStaff::create([
            'name' => 'Zubair Shah',
            'phone' => '03110000000',
            'is_active' => true,
        ]);

        $this->assertEquals('in_warehouse', $bilty->delivery_status);

        $response = $this->actingAs($this->admin)->post(route('delivery-assignments.store', $bilty), [
            'staff_id' => $staff->id,
            'staff_ids' => [$staff->id],
            'delivery_status' => 'out_for_delivery',
            'notes' => 'Urgent morning dispatch',
        ]);

        $response->assertSessionHasNoErrors();

        $bilty->refresh();
        $this->assertEquals('out_for_delivery', $bilty->delivery_status);

        $assignment = DeliveryAssignment::where('bilty_id', $bilty->id)->first();
        $this->assertNotNull($assignment);
        $this->assertTrue($assignment->staff->contains('id', $staff->id));
    }

    /**
     * Scenario 3:
     * Create bilty with net_amount = 5,000, balance_amount = 5,000.
     * Attempt to pay 50,000.
     * Assert request is rejected with validation error (HTTP 422 or session error) stating amount cannot exceed balance.
     */
    public function test_payment_boundary_validation_strictly_rejects_overpayment(): void
    {
        $arrival = TruckArrival::create([
            'code' => 'TA261100020',
            'truck_no' => 'GRW-1122',
            'challan_no' => 'CH-9933',
            'origin_station' => 'Gujranwala',
            'arrival_date' => now()->toDateString(),
            'status' => 'finalized',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
        ]);

        $bilty = Bilty::create([
            'code' => 'BL261100020',
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'MN-5502',
            'receiver_name' => 'Daska Electric Store',
            'receiver_phone' => '03001122998',
            'item_name' => 'Copper Wiring',
            'booked_packages' => 5,
            'received_packages' => 5,
            'freight_amount' => 5000.00,
            'net_amount' => 5000.00,
            'balance_amount' => 5000.00,
            'paid_amount' => 0.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // 1. Web session submission
        $webResponse = $this->actingAs($this->admin)->post(route('payments.store', $bilty), [
            'amount' => 50000.00,
            'payment_method' => 'cash',
        ]);

        $webResponse->assertSessionHasErrors(['amount']);

        // 2. JSON API submission
        $jsonResponse = $this->actingAs($this->admin)->postJson(route('payments.store', $bilty), [
            'amount' => 50000.00,
            'payment_method' => 'cash',
        ]);

        $jsonResponse->assertStatus(422);
        $jsonResponse->assertJsonValidationErrors(['amount']);
        $errorMessage = $jsonResponse->json('errors.amount.0');
        $this->assertStringContainsString('cannot exceed', $errorMessage);

        // Ensure no financial mutation occurred
        $bilty->refresh();
        $this->assertEquals(5000.00, (float) $bilty->balance_amount);
        $this->assertEquals(0.00, (float) $bilty->paid_amount);
        $this->assertEquals('unpaid', $bilty->payment_status);
        $this->assertDatabaseMissing('payments', ['bilty_id' => $bilty->id]);
    }

    /**
     * Scenario 4:
     * Pay 2,000 on 5,000 bilty.
     * Assert paid_amount = 2,000, balance_amount = 3,000, payment_status = `partial`.
     * Assert journal entry created: Cash Counter (1010) debited by 2,000, Party account credited by 2,000.
     * Pay remaining 3,000.
     * Assert balance_amount = 0.00, payment_status = `paid`.
     */
    public function test_valid_partial_and_full_payment_collection_updates_cash_counter_and_party_balance(): void
    {
        $party = Party::create([
            'name' => 'Daska Hardware Superstore',
            'phone' => '03214455667',
            'city' => 'Daska',
            'is_active' => true,
        ]);
        $partyAccount = $this->accountingService->ensureAccountForParty($party);
        $cashCounterAccount = Account::where('code', '1010')->firstOrFail();

        $arrival = TruckArrival::create([
            'code' => 'TA261100030',
            'truck_no' => 'KHI-7788',
            'challan_no' => 'CH-1100',
            'origin_station' => 'Karachi',
            'arrival_date' => now()->toDateString(),
            'status' => 'finalized',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
        ]);

        $bilty = Bilty::create([
            'code' => 'BL261100030',
            'truck_arrival_id' => $arrival->id,
            'party_id' => $party->id,
            'manual_bilty_no' => 'MN-5503',
            'receiver_name' => $party->name,
            'receiver_phone' => $party->phone,
            'item_name' => 'Steel Hinges Boxes',
            'booked_packages' => 8,
            'received_packages' => 8,
            'freight_amount' => 5000.00,
            'net_amount' => 5000.00,
            'balance_amount' => 5000.00,
            'paid_amount' => 0.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // Step 1: Pay partial Rs 2,000
        $res1 = $this->actingAs($this->admin)->post(route('payments.store', $bilty), [
            'amount' => 2000.00,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
            'notes' => 'First partial installment',
        ]);
        $res1->assertSessionHasNoErrors();

        $bilty->refresh();
        $this->assertEquals(2000.00, (float) $bilty->paid_amount);
        $this->assertEquals(3000.00, (float) $bilty->balance_amount);
        $this->assertEquals('partial', $bilty->payment_status);

        // Verify Journal Entry for the 2,000 partial payment
        $firstPayment = Payment::where('bilty_id', $bilty->id)->firstOrFail();
        $journalEntry = JournalEntry::where('reference_type', 'Customer Payment')
            ->where('reference_id', $firstPayment->id)
            ->with('lines')
            ->firstOrFail();

        $this->assertTrue($journalEntry->isBalanced());

        $cashLine = $journalEntry->lines->firstWhere('account_id', $cashCounterAccount->id);
        $this->assertNotNull($cashLine, 'Cash Counter (1010) line must exist.');
        $this->assertEquals(2000.00, (float) $cashLine->debit);
        $this->assertEquals(0.00, (float) $cashLine->credit);

        $partyLine = $journalEntry->lines->firstWhere('account_id', $partyAccount->id);
        $this->assertNotNull($partyLine, 'Party Account line must exist.');
        $this->assertEquals(0.00, (float) $partyLine->debit);
        $this->assertEquals(2000.00, (float) $partyLine->credit);

        // Step 2: Pay remaining Rs 3,000
        $res2 = $this->actingAs($this->admin)->post(route('payments.store', $bilty), [
            'amount' => 3000.00,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
            'notes' => 'Final settlement installment',
        ]);
        $res2->assertSessionHasNoErrors();

        $bilty->refresh();
        $this->assertEquals(5000.00, (float) $bilty->paid_amount);
        $this->assertEquals(0.00, (float) $bilty->balance_amount);
        $this->assertEquals('paid', $bilty->payment_status);
    }

    /**
     * Scenario 5:
     * Party has existing balance from prior transaction.
     * Book new bilty.
     * Call single bilty print route.
     * Assert response contains previous balance and total balance due.
     */
    public function test_single_bilty_print_displays_party_previous_balance_and_net_total_due(): void
    {
        $party = Party::create([
            'name' => 'Gujranwala Pipe Industries',
            'phone' => '03001234455',
            'city' => 'Gujranwala',
            'is_monthly_credit' => true,
            'is_active' => true,
        ]);
        $this->accountingService->ensureAccountForParty($party);

        $arrival = TruckArrival::create([
            'code' => 'TA261100040',
            'truck_no' => 'GT-9090',
            'challan_no' => 'CH-4455',
            'origin_station' => 'Lahore',
            'arrival_date' => now()->toDateString(),
            'status' => 'finalized',
            'declared_bilty_count' => 2,
            'actual_bilty_count' => 2,
        ]);

        // Prior bilty with outstanding balance of Rs 5,000
        Bilty::create([
            'code' => 'BL261100041',
            'truck_arrival_id' => $arrival->id,
            'party_id' => $party->id,
            'manual_bilty_no' => 'MN-PRIOR-01',
            'receiver_name' => $party->name,
            'receiver_phone' => $party->phone,
            'item_name' => 'PVC Fitting Sacks',
            'booked_packages' => 15,
            'received_packages' => 15,
            'freight_amount' => 5000.00,
            'net_amount' => 5000.00,
            'balance_amount' => 5000.00,
            'paid_amount' => 0.00,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);
        $party->recalculateBalance();
        $this->assertEquals(5000.00, (float) $party->balance);

        // New bilty of Rs 3,000
        $newBilty = Bilty::create([
            'code' => 'BL261100042',
            'truck_arrival_id' => $arrival->id,
            'party_id' => $party->id,
            'manual_bilty_no' => 'MN-NEW-02',
            'receiver_name' => $party->name,
            'receiver_phone' => $party->phone,
            'item_name' => 'Heavy Duty Couplings',
            'booked_packages' => 8,
            'received_packages' => 8,
            'freight_amount' => 3000.00,
            'net_amount' => 3000.00,
            'balance_amount' => 3000.00,
            'paid_amount' => 0.00,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);
        $party->recalculateBalance();
        $this->assertEquals(8000.00, (float) $party->balance);

        // Print single bilty
        $response = $this->actingAs($this->admin)->get(route('print.bilty.a4', $newBilty->code));

        $response->assertOk();
        $response->assertSee('Previous Ledger Balance:');
        $response->assertSee('5,000.00');
        $response->assertSee('TOTAL BALANCE DUE:');
        $response->assertSee('8,000.00');
    }

    /**
     * Scenario 6:
     * Record vendor payment of remaining 5,400 against the vendor/voucher.
     * View voucher show page.
     * Assert net vendor payable = 0.00 and status reflects Settled.
     */
    public function test_vendor_payout_settles_voucher_payable_and_updates_status(): void
    {
        $vendor = Vendor::create([
            'name' => 'Khyber Freight Carriers',
            'contact_person' => 'Khan Mohammad',
            'phone' => '03339988776',
            'city' => 'Peshawar',
            'is_active' => true,
        ]);
        $this->accountingService->ensureAccountForVendor($vendor);

        $truck = Truck::create([
            'truck_no' => 'PE-1199',
            'driver_name' => 'Sher Khan',
            'driver_phone' => '03331122445',
            'is_active' => true,
        ]);

        // Create Case 2 voucher: 10,000 Freight, 6% Commission (600), 4,000 Driver spot cash paid -> 5,400 net payable
        $this->actingAs($this->admin)->post(route('truck-arrivals.store'), [
            'vendor_id' => $vendor->id,
            'truck_id' => $truck->id,
            'truck_no' => $truck->truck_no,
            'challan_no' => 'CH-KHY-7711',
            'origin_station' => 'Peshawar',
            'arrival_date' => now()->toDateString(),
            'driver_name' => 'Sher Khan',
            'driver_phone' => '03331122445',
            'case_type' => 'vendor_truck',
            'commission_type' => 'vendor_truck',
            'commission_rate' => 6.00,
            'commission_amount' => 600.00,
            'total_freight' => 10000.00,
            'driver_paid_amount' => 4000.00,
            'payment_method_id' => $this->cashMethod->id,
            'declared_bilty_count' => 1,
            'status' => 'finalized',
            'bilties' => [
                [
                    'manual_bilty_no' => 'KHY-501',
                    'sender_name' => 'Peshawar Dry Fruit House',
                    'receiver_name' => 'Daska Wholesale Mart',
                    'receiver_phone' => '03001235566',
                    'item_name' => 'Walnut Bags',
                    'booked_packages' => 25,
                    'received_packages' => 25,
                    'weight' => '1500',
                    'freight_amount' => 10000.00,
                    'labour_amount' => 0.00,
                    'other_charges' => 0.00,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $arrival = TruckArrival::latest('id')->firstOrFail();
        $this->assertEquals(5400.00, (float) $arrival->net_vendor_payable);

        // Record vendor payout of the remaining 5,400
        $payoutResponse = $this->actingAs($this->admin)->post(route('vendors.payments.store'), [
            'vendor_id' => $vendor->id,
            'truck_arrival_id' => $arrival->id,
            'payment_account_id' => $this->cashMethod->account_id,
            'amount' => 5400.00,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'notes' => 'Full and final payout for voucher ' . $arrival->challan_no,
        ]);
        $payoutResponse->assertSessionHasNoErrors();

        // View voucher show page
        $showResponse = $this->actingAs($this->admin)->get(route('truck-arrivals.show', $arrival->code));
        $showResponse->assertOk();
        $showResponse->assertSee('SETTLED');
        $showResponse->assertSee('Rs 0.00');

        $vendorAccount = $vendor->account->fresh();
        $this->assertEquals(0.00, (float) $vendorAccount->current_balance);
    }

    /**
     * Scenario 7:
     * Run TrialBalance calculation via AccountingService.
     * Assert total debits equal total credits, difference strictly equals 0.00.
     */
    public function test_double_entry_integrity_trial_balance_difference_is_zero(): void
    {
        // 1. Setup entities
        $vendor = Vendor::create([
            'name' => 'Rawalpindi Transit Logistics',
            'city' => 'Rawalpindi',
            'is_active' => true,
        ]);
        $vendorAccount = $this->accountingService->ensureAccountForVendor($vendor);

        $truck = Truck::create([
            'truck_no' => 'RWP-9009',
            'driver_name' => 'Jamil Driver',
            'is_active' => true,
        ]);

        $party = Party::create([
            'name' => 'Al-Hasan Machinery Mart',
            'phone' => '03001237788',
            'city' => 'Daska',
            'is_active' => true,
        ]);
        $partyAccount = $this->accountingService->ensureAccountForParty($party);

        // 2. Voucher Intake: 10,000 Freight, 6% Commission (600), 4,000 Driver Paid -> 5,400 Vendor Payable
        $this->actingAs($this->admin)->post(route('truck-arrivals.store'), [
            'vendor_id' => $vendor->id,
            'truck_id' => $truck->id,
            'truck_no' => $truck->truck_no,
            'challan_no' => 'CH-RWP-3322',
            'origin_station' => 'Rawalpindi',
            'arrival_date' => now()->toDateString(),
            'driver_name' => 'Jamil Driver',
            'driver_phone' => '03009988112',
            'case_type' => 'vendor_truck',
            'commission_type' => 'vendor_truck',
            'commission_rate' => 6.00,
            'commission_amount' => 600.00,
            'total_freight' => 10000.00,
            'driver_paid_amount' => 4000.00,
            'payment_method_id' => $this->cashMethod->id,
            'declared_bilty_count' => 1,
            'status' => 'finalized',
            'bilties' => [
                [
                    'party_id' => $party->id,
                    'manual_bilty_no' => 'RWP-001',
                    'sender_name' => 'Pindi Machine Tools',
                    'receiver_name' => $party->name,
                    'receiver_phone' => $party->phone,
                    'item_name' => 'Lathe Accessories',
                    'booked_packages' => 10,
                    'received_packages' => 10,
                    'weight' => '800',
                    'freight_amount' => 10000.00,
                    'labour_amount' => 0.00,
                    'other_charges' => 0.00,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $arrival = TruckArrival::latest('id')->firstOrFail();
        $bilty = $arrival->bilties()->firstOrFail();

        // 3. Customer partial & full payment
        $this->actingAs($this->admin)->post(route('payments.store', $bilty), [
            'amount' => 4000.00,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
        ]);

        $this->actingAs($this->admin)->post(route('payments.store', $bilty), [
            'amount' => 6000.00,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
        ]);

        // 4. Vendor Payout
        $this->actingAs($this->admin)->post(route('vendors.payments.store'), [
            'vendor_id' => $vendor->id,
            'truck_arrival_id' => $arrival->id,
            'payment_account_id' => $this->cashMethod->account_id,
            'amount' => 5400.00,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        // 5. Run Trial Balance Calculation
        $trialBalance = $this->accountingService->getTrialBalance(Carbon::today());

        $this->assertTrue($trialBalance['is_balanced'], 'Trial Balance must be strictly balanced.');
        $this->assertGreaterThan(0.00, $trialBalance['total_debit'], 'Total debit should be non-zero.');
        $this->assertEquals($trialBalance['total_debit'], $trialBalance['total_credit'], 'Total Debits must equal Total Credits.');
        $this->assertEquals(0.00, (float) $trialBalance['difference'], 'Difference must be strictly 0.00.');
    }
}
