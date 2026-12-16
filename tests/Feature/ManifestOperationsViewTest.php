<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\DeliveryStaff;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ManifestOperationsViewTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Truck $truck;

    private DeliveryStaff $staff;

    private TruckArrival $arrival;

    private Bilty $bilty1;

    private Bilty $bilty2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->user = User::factory()->create([
            'email' => 'operator@demodelivery.test',
        ]);

        $this->truck = Truck::create([
            'truck_no' => 'LES-8812',
            'driver_name' => 'Tariq Mehmood',
            'driver_phone' => '0300-1122334',
            'transporter_name' => 'Al-Makkah Transport',
            'is_active' => true,
        ]);

        $this->staff = DeliveryStaff::create([
            'name' => 'Hamza Ali',
            'phone' => '0312-3456789',
            'cnic' => '35201-1234567-1',
            'vehicle_type' => 'Suzuki Carry',
            'vehicle_reg_no' => 'LED-4411',
            'is_active' => true,
        ]);

        $this->arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Tariq Mehmood',
            'driver_phone' => '0300-1122334',
            'challan_no' => 'CH-9941',
            'declared_bilty_count' => 2,
            'actual_bilty_count' => 2,
            'declared_voucher_amount' => 15000.00,
            'total_freight_amount' => 15000.00,
            'status' => 'finalized',
        ]);

        $this->bilty1 = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'manual_bilty_no' => '1001',
            'receiver_name' => 'Ali Raza Electronics',
            'receiver_phone' => '0300-5551122',
            'receiver_address' => 'Shop #12, Hall Road, Lahore',
            'sender_name' => 'Karachi Hub',
            'item_name' => 'Solar Inverters',
            'booked_packages' => 10,
            'received_packages' => 8,
            'shortage_packages' => 2,
            'freight_amount' => 8000.00,
            'labour_amount' => 500.00,
            'other_charges' => 0.00,
            'net_amount' => 8500.00,
            'paid_amount' => 0.00,
            'balance_amount' => 8500.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $this->bilty2 = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'manual_bilty_no' => '1002',
            'receiver_name' => 'Bismillah Cloth House',
            'receiver_phone' => '0321-4447788',
            'receiver_address' => 'Cloth Market, Lahore',
            'sender_name' => 'Faisalabad Hub',
            'item_name' => 'Cotton Bales',
            'booked_packages' => 5,
            'received_packages' => 5,
            'shortage_packages' => 0,
            'freight_amount' => 6000.00,
            'labour_amount' => 500.00,
            'other_charges' => 0.00,
            'net_amount' => 6500.00,
            'paid_amount' => 6500.00,
            'balance_amount' => 0.00,
            'payment_type' => 'paid',
            'delivery_status' => 'delivered',
            'payment_status' => 'paid',
        ]);
    }

    public function test_manifest_operations_view_renders_successfully(): void
    {
        $this->actingAs($this->user);

        $response = $this->get(route('truck-arrivals.show', $this->arrival->code));

        $response->assertOk();
        $response->assertSee($this->arrival->code);
        $response->assertSee('LES-8812');
        $response->assertSee('Tariq Mehmood');
        $response->assertSee('CH-9941');
        $response->assertSee('Ali Raza Electronics');
        $response->assertSee('Bismillah Cloth House');
        $response->assertSee('1001');
        $response->assertSee('1002');
    }

    public function test_manifest_operations_displays_packages_and_shortage_warning(): void
    {
        $this->actingAs($this->user);

        $response = $this->get(route('truck-arrivals.show', $this->arrival->code));

        $response->assertOk();
        // 8 received out of 10 booked -> 2 shortage
        $response->assertSee('Shortage: 2 Packages');
    }

    public function test_manifest_operations_nonexistent_manifest_returns_404(): void
    {
        $this->actingAs($this->user);

        $response = $this->get('/truck-arrivals/TA999999999');

        $response->assertNotFound();
    }
}
