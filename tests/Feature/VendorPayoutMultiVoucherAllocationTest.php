<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bilty;
use App\Models\Party;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorPayoutMultiVoucherAllocationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Account $cashAccount;
    protected Account $vendorLiabilityAccount;
    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->cashAccount = Account::create([
            'code' => '1010',
            'name' => 'Cash Counter',
            'type' => 'asset',
            'sub_type' => 'cash',
            'current_balance' => 200000.00,
            'is_active' => true,
        ]);

        $this->vendor = Vendor::create([
            'code' => 'VN001',
            'name' => 'Bhatti Goods Lahore',
            'phone' => '03000000000',
            'city' => 'Lahore',
            'balance' => 0.00,
            'is_active' => true,
        ]);

        $this->vendorLiabilityAccount = Account::create([
            'code' => '2010-' . $this->vendor->code,
            'name' => 'Vendor: ' . $this->vendor->name,
            'type' => 'liability',
            'sub_type' => 'vendor',
            'current_balance' => 0.00,
            'is_active' => true,
        ]);

        $this->vendor->update(['account_id' => $this->vendorLiabilityAccount->id]);
    }

    public function test_multi_voucher_fifo_allocation_across_three_vouchers(): void
    {
        // 1. Create 3 vouchers of 33,000 each (Total 99,000)
        $v1 = TruckArrival::create([
            'vendor_id' => $this->vendor->id,
            'case_type' => 'vendor_truck',
            'arrival_date' => now()->subDays(3)->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-101',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'total_freight_amount' => 33000.00,
            'net_vendor_payable' => 33000.00,
            'driver_paid_amount' => 0.00,
            'status' => 'unpaid',
        ]);

        $v2 = TruckArrival::create([
            'vendor_id' => $this->vendor->id,
            'case_type' => 'vendor_truck',
            'arrival_date' => now()->subDays(2)->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-102',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'total_freight_amount' => 33000.00,
            'net_vendor_payable' => 33000.00,
            'driver_paid_amount' => 0.00,
            'status' => 'unpaid',
        ]);

        $v3 = TruckArrival::create([
            'vendor_id' => $this->vendor->id,
            'case_type' => 'vendor_truck',
            'arrival_date' => now()->subDays(1)->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-103',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'total_freight_amount' => 33000.00,
            'net_vendor_payable' => 33000.00,
            'driver_paid_amount' => 0.00,
            'status' => 'unpaid',
        ]);

        // 2. Query unpaid vouchers endpoint
        $response = $this->actingAs($this->adminUser)->getJson(route('vendors.unpaid-vouchers', $this->vendor->id));
        $response->assertOk();
        $response->assertJsonCount(3, 'vouchers');

        // 3. Post a vendor payout of 80,000 across the 3 vouchers
        $payoutResponse = $this->actingAs($this->adminUser)->post(route('vendors.payments.store'), [
            'vendor_id' => $this->vendor->id,
            'selected_arrival_ids' => [$v1->id, $v2->id, $v3->id],
            'payment_account_id' => $this->cashAccount->id,
            'amount' => 80000.00,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'Cash',
            'notes' => 'Testing 80k settlement across 3x33k vouchers',
        ]);

        $payoutResponse->assertSessionHas('success');

        // 4. Verify Voucher 1: Received 33,000 -> Remaining 0 -> PAID
        $v1->refresh();
        $this->assertEquals(0.00, $v1->remaining_balance);
        $this->assertEquals('paid', $v1->status);
        $this->assertEquals(33000.00, $v1->vendorPayments()->sum('amount'));

        // 5. Verify Voucher 2: Received 33,000 -> Remaining 0 -> PAID
        $v2->refresh();
        $this->assertEquals(0.00, $v2->remaining_balance);
        $this->assertEquals('paid', $v2->status);
        $this->assertEquals(33000.00, $v2->vendorPayments()->sum('amount'));

        // 6. Verify Voucher 3: Received 14,000 -> Remaining 19,000 -> PARTIAL PAID
        $v3->refresh();
        $this->assertEquals(19000.00, $v3->remaining_balance);
        $this->assertEquals('partial', $v3->status);
        $this->assertEquals(14000.00, $v3->vendorPayments()->sum('amount'));

        // 7. Verify Total Payouts Recorded
        $totalPaidOut = VendorPayment::where('vendor_id', $this->vendor->id)->sum('amount');
        $this->assertEquals(80000.00, $totalPaidOut);
    }

    public function test_single_bilty_print_renders_transit_receipt_without_collection_name_exception(): void
    {
        $arrival = TruckArrival::create([
            'vendor_id' => $this->vendor->id,
            'case_type' => 'vendor_truck',
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-201',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'total_freight_amount' => 29600.00,
            'net_vendor_payable' => 29600.00,
            'status' => 'unpaid',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => '348',
            'receiver_name' => 'SARIM ENTERPRISES',
            'sender_name' => 'AWT',
            'item_name' => 'KHORAKI',
            'package_type' => 'CARTON',
            'booked_packages' => 154,
            'received_packages' => 154,
            'weight' => 1689.00,
            'freight_amount' => 28713.00,
            'labour_amount' => 770.00,
            'other_charges' => 117.00,
            'local_charges' => 0.00,
            'net_amount' => 29600.00,
            'paid_amount' => 0.00,
            'balance_amount' => 29600.00,
            'payment_type' => 'to_pay',
            'payment_status' => 'unpaid',
            'delivery_status' => 'in_warehouse',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('print.bilty.a4', $bilty->code));
        $response->assertOk();
        $response->assertSee('Consignment Bilty');
        $response->assertSee('Consignee Copy');
        $response->assertSee('SARIM ENTERPRISES');
        $response->assertSee('KHORAKI');
        $response->assertSee('29,600');
    }

    public function test_vendor_balance_matches_unpaid_vouchers_and_updates_on_payout(): void
    {
        // 1. Initially vendor balance is 0.00
        $this->assertEquals(0.00, $this->vendor->balance);

        // 2. Create 2 unpaid vouchers: 12,000 and 18,000 (total 30,000)
        TruckArrival::create([
            'vendor_id' => $this->vendor->id,
            'case_type' => 'vendor_truck',
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'VCH-1',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'total_freight_amount' => 12000.00,
            'net_vendor_payable' => 12000.00,
            'status' => 'unpaid',
        ]);

        TruckArrival::create([
            'vendor_id' => $this->vendor->id,
            'case_type' => 'vendor_truck',
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'VCH-2',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'total_freight_amount' => 18000.00,
            'net_vendor_payable' => 18000.00,
            'status' => 'unpaid',
        ]);

        // Recalculate balance
        $balance = $this->vendor->recalculateBalance();
        $this->assertEquals(30000.00, $balance);
        $this->assertEquals(30000.00, $this->vendor->fresh()->balance);

        // 3. Verify vendors index page shows the 30,000 payable balance
        $response = $this->actingAs($this->adminUser)->get(route('vendors.index'));
        $response->assertOk();
        $response->assertSee('30,000.00');

        // 4. Pay 10,000 towards the vendor
        $payResponse = $this->actingAs($this->adminUser)->post(route('vendors.payments.store'), [
            'vendor_id' => $this->vendor->id,
            'amount' => 10000.00,
            'payment_date' => now()->toDateString(),
            'payment_account_id' => $this->cashAccount->id,
            'payment_method' => 'cash',
        ]);
        $payResponse->assertSessionHas('success');

        // 5. Vendor remaining balance is now exactly 20,000
        $this->assertEquals(20000.00, (float) $this->vendor->fresh()->balance);
    }

    public function test_voucher_with_spot_cash_driver_payment_is_fully_cleared_and_not_due(): void
    {
        // 1. Full spot payment at arrival gate (e.g. 5,000 voucher, 5,000 spot cash paid to driver)
        // total_freight_amount includes 5,000 voucher + 800 destination consignee local freight
        $spotPaidVoucher = TruckArrival::create([
            'vendor_id' => $this->vendor->id,
            'case_type' => 'vendor_truck',
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-SPOT-FULL',
            'declared_voucher_amount' => 5000.00,
            'origin_total' => 5000.00,
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'total_freight_amount' => 5800.00, // Includes 800 destination local freight to collect from party
            'driver_paid_amount' => 5000.00,   // Paid in full on spot to driver!
            'net_vendor_payable' => 0.00,      // Nothing owed to vendor!
            'status' => 'finalized',
        ]);

        $this->assertEquals(0.00, $spotPaidVoucher->remaining_balance);
        $this->assertEquals('paid', $spotPaidVoucher->payment_status);

        // Vendor balance must remain 0.00 (not adding customer freight 800)
        $this->assertEquals(0.00, $this->vendor->recalculateBalance());

        // 2. Partial spot payment at arrival gate (e.g. 10,000 voucher, 4,000 spot cash paid to driver)
        $partialSpotVoucher = TruckArrival::create([
            'vendor_id' => $this->vendor->id,
            'case_type' => 'vendor_truck',
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-SPOT-PARTIAL',
            'declared_voucher_amount' => 10000.00,
            'origin_total' => 10000.00,
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'total_freight_amount' => 11000.00,
            'driver_paid_amount' => 4000.00,   // 4,000 spot cash paid
            'net_vendor_payable' => 6000.00,   // 6,000 remaining payable to vendor
            'status' => 'finalized',
        ]);

        $this->assertEquals(6000.00, $partialSpotVoucher->remaining_balance);
        $this->assertEquals('partial', $partialSpotVoucher->payment_status);

        // Vendor balance must only reflect the unpaid 6,000
        $this->assertEquals(6000.00, $this->vendor->recalculateBalance());
    }

    public function test_sync_spot_payments_creates_vendor_payment_records_and_displays_on_payouts_page(): void
    {
        $spotVoucher = TruckArrival::create([
            'vendor_id' => $this->vendor->id,
            'case_type' => 'vendor_truck',
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-SYNC-SPOT',
            'declared_voucher_amount' => 3500.00,
            'origin_total' => 3500.00,
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'total_freight_amount' => 3850.00,
            'driver_paid_amount' => 3290.00,
            'net_vendor_payable' => 0.00,
            'status' => 'finalized',
        ]);

        // Run sync command
        $this->artisan('vendor:sync-spot-payments')->assertSuccessful();

        // Verify VendorPayment record was created
        $vp = VendorPayment::where('truck_arrival_id', $spotVoucher->id)->first();
        $this->assertNotNull($vp);
        $this->assertEquals(3290.00, (float) $vp->amount);
        $this->assertEquals('Spot Cash @ Gate', $vp->reference_no);

        // Verify it displays on the Vendor Payouts page
        $response = $this->actingAs($this->adminUser)->get(route('vendors.payments.index'));
        $response->assertStatus(200);
        $response->assertSee($vp->code);
        $response->assertSee('Rs. 3,290.00');
        $response->assertSee('CH-SYNC-SPOT');

        // Remaining balance and vendor balance remain 0.00
        $this->assertEquals(0.00, $spotVoucher->fresh()->remaining_balance);
        $this->assertEquals('paid', $spotVoucher->fresh()->payment_status);
        $this->assertEquals(0.00, $this->vendor->fresh()->recalculateBalance());
    }

    public function test_case_1_driver_challan_print_shows_rent_of_goods_and_paid_bilties(): void
    {
        // Case 1 Own Fleet Truck: 25,000 total, 10,000 rent of goods, 10,000 paid bilties, 1,700 comsion (17%)
        // Gross Payable = (25,000 - 10,000 - 10,000) + 1,700 = 6,700
        $case1Voucher = TruckArrival::create([
            'vendor_id' => $this->vendor->id,
            'case_type' => 'own_truck',
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-CASE1-112',
            'declared_voucher_amount' => 25000.00,
            'origin_total' => 25000.00,
            'goods_rent' => 10000.00,
            'paid_bilties_total' => 10000.00,
            'subtotal_balance' => 5000.00,
            'commission_rate' => 17.00,
            'commission_amount' => 1700.00,
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'total_freight_amount' => 25000.00,
            'driver_paid_amount' => 6700.00,
            'net_vendor_payable' => 0.00,
            'status' => 'finalized',
        ]);

        $this->assertEquals(6700.00, $case1Voucher->gross_payable);
        $this->assertEquals(0.00, $case1Voucher->remaining_balance);
        $this->assertEquals('paid', $case1Voucher->payment_status);

        $response = $this->actingAs($this->adminUser)->get(route('print.truck-arrival.driver', $case1Voucher->code));
        $response->assertOk();
        $response->assertSee('RENT OF GOODS');
        $response->assertSee('10,000');
        $response->assertSee('PAID BILTIES');
        $response->assertSee('SUBTOTAL');
        $response->assertSee('5,000');
        $response->assertSee('COMSION (17%)');
        $response->assertSee('1,700');
        $response->assertSee('PAYABLE');
        $response->assertSee('6,700');
    }
}
