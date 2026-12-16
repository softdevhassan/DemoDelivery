<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\Party;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminChallanAndBiltyEditTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $staff;
    protected Truck $truck;
    protected TruckArrival $manifest;
    protected Bilty $bilty;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'Admin',
            'email' => 'demo.manager@demodelivery.test',
            'username' => 'admin',
            'phone' => '03000000000',
            'password' => Hash::make('secret12345'),
            'status' => 'Active',
        ]);

        $this->staff = User::factory()->create([
            'role' => 'Staff',
            'email' => 'staff@demodelivery.test',
            'username' => 'staff_user',
            'phone' => '03110000000',
            'password' => Hash::make('secret12345'),
            'status' => 'Active',
            'permissions' => ['challans', 'bilties'],
        ]);

        $this->truck = Truck::factory()->create([
            'truck_no' => 'TK-9988',
            'driver_name' => 'Original Driver',
            'driver_phone' => '03111111111',
            'is_active' => true,
        ]);

        $this->manifest = TruckArrival::create([
            'code' => 'TA261102001',
            'truck_id' => $this->truck->id,
            'arrival_date' => '2026-11-02',
            'origin_station' => 'Lahore Hub',
            'challan_no' => 'CH-ORIGINAL-01',
            'driver_name' => 'Original Driver',
            'driver_phone' => '03111111111',
            'status' => 'finalized',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'total_freight_amount' => 5000.00,
        ]);

        $this->bilty = Bilty::create([
            'code' => 'BL261102001',
            'truck_arrival_id' => $this->manifest->id,
            'manual_bilty_no' => '5001',
            'receiver_name' => 'Initial Consignee',
            'receiver_phone' => '03222222222',
            'sender_name' => 'Lahore Hub',
            'item_name' => 'Auto Parts',
            'booked_packages' => 10,
            'received_packages' => 10,
            'shortage_packages' => 0,
            'freight_amount' => 5000.00,
            'labour_amount' => 200.00,
            'other_charges' => 100.00,
            'net_amount' => 5300.00,
            'paid_amount' => 0.00,
            'balance_amount' => 5300.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_user_can_login_using_phone_number(): void
    {
        $response = $this->post(route('login'), [
            'login' => '03000000000',
            'password' => 'secret12345',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_non_admin_cannot_access_challan_edit(): void
    {
        $response = $this->actingAs($this->staff)->get(route('truck-arrivals.edit', $this->manifest->code));
        $response->assertForbidden();

        $responseUpdate = $this->actingAs($this->staff)->put(route('truck-arrivals.update', $this->manifest->code), [
            'truck_id' => $this->truck->id,
            'arrival_date' => '2026-11-03',
            'origin_station' => 'Karachi',
            'challan_no' => 'CH-HACKED',
        ]);
        $responseUpdate->assertForbidden();
    }

    public function test_admin_can_view_and_update_challan(): void
    {
        $response = $this->actingAs($this->admin)->get(route('truck-arrivals.edit', $this->manifest->code));
        $response->assertOk();
        $response->assertSee('Save Voucher Changes');

        $responseUpdate = $this->actingAs($this->admin)->put(route('truck-arrivals.update', $this->manifest->code), [
            'truck_id' => $this->truck->id,
            'arrival_date' => '2026-11-03',
            'origin_station' => 'Faisalabad Terminal',
            'challan_no' => 'CH-UPDATED-99',
            'driver_name' => 'Updated Driver Name',
            'driver_phone' => '03999999999',
            'notes' => 'Updated via admin edit',
        ]);

        $responseUpdate->assertRedirect(route('truck-arrivals.show', $this->manifest->code));
        $responseUpdate->assertSessionHas('success');

        $this->manifest->refresh();
        $this->assertSame('CH-UPDATED-99', $this->manifest->challan_no);
        $this->assertSame('Faisalabad Terminal', $this->manifest->origin_station);
        $this->assertSame('Updated Driver Name', $this->manifest->driver_name);
        $this->assertSame('Updated via admin edit', $this->manifest->notes);
    }

    public function test_non_admin_cannot_access_bilty_edit(): void
    {
        $response = $this->actingAs($this->staff)->get(route('bilties.edit', $this->bilty->code));
        $response->assertForbidden();

        $responseUpdate = $this->actingAs($this->staff)->put(route('bilties.update', $this->bilty->code), [
            'manual_bilty_no' => '9999',
            'receiver_name' => 'Hacked Receiver',
        ]);
        $responseUpdate->assertForbidden();
    }

    public function test_admin_can_view_and_update_bilty_and_manifest_totals(): void
    {
        $response = $this->actingAs($this->admin)->get(route('bilties.edit', $this->bilty->code));
        $response->assertOk();
        $response->assertSee('Edit Bilty #5001');

        $responseUpdate = $this->actingAs($this->admin)->put(route('bilties.update', $this->bilty->code), [
            'manual_bilty_no' => '5001-EDIT',
            'receiver_name' => 'Prime Autos Lahore',
            'receiver_phone' => '03334445555',
            'receiver_address' => 'Badami Bagh Shop #10',
            'sender_name' => 'Karachi Hub',
            'item_name' => 'Heavy Machinery',
            'booked_packages' => 15,
            'received_packages' => 13,
            'freight_amount' => 7500.00,
            'labour_amount' => 300.00,
            'other_charges' => 200.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $responseUpdate->assertRedirect(route('bilties.show', $this->bilty->code));
        $responseUpdate->assertSessionHas('success');

        $this->bilty->refresh();
        $this->assertSame('5001-EDIT', $this->bilty->manual_bilty_no);
        $this->assertSame('Prime Autos Lahore', $this->bilty->receiver_name);
        $this->assertSame(15, $this->bilty->booked_packages);
        $this->assertSame(13, $this->bilty->received_packages);
        $this->assertSame(2, $this->bilty->shortage_packages);
        $this->assertSame('7500.00', (string) $this->bilty->freight_amount);
        $this->assertSame('8000.00', (string) $this->bilty->net_amount);
        $this->assertSame('8000.00', (string) $this->bilty->balance_amount);

        // Verify parent manifest total freight was automatically recalculated
        $this->manifest->refresh();
        $this->assertSame('7500.00', (string) $this->manifest->total_freight_amount);
    }

    public function test_bilty_detail_does_not_duplicate_challan_row_for_single_truck(): void
    {
        $response = $this->actingAs($this->admin)->get(route('bilties.show', $this->bilty->code));
        $response->assertOk();
        $response->assertSee('1 Voucher(s) Linked');
        $response->assertDontSee('Multi-Truck Split');
        $response->assertDontSee('View Sibling');
    }

    public function test_qr_code_svg_generates_valid_scannable_iso_qr(): void
    {
        $svg = \App\Services\QrCodeService::generateSvg('http://192.168.100.59:8000', 220);
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('viewBox="0 0', $svg);
        // Ensure no rx="8" clipping corner finders
        $this->assertStringNotContainsString('rx="8"', $svg);
        $this->assertStringContainsString('<rect width=', $svg);
        $this->assertStringContainsString('<path d="M', $svg);
    }
}
