<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClientMeetingFixesAndPwaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::first() ?? User::factory()->create();
    }

    public function test_dashboard_credit_matches_bilties_pending_balance_including_walkin(): void
    {
        $truck = Truck::first() ?? Truck::create(['truck_no' => 'LHR-101', 'is_active' => true]);
        $arrival = TruckArrival::create([
            'code' => 'TA261213001',
            'truck_id' => $truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-101',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'status' => 'finalized',
        ]);

        // Walk-in unpaid bilty (party_id = null, balance_amount = 1500)
        Bilty::create([
            'code' => 'BL261213001',
            'truck_arrival_id' => $arrival->id,
            'party_id' => null,
            'manual_bilty_no' => 'W-101',
            'receiver_name' => 'Walk-in Customer',
            'item_name' => 'Goods',
            'booked_packages' => 1,
            'received_packages' => 1,
            'freight_amount' => 1500,
            'net_amount' => 1500,
            'paid_amount' => 0,
            'balance_amount' => 1500,
            'payment_type' => 'to_pay',
            'payment_status' => 'unpaid',
        ]);

        $dashRes = $this->actingAs($this->admin)->get(route('dashboard'));
        $dashRes->assertOk();
        $this->assertEquals(1500.0, (float) $dashRes->viewData('totalCredit'));
    }

    public function test_vendor_single_ledger_print_route_renders_vendor_statement(): void
    {
        $vendor = Vendor::create([
            'code' => 'VN261213001',
            'name' => 'Al-Madina Goods',
            'phone' => '03000000000',
            'city' => 'Lahore',
            'is_active' => true,
        ]);

        $res = $this->actingAs($this->admin)->get(route('print.vendor-ledger.a4', $vendor->code));
        $res->assertOk();
        $res->assertSee('Al-Madina Goods');
    }

    public function test_delivery_assignment_automatically_sets_out_for_delivery(): void
    {
        $truck = Truck::first() ?? Truck::create(['truck_no' => 'LHR-102', 'is_active' => true]);
        $arrival = TruckArrival::create([
            'code' => 'TA261213002',
            'truck_id' => $truck->id,
            'arrival_date' => Carbon::today()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-102',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'code' => 'BL261213002',
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => '202',
            'receiver_name' => 'Test Receiver',
            'item_name' => 'Cartons',
            'booked_packages' => 2,
            'received_packages' => 2,
            'freight_amount' => 1000,
            'net_amount' => 1000,
            'balance_amount' => 1000,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $staff = DeliveryStaff::first() ?? DeliveryStaff::create([
            'code' => 'DS261213001',
            'name' => 'Rider Ali',
            'phone' => '03001112233',
            'is_active' => true,
        ]);

        $res = $this->actingAs($this->admin)->postJson(route('delivery-assignments.store', $bilty->code), [
            'staff_ids' => [$staff->id],
        ]);

        $res->assertOk();
        $this->assertSame('out_for_delivery', $bilty->fresh()->delivery_status);
    }

    public function test_voucher_create_and_allocate_ui_cleanup(): void
    {
        $createRes = $this->actingAs($this->admin)->get(route('truck-arrivals.create'));
        $createRes->assertOk();
        $createRes->assertSee('Save Draft');
        $createRes->assertDontSee('Local D.Boy</th>', false);
    }

    public function test_pwa_manifest_and_service_worker_exist_and_tauri_is_removed(): void
    {
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertDirectoryDoesNotExist(base_path('src-tauri'));
        $this->assertDirectoryDoesNotExist(base_path('tauri-builds'));

        $dashRes = $this->actingAs($this->admin)->get(route('dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('manifest.webmanifest');
    }
}
