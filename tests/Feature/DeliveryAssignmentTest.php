<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryStaff;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DeliveryAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Truck $truck;

    private DeliveryStaff $staff1;

    private DeliveryStaff $staff2;

    private TruckArrival $arrival;

    private Bilty $bilty1;

    private Bilty $bilty2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->truck = Truck::create([
            'truck_no' => 'LES-3322',
            'driver_name' => 'Akram Gill',
            'is_active' => true,
        ]);

        $this->staff1 = DeliveryStaff::create([
            'name' => 'Kashif Mehmood',
            'phone' => '0300-1112233',
            'is_active' => true,
        ]);

        $this->staff2 = DeliveryStaff::create([
            'name' => 'Usman Ghani',
            'phone' => '0300-2223344',
            'is_active' => true,
        ]);

        $this->arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Akram Gill',
            'challan_no' => 'CH-5511',
            'declared_bilty_count' => 2,
            'actual_bilty_count' => 2,
            'declared_voucher_amount' => 10000.00,
            'total_freight_amount' => 10000.00,
            'status' => 'finalized',
        ]);

        $this->bilty1 = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'manual_bilty_no' => '7001',
            'receiver_name' => 'Tayyab Mills',
            'item_name' => 'Yarn Cones',
            'booked_packages' => 20,
            'received_packages' => 20,
            'shortage_packages' => 0,
            'freight_amount' => 5000.00,
            'net_amount' => 5000.00,
            'balance_amount' => 5000.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $this->bilty2 = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'manual_bilty_no' => '7002',
            'receiver_name' => 'Rehman Traders',
            'item_name' => 'Chemical Drums',
            'booked_packages' => 10,
            'received_packages' => 10,
            'shortage_packages' => 0,
            'freight_amount' => 5000.00,
            'net_amount' => 5000.00,
            'balance_amount' => 5000.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_can_assign_single_bilty_to_delivery_staff(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson(route('delivery-assignments.store', $this->bilty1), [
            'staff_ids' => [$this->staff1->id, $this->staff2->id],
            'delivery_status' => 'out_for_delivery',
            'notes' => 'Handle with special care',
        ]);

        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'data' => [
                'assignment' => [
                    'bilty_code' => $this->bilty1->code,
                    'delivery_status' => 'out_for_delivery',
                ],
            ],
        ]);

        $this->bilty1->refresh();
        $this->assertEquals('out_for_delivery', $this->bilty1->delivery_status);

        $assignment = DeliveryAssignment::where('bilty_id', $this->bilty1->id)->first();
        $this->assertNotNull($assignment);
        $this->assertCount(2, $assignment->staff);
    }

    public function test_can_bulk_assign_multiple_bilties_to_delivery_staff(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson(route('delivery-assignments.bulk'), [
            'bilty_codes' => [$this->bilty1->code, $this->bilty2->code],
            'staff_ids' => [$this->staff1->id],
            'delivery_status' => 'assigned',
            'notes' => 'Morning run sheet',
        ]);

        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'data' => [
                'count' => 2,
            ],
        ]);

        $this->bilty1->refresh();
        $this->bilty2->refresh();

        $this->assertEquals('assigned', $this->bilty1->delivery_status);
        $this->assertEquals('assigned', $this->bilty2->delivery_status);

        $this->assertDatabaseHas('delivery_assignments', ['bilty_id' => $this->bilty1->id]);
        $this->assertDatabaseHas('delivery_assignments', ['bilty_id' => $this->bilty2->id]);
    }

    public function test_assignment_requires_at_least_one_staff_member(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson(route('delivery-assignments.store', $this->bilty1), [
            'staff_ids' => [],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['staff_ids']);
    }
}
