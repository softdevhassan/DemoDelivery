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

class Milestone1TerminologyAndSplitConsignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Truck $truckA;
    private Truck $truckB;
    private Party $party;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->user = User::factory()->create();

        $this->truckA = Truck::create([
            'truck_no' => 'LES-4521',
            'driver_name' => 'Akram Khan',
            'driver_phone' => '0300-1111111',
            'is_active' => true,
        ]);

        $this->truckB = Truck::create([
            'truck_no' => 'LES-7890',
            'driver_name' => 'Tariq Javed',
            'driver_phone' => '0300-2222222',
            'is_active' => true,
        ]);

        $this->party = Party::create([
            'name' => 'Al-Rahim Fabrics',
            'phone' => '0321-1234567',
            'address' => 'Clock Tower, Faisalabad',
            'is_monthly_credit' => true,
            'is_active' => true,
        ]);
    }

    public function test_sibling_bilties_strictly_filters_different_truck_arrivals(): void
    {
        $arrival1 = TruckArrival::create([
            'truck_id' => $this->truckA->id,
            'arrival_date' => now()->toDateString(),
            'challan_no' => 'LHR-2611-01',
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $bilty1 = Bilty::create([
            'truck_arrival_id' => $arrival1->id,
            'manual_bilty_no' => '5001',
            'receiver_name' => 'Ahmed Khan',
            'receiver_phone' => '0300-3333333',
            'item_name' => 'Cloth Rolls',
            'booked_packages' => 10,
            'received_packages' => 5,
            'freight_amount' => 1500,
            'net_amount' => 1500,
            'paid_amount' => 0,
            'balance_amount' => 1500,
            'payment_status' => 'unpaid',
            'delivery_status' => 'in_warehouse',
            'payment_type' => 'topay',
        ]);

        // A bilty on the same arrival must NOT be returned as its own sibling
        $this->assertCount(0, $bilty1->siblingBilties);

        // Even another bilty on the SAME arrival sharing the same manual bilty number must NOT be a sibling
        $biltySameArrival = Bilty::create([
            'truck_arrival_id' => $arrival1->id,
            'manual_bilty_no' => '5001',
            'receiver_name' => 'Ahmed Khan Part 2',
            'receiver_phone' => '0300-3333333',
            'item_name' => 'Cloth Rolls Part 2',
            'booked_packages' => 5,
            'received_packages' => 5,
            'freight_amount' => 700,
            'net_amount' => 700,
            'paid_amount' => 0,
            'balance_amount' => 700,
            'payment_status' => 'unpaid',
            'delivery_status' => 'in_warehouse',
            'payment_type' => 'topay',
        ]);

        $bilty1->unsetRelation('siblingBilties');
        $this->assertCount(0, $bilty1->siblingBilties);

        // Now create a genuinely different truck arrival with the remaining 5 packages
        $arrival2 = TruckArrival::create([
            'truck_id' => $this->truckB->id,
            'arrival_date' => now()->addDay()->toDateString(),
            'challan_no' => 'LHR-2611-02',
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $biltySplit = Bilty::create([
            'truck_arrival_id' => $arrival2->id,
            'manual_bilty_no' => '5001',
            'receiver_name' => 'Ahmed Khan',
            'receiver_phone' => '0300-3333333',
            'item_name' => 'Cloth Rolls Split',
            'booked_packages' => 10,
            'received_packages' => 5,
            'freight_amount' => 1500,
            'net_amount' => 1500,
            'paid_amount' => 0,
            'balance_amount' => 1500,
            'payment_status' => 'unpaid',
            'delivery_status' => 'in_warehouse',
            'payment_type' => 'topay',
        ]);

        $bilty1->unsetRelation('siblingBilties');
        $siblings = $bilty1->siblingBilties;

        $this->assertCount(1, $siblings);
        $this->assertEquals($biltySplit->id, $siblings->first()->id);
        $this->assertNotEquals($arrival1->id, $siblings->first()->truck_arrival_id);
    }

    public function test_truck_arrival_show_view_excludes_current_arrival_from_siblings(): void
    {
        $arrival = TruckArrival::create([
            'truck_id' => $this->truckA->id,
            'arrival_date' => now()->toDateString(),
            'challan_no' => 'LHR-2611-01',
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => '6001',
            'receiver_name' => 'Bilal Sons',
            'receiver_phone' => '0300-4444444',
            'item_name' => 'Yarn Bags',
            'booked_packages' => 8,
            'received_packages' => 8,
            'freight_amount' => 2000,
            'net_amount' => 2000,
            'paid_amount' => 0,
            'balance_amount' => 2000,
            'payment_status' => 'unpaid',
            'delivery_status' => 'in_warehouse',
            'payment_type' => 'topay',
        ]);

        $response = $this->actingAs($this->user)->get(route('truck-arrivals.show', $arrival->code));

        $response->assertOk();
        $response->assertSee('Truck Voucher');
        $response->assertSee('Voucher Operations');
        $response->assertSee('Print Receipt');
        // Must NOT render 2 Trucks Split since there are no genuine split siblings
        $response->assertDontSee('2 Trucks Split');
    }

    public function test_terminology_in_dashboard_and_challans_index(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('Vouchers');
        $response->assertSee('New Voucher');
        $response->assertSee('Recent Truck Vouchers');
        $response->assertDontSee('Inward Truck Manifests');

        $indexResponse = $this->actingAs($this->user)->get(route('truck-arrivals.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Truck Vouchers');
        $indexResponse->assertSee('New Voucher');
        $indexResponse->assertSee('Search Vouchers');
    }

    public function test_search_controller_and_modal_terminology(): void
    {
        $arrival = TruckArrival::create([
            'truck_id' => $this->truckA->id,
            'arrival_date' => now()->toDateString(),
            'challan_no' => 'LHR-9988',
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $response = $this->actingAs($this->user)->getJson(route('search', ['q' => '9988']));
        $response->assertOk();
        $results = $response->json('results') ?? [];

        $this->assertTrue(collect($results)->contains(fn($r) => str_contains($r['title'], 'Truck Voucher #LHR-9988')));
        $this->assertTrue(collect($results)->contains(fn($r) => ($r['group'] ?? null) === 'Truck Vouchers'));
    }

    public function test_subfolder_helper_and_upsol_credit_present_in_layout(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('window.__BASE_URL__ =', false);
        $response->assertSee('window.appUrl = function', false);
        $response->assertSee('https://upsoltech.com', false);
        $response->assertSee('Upsol Technologies', false);
        $response->assertDontSee('softdevhassan.com');
        $response->assertDontSee('Hassan Ali');
    }

    public function test_amount_styling_classes_in_payments_and_parties(): void
    {
        $paymentResponse = $this->actingAs($this->user)->get(route('payments.index'));
        $paymentResponse->assertOk();
        $paymentResponse->assertSee('text-emerald-600 dark:text-emerald-400', false);

        $partyResponse = $this->actingAs($this->user)->get(route('parties.index'));
        $partyResponse->assertOk();
        $partyResponse->assertSee('text-emerald-600 dark:text-emerald-400', false);
    }
}
