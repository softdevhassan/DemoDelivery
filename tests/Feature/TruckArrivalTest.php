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

class TruckArrivalTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Truck $truck;
    private Party $party;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->user = User::factory()->create([
            'email' => 'demo.manager@demodelivery.test',
        ]);

        $this->truck = Truck::create([
            'truck_no' => 'LES-9901',
            'driver_name' => 'Muhammad Aslam',
            'driver_phone' => '0300-7654321',
            'transporter_name' => 'Asad Logistics',
            'is_active' => true,
        ]);

        $this->party = Party::create([
            'name' => 'Kohinoor Textile Mills',
            'phone' => '0321-9876543',
            'address' => 'Factory Area, Faisalabad',
            'is_monthly_credit' => true,
            'is_active' => true,
        ]);
    }

    public function test_inward_manifests_index_page_loads_successfully(): void
    {
        TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'LHR-CH-101',
            'declared_bilty_count' => 15,
            'actual_bilty_count' => 15,
            'total_freight_amount' => 45000.0,
            'status' => 'finalized',
        ]);

        $response = $this->actingAs($this->user)->get(route('truck-arrivals.index'));

        $response->assertOk();
        $response->assertViewIs('truck-arrivals.index');
        $response->assertViewHas('manifests');
        $response->assertViewHas('trucks');
        $response->assertSee('LHR-CH-101');
        $response->assertSee('LES-9901');
    }

    public function test_inward_manifest_create_page_loads_with_active_trucks_and_parties(): void
    {
        $response = $this->actingAs($this->user)->get(route('truck-arrivals.create'));

        $response->assertOk();
        $response->assertViewIs('truck-arrivals.create');
        $response->assertViewHas('trucks');
        $response->assertViewHas('parties');
        $response->assertViewHas('defaultOrigin', '');
        $response->assertSee('LES-9901');
        $response->assertSee('Kohinoor Textile Mills');
    }

    public function test_autosave_creates_draft_manifest_and_returns_draft_code(): void
    {
        $payload = [
            'truck_id' => $this->truck->id,
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Muhammad Aslam',
            'driver_phone' => '0300-7654321',
            'challan_no' => 'LHR-DRAFT-01',
            'declared_bilty_count' => 5,
            'declared_voucher_amount' => 25000,
            'bilties' => [
                [
                    'manual_bilty_no' => '1001',
                    'party_id' => $this->party->id,
                    'receiver_name' => 'Kohinoor Textile Mills',
                    'item_name' => 'Cotton Bales',
                    'booked_packages' => 10,
                    'received_packages' => 8, // 2 shortage
                    'freight_amount' => 5000,
                    'labour_amount' => 200,
                    'other_charges' => 50,
                    'payment_type' => 'monthly_credit',
                ],
                [
                    'manual_bilty_no' => '1002',
                    'receiver_name' => 'Ali Traders',
                    'item_name' => 'Machinery Parts',
                    'booked_packages' => 5,
                    'received_packages' => 5,
                    'freight_amount' => 3000,
                    'labour_amount' => 0,
                    'other_charges' => 0,
                    'payment_type' => 'to_pay',
                ],
            ],
        ];

        $response = $this->actingAs($this->user)->postJson(route('truck-arrivals.autosave'), $payload);

        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'message' => 'Draft saved successfully',
        ]);

        $draftCode = $response->json('data.code');
        $this->assertNotNull($draftCode);
        $this->assertStringStartsWith('TA', $draftCode);

        // Verify database persistence
        $this->assertDatabaseHas('truck_arrivals', [
            'code' => $draftCode,
            'status' => 'draft',
            'challan_no' => 'LHR-DRAFT-01',
            'actual_bilty_count' => 2,
        ]);

        $this->assertDatabaseHas('bilties', [
            'manual_bilty_no' => '1001',
            'shortage_packages' => 2,
            'net_amount' => 5250,
        ]);
    }

    public function test_autosave_updates_existing_draft_without_creating_duplicates(): void
    {
        // First autosave
        $res1 = $this->actingAs($this->user)->postJson(route('truck-arrivals.autosave'), [
            'truck_id' => $this->truck->id,
            'challan_no' => 'LHR-DRAFT-02',
            'bilties' => [
                [
                    'manual_bilty_no' => '2001',
                    'receiver_name' => 'Draft Customer 1',
                    'item_name' => 'Items 1',
                    'booked_packages' => 4,
                    'received_packages' => 4,
                    'freight_amount' => 1500,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $draftCode = $res1->json('data.code');
        $this->assertNotNull($draftCode);
        $this->assertSame(1, TruckArrival::where('code', $draftCode)->count());

        // Second autosave passing existing code
        $res2 = $this->actingAs($this->user)->postJson(route('truck-arrivals.autosave'), [
            'code' => $draftCode,
            'truck_id' => $this->truck->id,
            'challan_no' => 'LHR-DRAFT-02-UPDATED',
            'bilties' => [
                [
                    'manual_bilty_no' => '2001',
                    'receiver_name' => 'Draft Customer 1',
                    'item_name' => 'Items 1',
                    'booked_packages' => 4,
                    'received_packages' => 4,
                    'freight_amount' => 1500,
                    'payment_type' => 'to_pay',
                ],
                [
                    'manual_bilty_no' => '2002',
                    'receiver_name' => 'Draft Customer 2',
                    'item_name' => 'Items 2',
                    'booked_packages' => 2,
                    'received_packages' => 1, // 1 shortage
                    'freight_amount' => 1000,
                    'payment_type' => 'to_pay',
                ],
            ],
        ]);

        $res2->assertOk();
        $this->assertSame($draftCode, $res2->json('data.code'));
        $this->assertSame(1, TruckArrival::where('code', $draftCode)->count());

        $arrival = TruckArrival::where('code', $draftCode)->first();
        $this->assertSame('LHR-DRAFT-02-UPDATED', $arrival->challan_no);
        $this->assertSame(2, $arrival->actual_bilty_count);
        $this->assertEquals(2500.0, $arrival->total_freight_amount);
    }

    public function test_resume_draft_loads_draft_data_into_create_view(): void
    {
        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'LHR-RESUME-99',
            'declared_bilty_count' => 1,
            'status' => 'draft',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => '8899',
            'receiver_name' => 'Resume Receiver',
            'item_name' => 'Resume Item',
            'booked_packages' => 3,
            'received_packages' => 3,
            'freight_amount' => 2000,
            'payment_type' => 'to_pay',
        ]);

        $response = $this->actingAs($this->user)->get(route('truck-arrivals.draft', $arrival->code));

        $response->assertOk();
        $response->assertViewIs('truck-arrivals.create');
        $response->assertViewHas('draft');
        $response->assertSee('LHR-RESUME-99');
        $response->assertSee($arrival->code);
    }

    public function test_store_finalizes_manifest_atomically_with_generated_codes(): void
    {
        $payload = [
            'truck_id' => $this->truck->id,
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => 'Muhammad Aslam',
            'driver_phone' => '0300-7654321',
            'challan_no' => 'LHR-FIN-777',
            'declared_bilty_count' => 2,
            'declared_voucher_amount' => 10000,
            'bilties' => [
                [
                    'manual_bilty_no' => '5001',
                    'party_id' => $this->party->id,
                    'receiver_name' => 'Kohinoor Textile Mills',
                    'item_name' => 'Textile Yarn',
                    'booked_packages' => 20,
                    'received_packages' => 18, // 2 shortage
                    'freight_amount' => 8000,
                    'labour_amount' => 300,
                    'other_charges' => 100,
                    'payment_type' => 'monthly_credit',
                ],
                [
                    'manual_bilty_no' => '5002',
                    'receiver_name' => 'Cash Buyer',
                    'item_name' => 'Auto Spare Parts',
                    'booked_packages' => 5,
                    'received_packages' => 5,
                    'freight_amount' => 2500,
                    'labour_amount' => 100,
                    'other_charges' => 0,
                    'payment_type' => 'paid',
                ],
            ],
        ];

        $response = $this->actingAs($this->user)->post(route('truck-arrivals.store'), $payload);

        $arrival = TruckArrival::where('challan_no', 'LHR-FIN-777')->first();
        $this->assertNotNull($arrival);
        $this->assertSame('finalized', $arrival->status);
        $this->assertSame(2, $arrival->actual_bilty_count);
        $this->assertEquals(11000.0, $arrival->total_freight_amount); // 8400 + 2600

        $response->assertRedirect(route('truck-arrivals.show', $arrival->code));

        // Verify bilties created with BL codes
        $bilties = $arrival->bilties;
        $this->assertCount(2, $bilties);

        $bilty1 = $bilties->firstWhere('manual_bilty_no', '5001');
        $this->assertNotNull($bilty1);
        $this->assertStringStartsWith('BL', $bilty1->code);
        $this->assertSame(2, $bilty1->shortage_packages);
        $this->assertEquals(8400.0, $bilty1->net_amount);
        $this->assertEquals(8400.0, $bilty1->balance_amount);
        $this->assertSame('monthly_credit', $bilty1->payment_type);
        $this->assertSame('unpaid', $bilty1->payment_status);

        $bilty2 = $bilties->firstWhere('manual_bilty_no', '5002');
        $this->assertNotNull($bilty2);
        $this->assertStringStartsWith('BL', $bilty2->code);
        $this->assertSame(0, $bilty2->shortage_packages);
        $this->assertEquals(2600.0, $bilty2->net_amount);
        $this->assertEquals(0.0, $bilty2->balance_amount);
        $this->assertSame('paid', $bilty2->payment_type);
        $this->assertSame('paid', $bilty2->payment_status);
    }

    public function test_store_validates_required_fields_strictly(): void
    {
        $response = $this->actingAs($this->user)->post(route('truck-arrivals.store'), []);

        $response->assertSessionHasErrors([
            'truck_id',
            'arrival_date',
            'origin_station',
            'challan_no',
            'declared_bilty_count',
            'bilties',
        ]);
    }

    public function test_store_succeeds_without_driver_name_and_phone(): void
    {
        $payload = [
            'truck_id' => $this->truck->id,
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'driver_name' => '',
            'driver_phone' => '',
            'challan_no' => 'LHR-OPT-DRV-01',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'manual_bilty_no' => 'OPT-01',
                    'receiver_name' => 'Optional Driver Receiver',
                    'item_name' => 'Cloth Bales',
                    'booked_packages' => 2,
                    'received_packages' => 2,
                    'freight_amount' => 500,
                    'labour_amount' => 50,
                    'delivery_charges' => 0,
                    'payment_type' => 'to_pay',
                ],
            ],
        ];

        $response = $this->actingAs($this->user)->postJson(route('truck-arrivals.store'), $payload);
        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        $this->assertDatabaseHas('truck_arrivals', [
            'challan_no' => 'LHR-OPT-DRV-01',
            'driver_name' => null,
            'driver_phone' => null,
        ]);
    }

    public function test_store_allows_monthly_credit_on_non_credit_party_and_auto_enables_it(): void
    {
        $nonCreditParty = Party::create([
            'code' => 'PT-NOCREDIT-01',
            'name' => 'Cash Customer Turned Credit',
            'phone' => '0300-9998888',
            'city' => 'Gujranwala',
            'is_monthly_credit' => false,
            'balance' => 0,
        ]);

        $payload = [
            'truck_id' => $this->truck->id,
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'LHR-AUTO-CREDIT-01',
            'declared_bilty_count' => 1,
            'bilties' => [
                [
                    'party_id' => $nonCreditParty->id,
                    'manual_bilty_no' => 'MC-01',
                    'receiver_name' => 'Cash Customer Turned Credit',
                    'item_name' => 'Fabric Rolls',
                    'booked_packages' => 5,
                    'received_packages' => 5,
                    'freight_amount' => 1200,
                    'labour_amount' => 100,
                    'delivery_charges' => 0,
                    'payment_type' => 'monthly_credit',
                ],
            ],
        ];

        $response = $this->actingAs($this->user)->postJson(route('truck-arrivals.store'), $payload);
        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        $this->assertTrue($nonCreditParty->fresh()->is_monthly_credit);
    }

    public function test_destroy_deletes_draft_manifest_and_its_bilties(): void
    {
        $arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'LHR-DEL-01',
            'declared_bilty_count' => 1,
            'status' => 'draft',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => '9999',
            'receiver_name' => 'To Delete',
            'item_name' => 'Delete Item',
            'booked_packages' => 1,
            'received_packages' => 1,
            'freight_amount' => 500,
            'payment_type' => 'to_pay',
        ]);

        $response = $this->actingAs($this->user)->delete(route('truck-arrivals.destroy', $arrival->code));

        $response->assertRedirect(route('truck-arrivals.index'));
        $this->assertSoftDeleted('truck_arrivals', ['id' => $arrival->id]);
        $this->assertSoftDeleted('bilties', ['id' => $bilty->id]);
    }

    public function test_manifest_filtering_by_truck_and_status(): void
    {
        $otherTruck = Truck::create([
            'truck_no' => 'LX-3344',
            'is_active' => true,
        ]);

        $m1 = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'arrival_date' => now()->toDateString(),
            'challan_no' => 'CH-100',
            'status' => 'finalized',
        ]);

        $m2 = TruckArrival::create([
            'truck_id' => $otherTruck->id,
            'arrival_date' => now()->toDateString(),
            'challan_no' => 'CH-200',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($this->user)->get(route('truck-arrivals.index', [
            'truck_id' => $this->truck->id,
            'status' => 'finalized',
        ]));

        $response->assertOk();
        $response->assertSee('CH-100');
        $response->assertDontSee('CH-200');
    }
}
