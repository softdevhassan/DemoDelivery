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

class BiltyStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private TruckArrival $arrival;

    private Bilty $bilty;

    private DeliveryStaff $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $truck = Truck::create([
            'truck_no' => 'LES-7711',
            'is_active' => true,
        ]);

        $this->staff = DeliveryStaff::create([
            'name' => 'Rashid Minhas',
            'is_active' => true,
        ]);

        $this->arrival = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $this->bilty = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'manual_bilty_no' => '9901',
            'receiver_name' => 'Apex Pharmaceuticals',
            'item_name' => 'Medicine Cartons',
            'booked_packages' => 15,
            'received_packages' => 15,
            'freight_amount' => 4000.00,
            'net_amount' => 4000.00,
            'balance_amount' => 4000.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_can_update_bilty_delivery_status(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson(route('bilties.status', $this->bilty), [
            'delivery_status' => 'out_for_delivery',
            'notes' => 'Dispatched on van',
        ]);

        $response->assertOk();
        $this->bilty->refresh();
        $this->assertEquals('out_for_delivery', $this->bilty->delivery_status);
    }

    public function test_quick_mark_delivered_updates_status_and_completes_assignment(): void
    {
        $this->actingAs($this->user);

        // Pre-create an assignment
        $assignment = $this->bilty->deliveryAssignments()->create([
            'dispatched_at' => Carbon::now()->subHour(),
            'status' => 'dispatched',
        ]);
        $assignment->staff()->sync([$this->staff->id]);

        $response = $this->postJson(route('bilties.deliver', $this->bilty));

        $response->assertOk();
        $this->bilty->refresh();
        $this->assertEquals('delivered', $this->bilty->delivery_status);

        $assignment->refresh();
        $this->assertEquals('delivered', $assignment->status);
        $this->assertNotNull($assignment->completed_at);
    }

    public function test_quick_mark_returned_updates_status(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson(route('bilties.return', $this->bilty));

        $response->assertOk();
        $this->bilty->refresh();
        $this->assertEquals('returned', $this->bilty->delivery_status);
    }

    public function test_bilty_html_show_view_renders_successfully_with_assigned_staff(): void
    {
        $this->actingAs($this->user);

        // Pre-create an assignment with staff attached
        $assignment = $this->bilty->deliveryAssignments()->create([
            'dispatched_at' => Carbon::now()->subHour(),
            'status' => 'dispatched',
        ]);
        $assignment->staff()->sync([$this->staff->id]);

        $response = $this->get(route('bilties.show', $this->bilty));

        $response->assertOk();
        $response->assertSee('Rashid Minhas');
        $response->assertSee('Assigned to:');
    }

    public function test_bilty_json_details_endpoint(): void
    {
        $this->actingAs($this->user);

        $response = $this->getJson(route('bilties.show', $this->bilty));

        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'data' => [
                'code' => $this->bilty->code,
                'manual_bilty_no' => '9901',
                'receiver_name' => 'Apex Pharmaceuticals',
            ],
        ]);
    }
}
