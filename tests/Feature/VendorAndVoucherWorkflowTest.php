<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bilty;
use App\Models\Party;
use App\Models\PaymentMethod;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\ChartOfAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorAndVoucherWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected PaymentMethod $cashMethod;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ChartOfAccountsSeeder::class);

        $this->admin = User::factory()->create([
            'email' => 'admin@demodelivery.test',
            'role' => 'admin',
        ]);

        $this->cashMethod = PaymentMethod::where('code', 'PM-CASH')->firstOrFail();
    }

    public function test_creating_vendor_automatically_creates_chart_of_accounts_payable(): void
    {
        $response = $this->actingAs($this->admin)->post(route('vendors.store'), [
            'name' => 'Faisal Movers Logistics',
            'contact_person' => 'Malik Aslam',
            'phone' => '03000000000',
            'city' => 'Faisalabad',
            'address' => 'Grain Market, Faisalabad',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('vendors.index'));

        $vendor = Vendor::where('name', 'Faisal Movers Logistics')->first();
        $this->assertNotNull($vendor);
        $this->assertNotNull($vendor->account_id);

        $account = $vendor->account;
        $this->assertNotNull($account);
        $this->assertStringStartsWith('2010-', $account->code);
        $this->assertEquals('liability', $account->type);
        $this->assertEquals('credit', $account->normal_balance);
    }

    public function test_voucher_finalization_with_vendor_and_driver_advance_posts_double_entry(): void
    {
        // 1. Create Vendor
        $vendor = Vendor::create([
            'code' => 'VN2611001',
            'name' => 'Al-Madina Goods Transport',
            'contact_person' => 'Haji Rafiq',
            'phone' => '03219876543',
            'city' => 'Multan',
            'status' => 'active',
        ]);
        $vendorAccount = app(\App\Services\AccountingService::class)->ensureAccountForVendor($vendor);

        $truck = Truck::create([
            'truck_no' => 'TKL-9876',
            'driver_name' => 'Ghulam Rasool',
            'driver_phone' => '03451122334',
        ]);

        $sender = Party::create(['name' => 'Multan Mango Traders', 'type' => 'sender', 'status' => 'active']);
        $receiver = Party::create(['name' => 'Lahore Wholesale Fruit Market', 'type' => 'receiver', 'status' => 'active']);

        // 2. Submit Voucher with 2 bilties totaling Rs 90,000 freight and Rs 25,000 driver spot cash paid
        $response = $this->actingAs($this->admin)->post(route('truck-arrivals.store'), [
            'vendor_id' => $vendor->id,
            'truck_no' => 'TKL-9876',
            'truck_id' => $truck->id,
            'challan_no' => 'MLT-5544',
            'origin_station' => 'Multan',
            'arrival_date' => now()->toDateString(),
            'driver_name' => 'Ghulam Rasool',
            'driver_phone' => '03451122334',
            'driver_paid_amount' => 25000,
            'payment_method_id' => $this->cashMethod->id,
            'declared_bilty_count' => 2,
            'status' => 'finalized',
            'bilties' => [
                [
                    'manual_bilty_no' => 'MLT-001',
                    'sender_name' => $sender->name,
                    'receiver_name' => $receiver->name,
                    'receiver_phone' => '03009988776',
                    'item_name' => 'Chaunsa Mango Crates',
                    'booked_packages' => 100,
                    'received_packages' => 100,
                    'weight' => '2500',
                    'freight_amount' => 50000,
                    'labour_amount' => 2000,
                    'other_charges' => 1000,
                    'payment_type' => 'to_pay',
                ],
                [
                    'manual_bilty_no' => 'MLT-002',
                    'sender_name' => $sender->name,
                    'receiver_name' => $receiver->name,
                    'receiver_phone' => '03009988776',
                    'item_name' => 'Anwar Ratol Crates',
                    'booked_packages' => 80,
                    'received_packages' => 80,
                    'weight' => '2000',
                    'freight_amount' => 40000,
                    'labour_amount' => 1500,
                    'other_charges' => 500,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $arrival = TruckArrival::latest('id')->first();
        $this->assertNotNull($arrival);
        $this->assertEquals('finalized', $arrival->status);
        $this->assertEquals($vendor->id, $arrival->vendor_id);
        $this->assertEquals('TKL-9876', $arrival->truck_no);
        $this->assertEquals(25000.00, (float) $arrival->driver_paid_amount);
        $this->assertNotNull($arrival->journal_entry_id);

        // Verify Double Entry Journal lines
        $journalEntry = $arrival->journalEntry;
        $this->assertNotNull($journalEntry);
        $this->assertTrue($journalEntry->isBalanced());

        $vendorAccount->refresh();
        $cashAccount = $this->cashMethod->account;
        $cashAccount->refresh();

        // Total origin freight across both bilties is 90,000.
        // When commission rate is open/unset (0%), full origin freight is credited.
        // Deducting 25,000 paid to driver on the spot leaves 65,000 payable.
        $this->assertEquals(65000.00, (float) $vendorAccount->current_balance);
        // Cash account reduced by 25,000 paid on the spot to driver
        $this->assertEquals(-25000.00, (float) $cashAccount->current_balance);
    }

    public function test_a4_multi_bilty_print_view_renders_successfully(): void
    {
        $arrival = TruckArrival::create([
            'code' => 'TA261100001',
            'truck_no' => 'LHR-7788',
            'challan_no' => 'KHI-9988',
            'origin_station' => 'Karachi',
            'arrival_date' => now()->toDateString(),
            'status' => 'finalized',
            'created_by' => $this->admin->id,
        ]);

        Bilty::create([
            'code' => 'BL261100001',
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'KHI-001',
            'sender_name' => 'Karachi Textile Mills',
            'receiver_name' => 'Lahore Cloth Merchants',
            'receiver_phone' => '03001112233',
            'item_name' => 'Cotton Fabric Rolls',
            'booked_packages' => 20,
            'received_packages' => 20,
            'weight' => '500',
            'freight_amount' => 12000,
            'labour_amount' => 500,
            'other_charges' => 200,
            'net_amount' => 12700,
            'balance_amount' => 12700,
            'delivery_status' => 'received',
            'payment_status' => 'unpaid',
            'created_by' => $this->admin->id,
        ]);

        Bilty::create([
            'code' => 'BL261100002',
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'KHI-002',
            'sender_name' => 'Karachi Yarn Traders',
            'receiver_name' => 'Lahore Yarn Market',
            'receiver_phone' => '03004445566',
            'item_name' => 'Polyester Yarn Cones',
            'booked_packages' => 15,
            'received_packages' => 15,
            'weight' => '400',
            'freight_amount' => 8000,
            'labour_amount' => 300,
            'other_charges' => 100,
            'net_amount' => 8400,
            'balance_amount' => 8400,
            'delivery_status' => 'received',
            'payment_status' => 'unpaid',
            'created_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('print.voucher.bilties.a4', $arrival->code));

        $response->assertOk();
        $response->assertSee('Demo Delivery Logistics');
        $response->assertSee('KHI-001');
        $response->assertSee('KHI-002');
        $response->assertSee('Cotton Fabric Rolls');
        $response->assertSee('Company is responsible for records/claims for 15 days only');
    }
}
