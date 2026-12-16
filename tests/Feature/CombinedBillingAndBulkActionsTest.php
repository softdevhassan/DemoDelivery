<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\Party;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CombinedBillingAndBulkActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Party $party;
    private Truck $truck;
    private TruckArrival $arrival;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->admin = User::factory()->create([
            'role' => 'Admin',
            'status' => 'Active',
        ]);

        $this->party = Party::create([
            'name' => 'Kashmir Traders',
            'phone' => '0300-9998877',
            'address' => 'Grain Market, Sargodha',
            'is_monthly_credit' => true,
            'is_active' => true,
        ]);

        $this->truck = Truck::create([
            'truck_no' => 'LES-1234',
            'driver_name' => 'Munawar Hussain',
            'is_active' => true,
        ]);

        $this->arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => now()->toDateString(),
            'challan_no' => 'CH-8801',
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);
    }

    public function test_can_view_dedicated_bilty_details_page(): void
    {
        $bilty = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'party_id' => $this->party->id,
            'manual_bilty_no' => '7701',
            'receiver_name' => 'Kashmir Traders',
            'receiver_phone' => '0300-9998877',
            'item_name' => 'Sugar Bags',
            'booked_packages' => 20,
            'received_packages' => 20,
            'freight_amount' => 5000,
            'labour_amount' => 150,
            'other_charges' => 50,
            'net_amount' => 5200,
            'paid_amount' => 2000,
            'balance_amount' => 3200,
            'payment_status' => 'partial',
            'delivery_status' => 'in_warehouse',
            'payment_type' => 'topay',
        ]);

        $response = $this->actingAs($this->admin)->get(route('bilties.show', $bilty));

        $response->assertOk();
        $response->assertSee('Bilty #7701');
        $response->assertSee('Kashmir Traders');
        $response->assertSee('Rs. 3,200.00');
        $response->assertSee('Sugar Bags');
        $response->assertSee('Print Receipt');
    }

    public function test_can_generate_printable_combined_bill(): void
    {
        $bilty1 = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'party_id' => $this->party->id,
            'manual_bilty_no' => '8801',
            'receiver_name' => 'Kashmir Traders',
            'item_name' => 'Rice Bags',
            'booked_packages' => 10,
            'received_packages' => 10,
            'freight_amount' => 3000,
            'labour_amount' => 150,
            'other_charges' => 50,
            'net_amount' => 3200,
            'paid_amount' => 0,
            'balance_amount' => 3200,
            'payment_status' => 'unpaid',
            'delivery_status' => 'in_warehouse',
            'payment_type' => 'topay',
        ]);

        $bilty2 = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'party_id' => $this->party->id,
            'manual_bilty_no' => '8802',
            'receiver_name' => 'Kashmir Traders',
            'item_name' => 'Wheat Bags',
            'booked_packages' => 15,
            'received_packages' => 15,
            'freight_amount' => 4500,
            'labour_amount' => 150,
            'other_charges' => 50,
            'net_amount' => 4700,
            'paid_amount' => 0,
            'balance_amount' => 4700,
            'payment_status' => 'unpaid',
            'delivery_status' => 'in_warehouse',
            'payment_type' => 'topay',
        ]);

        $response = $this->actingAs($this->admin)->get(route('print.combined-bill', [
            'ids' => "{$bilty1->id},{$bilty2->id}",
        ]));

        $response->assertOk();
        $response->assertSee('Consolidated Cargo');
        $response->assertSee('Freight Bill');
        $response->assertSee('Kashmir Traders');
        $response->assertSee('#8801');
        $response->assertSee('#8802');
        $response->assertSee('Rs. 7,900.00'); // 3200 + 4700
    }

    public function test_can_execute_bulk_status_update(): void
    {
        $bilty = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'manual_bilty_no' => '8803',
            'receiver_name' => 'Test Consignee',
            'item_name' => 'Cloth Rolls',
            'booked_packages' => 5,
            'received_packages' => 5,
            'freight_amount' => 1000,
            'net_amount' => 1000,
            'paid_amount' => 0,
            'balance_amount' => 1000,
            'payment_status' => 'unpaid',
            'delivery_status' => 'in_warehouse',
            'payment_type' => 'topay',
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('bilties.bulk-status'), [
            'bilty_ids' => [$bilty->id],
            'delivery_status' => 'out_for_delivery',
        ]);

        $response->assertOk();
        $this->assertEquals('out_for_delivery', $bilty->fresh()->delivery_status);
    }

    public function test_can_record_bulk_consolidated_payment(): void
    {
        $bilty1 = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'manual_bilty_no' => '8804',
            'receiver_name' => 'Test Consignee',
            'item_name' => 'Item 1',
            'booked_packages' => 5,
            'received_packages' => 5,
            'freight_amount' => 1000,
            'net_amount' => 1000,
            'paid_amount' => 0,
            'balance_amount' => 1000,
            'payment_status' => 'unpaid',
            'delivery_status' => 'in_warehouse',
            'payment_type' => 'topay',
        ]);

        $bilty2 = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'manual_bilty_no' => '8805',
            'receiver_name' => 'Test Consignee',
            'item_name' => 'Item 2',
            'booked_packages' => 5,
            'received_packages' => 5,
            'freight_amount' => 2000,
            'net_amount' => 2000,
            'paid_amount' => 0,
            'balance_amount' => 2000,
            'payment_status' => 'unpaid',
            'delivery_status' => 'in_warehouse',
            'payment_type' => 'topay',
        ]);

        // Record 1500 bulk payment: 1000 to bilty1 (fully pays it), 500 to bilty2 (leaves 1500 balance)
        $response = $this->actingAs($this->admin)->postJson(route('bilties.combined-payment'), [
            'bilty_ids' => [$bilty1->id, $bilty2->id],
            'amount' => 1500,
            'payment_method' => 'cash',
        ]);

        $response->assertOk();
        $this->assertEquals(0, (float) $bilty1->fresh()->balance_amount);
        $this->assertEquals(1000, (float) $bilty1->fresh()->paid_amount);
        $this->assertEquals('paid', $bilty1->fresh()->payment_status);

        $this->assertEquals(1500, (float) $bilty2->fresh()->balance_amount);
        $this->assertEquals(500, (float) $bilty2->fresh()->paid_amount);
        $this->assertEquals('partial', $bilty2->fresh()->payment_status);
    }
}
