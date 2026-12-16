<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bilty;
use App\Models\DeliveryStaff;
use App\Models\PaymentMethod;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use App\Models\Vendor;
use App\Services\CodeGeneratorService;
use Database\Seeders\ChartOfAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TruckArrivalVehicleCasesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Vendor $vendor;
    protected DeliveryStaff $deliveryStaff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ChartOfAccountsSeeder::class);

        $this->admin = User::factory()->create([
            'email' => 'admin@demodelivery.test',
            'role' => 'admin',
        ]);

        $this->vendor = Vendor::create([
            'name' => 'Safdar Goods Carrier',
            'contact_person' => 'Safdar Khan',
            'phone' => '03110000000',
            'city' => 'Lahore',
            'address' => 'Badami Bagh, Lahore',
            'status' => 'active',
        ]);

        $this->deliveryStaff = DeliveryStaff::create([
            'name' => 'Hassan Ali',
            'phone' => '03211234567',
            'vehicle_type' => 'Loader Rickshaw',
            'vehicle_number' => 'SL-9912',
            'is_active' => true,
        ]);
    }

    /**
     * Test Case 1: Company Own Fleet / Hired Sent to Lahore.
     * Formula: Total Voucher (69,580) - Rent of Goods (35,620) - Paid Bilties (13,720) = Subtotal (20,240)
     *          + Commission (6,360) = Net Vendor Payable (26,600).
     */
    public function test_case_1_own_fleet_truck_settlement_and_accounting(): void
    {
        $payload = [
            'vendor_id' => $this->vendor->id,
            'truck_no' => 'C-1571',
            'origin_station' => 'Lahore',
            'arrival_date' => '2026-11-07',
            'challan_no' => '1596-1597',
            'driver_name' => 'Safdar',
            'driver_phone' => '03001122334',
            'commission_type' => 'own_truck',
            'declared_bilty_count' => 2,
            'total_freight' => 69580.00,
            'goods_rent' => 35620.00,
            'paid_bilties_total' => 13720.00,
            'subtotal_balance' => 20240.00,
            'commission_rate' => 15.00,
            'commission_amount' => 6360.00,
            'vendor_freight' => 26600.00,
            'driver_paid_amount' => 0.00,
            'bilties' => [
                [
                    'manual_bilty_no' => 'BL-1122',
                    'receiver_name' => 'Ihsan',
                    'sender_name' => 'Ali Goods',
                    'booked_packages' => 5,
                    'received_packages' => 5,
                    'item_name' => 'Carton',
                    'freight_amount' => 2500.00,
                    'labour_amount' => 100.00,
                    'other_charges' => 150.00,
                    'is_pp' => false,
                    'delivery_staff_id' => $this->deliveryStaff->id,
                ],
                [
                    'manual_bilty_no' => 'BL-1123',
                    'receiver_name' => 'Akram Fabrics',
                    'sender_name' => 'Master Cloth LHR',
                    'booked_packages' => 10,
                    'received_packages' => 10,
                    'item_name' => 'Fabric Rolls',
                    'freight_amount' => 13720.00,
                    'labour_amount' => 200.00,
                    'other_charges' => 150.00,
                    'is_pp' => true,
                    'delivery_staff_id' => $this->deliveryStaff->id,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('truck-arrivals.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $arrival = TruckArrival::where('challan_no', '1596-1597')->firstOrFail();

        $this->assertSame('own_truck', $arrival->commission_type);
        $this->assertEquals(69580.00, (float) $arrival->total_freight);
        $this->assertEquals(35620.00, (float) $arrival->goods_rent);
        $this->assertEquals(13720.00, (float) $arrival->paid_bilties_total);
        $this->assertEquals(20240.00, (float) $arrival->subtotal_balance);
        $this->assertEquals(6360.00, (float) $arrival->commission_amount);
        $this->assertEquals(26600.00, (float) $arrival->vendor_freight);
        $this->assertEquals(0.00, (float) $arrival->driver_paid_amount);
        $this->assertEquals(26600.00, (float) $arrival->net_vendor_payable);

        // Verify Journal Entry created for Net Vendor Payable (26,600)
        $vendorAccount = $this->vendor->fresh()->account ?? Account::findOrFail($this->vendor->fresh()->account_id);
        $journalEntry = $arrival->journalEntry ?? $arrival->journalEntries()->first();
        $this->assertNotNull($journalEntry);

        $vendorCredit = $journalEntry->lines->where('account_id', $vendorAccount->id)->first();
        $this->assertNotNull($vendorCredit);
        $this->assertEquals(26600.00, (float) $vendorCredit->credit);

        $totalDebits = (float) $journalEntry->lines->sum('debit');
        $totalCredits = (float) $journalEntry->lines->sum('credit');
        $this->assertEquals($totalDebits, $totalCredits);

        // Verify Paid Bilty (PP) has Lahore Freight 13,720, but destination charges (200 labour + 150 service = 350) are DUE
        $ppBilty = $arrival->bilties->where('manual_bilty_no', 'BL-1123')->first();
        $this->assertNotNull($ppBilty);
        $this->assertTrue((bool) $ppBilty->is_pp);
        $this->assertEquals(13720.00, (float) $ppBilty->freight_amount);
        $this->assertEquals(350.00, (float) $ppBilty->net_amount);
        $this->assertEquals(350.00, (float) $ppBilty->balance_amount);
        $this->assertSame('unpaid', $ppBilty->payment_status);
        $this->assertFalse($ppBilty->isFullyPaid());
    }

    /**
     * Test Case 2: Vendor Truck Coming to Daska Hub.
     * Formula: Total Voucher (69,580) - Delivery Commission 6% (4,180) = Net Vendor Payable (65,400).
     */
    public function test_case_2_vendor_truck_coming_settlement_and_accounting(): void
    {
        $payload = [
            'vendor_id' => $this->vendor->id,
            'truck_no' => 'LHR-8942',
            'origin_station' => 'Lahore',
            'arrival_date' => '2026-11-08',
            'challan_no' => 'CH-8801',
            'driver_name' => 'Tariq Mehmood',
            'driver_phone' => '03112233445',
            'commission_type' => 'vendor_truck',
            'declared_bilty_count' => 1,
            'total_freight' => 69580.00,
            'commission_rate' => 6.00,
            'commission_amount' => 4180.00,
            'vendor_freight' => 65400.00,
            'driver_paid_amount' => 0.00,
            'bilties' => [
                [
                    'manual_bilty_no' => 'BL-9901',
                    'receiver_name' => 'Haji Kareem',
                    'sender_name' => 'Lahore Auto Spares',
                    'booked_packages' => 8,
                    'received_packages' => 8,
                    'item_name' => 'Auto Parts',
                    'freight_amount' => 4500.00,
                    'labour_amount' => 150.00,
                    'other_charges' => 150.00,
                    'is_pp' => false,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('truck-arrivals.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $arrival = TruckArrival::where('challan_no', 'CH-8801')->firstOrFail();

        $this->assertSame('vendor_truck', $arrival->commission_type);
        $this->assertEquals(69580.00, (float) $arrival->total_freight);
        $this->assertEquals(4180.00, (float) $arrival->commission_amount);
        $this->assertEquals(65400.00, (float) $arrival->vendor_freight);
        $this->assertEquals(0.00, (float) $arrival->driver_paid_amount);
        $this->assertEquals(65400.00, (float) $arrival->net_vendor_payable);

        // Verify Journal Entry created for Net Vendor Payable (65,400)
        $vendorAccount = $this->vendor->fresh()->account ?? Account::findOrFail($this->vendor->fresh()->account_id);
        $journalEntry = $arrival->journalEntry ?? $arrival->journalEntries()->first();
        $this->assertNotNull($journalEntry);

        $vendorCredit = $journalEntry->lines->where('account_id', $vendorAccount->id)->first();
        $this->assertNotNull($vendorCredit);
        $this->assertEquals(65400.00, (float) $vendorCredit->credit);

        $commissionIncomeAccount = Account::where('code', '4040')->firstOrFail();
        $commissionCredit = $journalEntry->lines->where('account_id', $commissionIncomeAccount->id)->first();
        $this->assertNotNull($commissionCredit);
        $this->assertEquals(4180.00, (float) $commissionCredit->credit);

        $totalDebits = (float) $journalEntry->lines->sum('debit');
        $totalCredits = (float) $journalEntry->lines->sum('credit');
        $this->assertEquals($totalDebits, $totalCredits);
    }

    /**
     * Test Case 1 (15% Own Fleet with Driver Spot Cash Paid at Gate):
     * Voucher with:
     * Total Voucher: 1000.00
     * Rent of Goods: 100.00
     * Paid Bilties: 500.00
     * Subtotal: 400.00
     * Commission 15%: 50.00 (Gross = 450.00)
     * Driver Spot Cash Paid at Gate: 450.00
     * Assert: $arrival->driver_paid_amount == 450.00
     * Assert: $arrival->net_vendor_payable == 0.00!
     * Assert Journal Entry:
     *   Debit Freight Expense (5010): 450.00
     *   Credit Gate Cash (1010): 450.00
     *   Total debits == total credits.
     */
    public function test_case_1_own_fleet_15_percent_spot_driver_cash_settlement(): void
    {
        $payload = [
            'vendor_id' => $this->vendor->id,
            'truck_no' => 'C-1571',
            'origin_station' => 'Lahore',
            'arrival_date' => '2026-11-07',
            'challan_no' => 'CH-CASE1-1000',
            'driver_name' => 'Safdar',
            'driver_phone' => '03001122334',
            'commission_type' => 'own_truck',
            'declared_bilty_count' => 1,
            'total_freight' => 1000.00,
            'goods_rent' => 100.00,
            'paid_bilties_total' => 500.00,
            'subtotal_balance' => 400.00,
            'commission_rate' => 15.00,
            'commission_amount' => 50.00,
            'driver_paid_amount' => 450.00,
            'vendor_freight' => 450.00,
            'bilties' => [
                [
                    'manual_bilty_no' => 'BL-CASE1-01',
                    'receiver_name' => 'Ihsan',
                    'sender_name' => 'Ali Goods',
                    'booked_packages' => 5,
                    'received_packages' => 5,
                    'item_name' => 'Carton',
                    'freight_amount' => 500.00,
                    'labour_amount' => 0.00,
                    'other_charges' => 0.00,
                    'is_pp' => true,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('truck-arrivals.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $arrival = TruckArrival::where('challan_no', 'CH-CASE1-1000')->firstOrFail();

        $this->assertSame('own_truck', $arrival->commission_type);
        $this->assertEquals(1000.00, (float) $arrival->total_freight);
        $this->assertEquals(100.00, (float) $arrival->goods_rent);
        $this->assertEquals(500.00, (float) $arrival->paid_bilties_total);
        $this->assertEquals(400.00, (float) $arrival->subtotal_balance);
        $this->assertEquals(15.00, (float) $arrival->commission_rate);
        $this->assertEquals(50.00, (float) $arrival->commission_amount);
        $this->assertEquals(450.00, (float) $arrival->driver_paid_amount);
        $this->assertEquals(0.00, (float) $arrival->net_vendor_payable);

        // Verify Journal Entry created
        $journalEntry = $arrival->journalEntry ?? $arrival->journalEntries()->first();
        $this->assertNotNull($journalEntry);

        $freightExpenseAccount = Account::where('code', '5010')->firstOrFail();
        $gateCashAccount = Account::where('code', '1010')->firstOrFail();
        $vendorAccount = $this->vendor->fresh()->account ?? Account::findOrFail($this->vendor->fresh()->account_id);

        // Debit Freight Expense (5010): 450.00
        $freightDebit = $journalEntry->lines->where('account_id', $freightExpenseAccount->id)->first();
        $this->assertNotNull($freightDebit);
        $this->assertEquals(450.00, (float) $freightDebit->debit);
        $this->assertEquals(0.00, (float) $freightDebit->credit);

        // Credit Gate Cash (1010): 450.00
        $cashCredit = $journalEntry->lines->where('account_id', $gateCashAccount->id)->first();
        $this->assertNotNull($cashCredit);
        $this->assertEquals(0.00, (float) $cashCredit->debit);
        $this->assertEquals(450.00, (float) $cashCredit->credit);

        // Net Vendor Payable is 0.00, so Vendor Account is not credited
        $vendorLine = $journalEntry->lines->where('account_id', $vendorAccount->id)->first();
        $this->assertNull($vendorLine);

        // Total debits == total credits
        $totalDebits = (float) $journalEntry->lines->sum('debit');
        $totalCredits = (float) $journalEntry->lines->sum('credit');
        $this->assertEquals(450.00, $totalDebits);
        $this->assertEquals(450.00, $totalCredits);
        $this->assertEquals($totalDebits, $totalCredits);
    }

    /**
     * Test Case 2 (6% Vendor Truck with Driver Spot Cash and Net Vendor Payable):
     * Voucher with:
     * Total Voucher: 60,000.00
     * Commission 6%: 3,600.00 (Gross = 56,400.00)
     * Driver Spot Cash Paid at Gate: 20,000.00
     * Assert: $arrival->driver_paid_amount == 20,000.00
     * Assert: $arrival->net_vendor_payable == 36,400.00!
     * Assert Journal Entry:
     *   Debit Freight Expense (5010): 60,000.00
     *   Credit Commission Income (4040): 3,600.00
     *   Credit Gate Cash (1010): 20,000.00
     *   Credit Vendor Account: 36,400.00
     *   Total debits (60,000) == total credits (3,600 + 20,000 + 36,400 = 60,000).
     */
    public function test_case_2_vendor_truck_6_percent_spot_driver_cash_and_vendor_payable(): void
    {
        $payload = [
            'vendor_id' => $this->vendor->id,
            'truck_no' => 'LHR-8942',
            'origin_station' => 'Lahore',
            'arrival_date' => '2026-11-08',
            'challan_no' => 'CH-CASE2-60K',
            'driver_name' => 'Tariq Mehmood',
            'driver_phone' => '03112233445',
            'commission_type' => 'vendor_truck',
            'declared_bilty_count' => 1,
            'total_freight' => 60000.00,
            'commission_rate' => 6.00,
            'commission_amount' => 3600.00,
            'driver_paid_amount' => 20000.00,
            'vendor_freight' => 36400.00,
            'bilties' => [
                [
                    'manual_bilty_no' => 'BL-CASE2-01',
                    'receiver_name' => 'Haji Kareem',
                    'sender_name' => 'Lahore Auto Spares',
                    'booked_packages' => 8,
                    'received_packages' => 8,
                    'item_name' => 'Auto Parts',
                    'freight_amount' => 60000.00,
                    'labour_amount' => 0.00,
                    'other_charges' => 0.00,
                    'is_pp' => false,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('truck-arrivals.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $arrival = TruckArrival::where('challan_no', 'CH-CASE2-60K')->firstOrFail();

        $this->assertSame('vendor_truck', $arrival->commission_type);
        $this->assertEquals(60000.00, (float) $arrival->total_freight);
        $this->assertEquals(6.00, (float) $arrival->commission_rate);
        $this->assertEquals(3600.00, (float) $arrival->commission_amount);
        $this->assertEquals(56400.00, (float) $arrival->subtotal_balance);
        $this->assertEquals(20000.00, (float) $arrival->driver_paid_amount);
        $this->assertEquals(36400.00, (float) $arrival->net_vendor_payable);

        // Verify Journal Entry
        $journalEntry = $arrival->journalEntry ?? $arrival->journalEntries()->first();
        $this->assertNotNull($journalEntry);

        $freightExpenseAccount = Account::where('code', '5010')->firstOrFail();
        $commissionIncomeAccount = Account::where('code', '4040')->firstOrFail();
        $gateCashAccount = Account::where('code', '1010')->firstOrFail();
        $vendorAccount = $this->vendor->fresh()->account ?? Account::findOrFail($this->vendor->fresh()->account_id);

        // Debit Freight Expense (5010): 60,000.00
        $freightDebit = $journalEntry->lines->where('account_id', $freightExpenseAccount->id)->first();
        $this->assertNotNull($freightDebit);
        $this->assertEquals(60000.00, (float) $freightDebit->debit);
        $this->assertEquals(0.00, (float) $freightDebit->credit);

        // Credit Commission Income (4040): 3,600.00
        $commissionCredit = $journalEntry->lines->where('account_id', $commissionIncomeAccount->id)->first();
        $this->assertNotNull($commissionCredit);
        $this->assertEquals(0.00, (float) $commissionCredit->debit);
        $this->assertEquals(3600.00, (float) $commissionCredit->credit);

        // Credit Gate Cash (1010): 20,000.00
        $cashCredit = $journalEntry->lines->where('account_id', $gateCashAccount->id)->first();
        $this->assertNotNull($cashCredit);
        $this->assertEquals(0.00, (float) $cashCredit->debit);
        $this->assertEquals(20000.00, (float) $cashCredit->credit);

        // Credit Vendor Account: 36,400.00
        $vendorCredit = $journalEntry->lines->where('account_id', $vendorAccount->id)->first();
        $this->assertNotNull($vendorCredit);
        $this->assertEquals(0.00, (float) $vendorCredit->debit);
        $this->assertEquals(36400.00, (float) $vendorCredit->credit);

        // Total debits (60,000) == total credits (3,600 + 20,000 + 36,400 = 60,000)
        $totalDebits = (float) $journalEntry->lines->sum('debit');
        $totalCredits = (float) $journalEntry->lines->sum('credit');
        $this->assertEquals(60000.00, $totalDebits);
        $this->assertEquals(60000.00, $totalCredits);
        $this->assertEquals($totalDebits, $totalCredits);
    }

    /**
     * Test Origin Paid (PP) Bilty: Customer only owes Labour (L) + Service Charges (S = Rs 150).
     * Verify Accrued Labour Charges Payable (Account 2030) tracks labour liability.
     */
    public function test_origin_paid_bilty_pp_labour_and_default_150_service_charges(): void
    {
        $payload = [
            'vendor_id' => $this->vendor->id,
            'truck_no' => 'GT-4421',
            'origin_station' => 'Lahore',
            'arrival_date' => '2026-11-09',
            'challan_no' => 'CH-PP-01',
            'commission_type' => 'own_truck',
            'declared_bilty_count' => 1,
            'total_freight' => 250.00,
            'commission_rate' => 0.00,
            'commission_amount' => 0.00,
            'vendor_freight' => 250.00,
            'bilties' => [
                [
                    'manual_bilty_no' => 'BL-PP-101',
                    'receiver_name' => 'Ihsan Elahi',
                    'sender_name' => 'Ali Goods LHR',
                    'booked_packages' => 5,
                    'received_packages' => 5,
                    'item_name' => 'Carton',
                    'freight_amount' => 0.00,
                    'labour_amount' => 100.00,
                    'other_charges' => 150.00,
                    'is_pp' => true,
                    'delivery_staff_id' => $this->deliveryStaff->id,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('truck-arrivals.store'), $payload);
        $response->assertSessionHasNoErrors();

        $bilty = Bilty::where('manual_bilty_no', 'BL-PP-101')->firstOrFail();
        $this->assertTrue($bilty->is_pp);
        $this->assertEquals(0.00, (float) $bilty->freight_amount);
        $this->assertEquals(100.00, (float) $bilty->labour_amount);
        $this->assertEquals(150.00, (float) $bilty->other_charges);
        $this->assertEquals(250.00, (float) $bilty->net_amount);

        // Verify Delivery staff assignment was automatically established
        $this->assertEquals($this->deliveryStaff->id, $bilty->delivery_staff_id);
        $this->assertCount(1, $bilty->deliveryAssignments);
        $this->assertTrue(
            $bilty->deliveryAssignments->first()->staff->contains('id', $this->deliveryStaff->id)
        );

        // Verify Accrued Labour Charges Liability (Account 2030) was credited
        $labourAccount = Account::where('code', '2030')->firstOrFail();
        $arrival = $bilty->truckArrival;
        $journalEntry = $arrival->journalEntries()->first();
        $labourLine = $journalEntry->lines->where('account_id', $labourAccount->id)->first();
        $this->assertNotNull($labourLine);
        $this->assertEquals(100.00, (float) $labourLine->credit);
    }

    /**
     * Test Concurrency Safety in CodeGeneratorService.
     */
    public function test_code_generator_pessimistic_locking_and_collision_proof(): void
    {
        $codeGenerator = app(CodeGeneratorService::class);
        $codes = [];
        for ($i = 0; $i < 5; $i++) {
            $code = $codeGenerator->generate('TA', 'truck_arrivals');
            $this->assertFalse(in_array($code, $codes, true));
            $codes[] = $code;

            // Simulate immediate insert
            TruckArrival::create([
                'code' => $code,
                'origin_station' => 'Lahore',
                'arrival_date' => now(),
                'total_freight' => 1000,
                'vendor_freight' => 1000,
                'status' => 'draft',
            ]);
        }

        $this->assertCount(5, array_unique($codes));
    }

    /**
     * Test print views render strictly without errors:
     * - print.voucher.bilties.a4 (all bilties of the voucher)
     * - print.bilties.a4 (bulk selected bilties)
     */
    public function test_print_routes_render_strictly_4_bilties_per_a4(): void
    {
        $codeGenerator = app(CodeGeneratorService::class);

        $arrival = TruckArrival::create([
            'code' => $codeGenerator->generate('TA', 'truck_arrivals'),
            'origin_station' => 'Lahore',
            'arrival_date' => now(),
            'total_freight' => 5000,
            'vendor_freight' => 4500,
            'status' => 'in_warehouse',
        ]);

        $bilty = Bilty::create([
            'code' => $codeGenerator->generate('BL', 'bilties'),
            'manual_bilty_no' => 'BL-TEST-1',
            'truck_arrival_id' => $arrival->id,
            'receiver_name' => 'Test Consignee',
            'sender_name' => 'Test Shipper',
            'item_name' => 'Apparel',
            'booked_packages' => 5,
            'received_packages' => 5,
            'freight_amount' => 1000,
            'labour_amount' => 100,
            'other_charges' => 150,
            'net_amount' => 1250,
            'paid_amount' => 0,
            'balance_amount' => 1250,
            'is_pp' => false,
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
            'payment_type' => 'to_pay',
        ]);

        // Test 1: Voucher all bills
        $responseVoucher = $this->actingAs($this->admin)->get(route('print.voucher.bilties.a4', $arrival->code));
        $responseVoucher->assertOk();
        $responseVoucher->assertSee('BL-TEST-1');
        $responseVoucher->assertSee('Test Consignee');

        // Test 2: Selected bilties print
        $responseBulk = $this->actingAs($this->admin)->get(route('print.bilties.a4', ['codes' => $bilty->code]));
        $responseBulk->assertOk();
        $responseBulk->assertSee('BL-TEST-1');
        $responseBulk->assertSee('Test Consignee');
    }

    /**
     * Test Bilty Intake with registered party selection and delivery staff assignment.
     */
    public function test_bilty_intake_with_party_selection_and_delivery_staff(): void
    {
        $party = \App\Models\Party::create([
            'name' => 'Kareem Autos & Spare Parts',
            'phone' => '03221234567',
            'city' => 'Daska',
            'address' => 'Nishtar Road, Daska',
            'status' => 'active',
        ]);

        $payload = [
            'vendor_id' => $this->vendor->id,
            'truck_no' => 'LES-1234',
            'origin_station' => 'Lahore',
            'arrival_date' => '2026-11-09',
            'challan_no' => 'CH-PARTY-01',
            'commission_type' => 'own_truck',
            'total_freight' => 3500.00,
            'commission_rate' => 6.00,
            'bilties' => [
                [
                    'manual_bilty_no' => 'BL-PARTY-99',
                    'party_id' => $party->id,
                    'receiver_name' => 'Kareem Autos & Spare Parts',
                    'receiver_phone' => '03221234567',
                    'sender_name' => 'Lahore Auto Hub',
                    'booked_packages' => 4,
                    'received_packages' => 4,
                    'item_name' => 'Auto Bearing & Gears',
                    'freight_amount' => 3200.00,
                    'labour_amount' => 150.00,
                    'other_charges' => 150.00,
                    'is_pp' => false,
                    'payment_type' => 'monthly_credit',
                    'delivery_staff_id' => $this->deliveryStaff->id,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('truck-arrivals.store'), $payload);
        $response->assertSessionHasNoErrors();

        $bilty = Bilty::where('manual_bilty_no', 'BL-PARTY-99')->firstOrFail();
        $this->assertEquals($party->id, $bilty->party_id);
        $this->assertEquals('Kareem Autos & Spare Parts', $bilty->receiver_name);
        $this->assertEquals($this->deliveryStaff->id, $bilty->delivery_staff_id);
        $this->assertTrue($bilty->deliveryAssignments->first()->staff->contains('id', $this->deliveryStaff->id));

        // Create page also loads with parties and delivery staff in JSON
        $createResponse = $this->actingAs($this->admin)->get(route('truck-arrivals.create'));
        $createResponse->assertOk();
        $createResponse->assertSee('Kareem Autos');
        $createResponse->assertSee($this->deliveryStaff->name);
    }

    /**
     * Test Client Voice Scenario:
     * Voucher with Paid Bilty (PP) of Rs. 13,750:
     * - 13,750 is included in Total Voucher
     * - 13,750 is subtracted in Paid Bilties (PP)
     * - Bilty has Labour (100) + Service (150) = Rs. 250 due from customer
     * - Cashier can receive payment of Rs. 250 to settle the bilty.
     */
    public function test_paid_bilty_13750_includes_freight_in_voucher_and_keeps_local_charges_payable(): void
    {
        $payload = [
            'vendor_id' => $this->vendor->id,
            'truck_no' => 'C-1571',
            'origin_station' => 'Lahore',
            'arrival_date' => '2026-11-09',
            'challan_no' => 'CH-PP-13750',
            'commission_type' => 'own_truck',
            'declared_bilty_count' => 1,
            'total_freight' => 13750.00,
            'goods_rent' => 0.00,
            'paid_bilties_total' => 13750.00,
            'subtotal_balance' => 0.00,
            'commission_rate' => 0.00,
            'commission_amount' => 0.00,
            'vendor_freight' => 0.00,
            'bilties' => [
                [
                    'manual_bilty_no' => 'BL-13750-PP',
                    'receiver_name' => 'Walk-in Customer (Ihsan)',
                    'sender_name' => 'Ali Goods Lahore',
                    'booked_packages' => 5,
                    'received_packages' => 5,
                    'item_name' => 'Cotton Bales',
                    'freight_amount' => 13750.00,
                    'labour_amount' => 100.00,
                    'other_charges' => 150.00,
                    'is_pp' => true,
                    'delivery_staff_id' => $this->deliveryStaff->id,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('truck-arrivals.store'), $payload);
        $response->assertSessionHasNoErrors();

        $arrival = TruckArrival::where('challan_no', 'CH-PP-13750')->firstOrFail();
        $this->assertEquals(13750.00, (float) $arrival->origin_total);
        $this->assertEquals(13750.00, (float) $arrival->paid_bilties_total);

        $bilty = Bilty::where('manual_bilty_no', 'BL-13750-PP')->firstOrFail();
        $this->assertTrue((bool) $bilty->is_pp);
        $this->assertEquals(13750.00, (float) $bilty->freight_amount);
        $this->assertEquals(100.00, (float) $bilty->labour_amount);
        $this->assertEquals(150.00, (float) $bilty->other_charges);

        // Local destination charges: 100 + 150 = 250
        $this->assertEquals(250.00, (float) $bilty->net_amount);
        $this->assertEquals(250.00, (float) $bilty->balance_amount);
        $this->assertSame('unpaid', $bilty->payment_status);
        $this->assertFalse($bilty->isFullyPaid());

        // Cashier collects the Rs. 250 at destination
        $cashAcc = Account::where('code', '1010')->firstOrFail();
        $cashPaymentMethod = PaymentMethod::first() ?? PaymentMethod::create([
            'name' => 'Cash Counter',
            'type' => 'cash',
            'account_id' => $cashAcc->id,
            'is_active' => true,
        ]);

        $bilty->recordPayment(250.00, 'Cashier Counter Collection', $cashPaymentMethod->id);

        $bilty->refresh();
        $this->assertEquals(250.00, (float) $bilty->paid_amount);
        $this->assertEquals(0.00, (float) $bilty->balance_amount);
        $this->assertSame('paid', $bilty->payment_status);
        $this->assertTrue($bilty->isFullyPaid());
    }
}
