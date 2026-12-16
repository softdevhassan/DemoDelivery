<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DummyDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DummyDataSeeder::class);
        $this->admin = User::where('email', 'demo.manager@demodelivery.test')->firstOrFail();
    }

    /**
     * Test Trucks CRUD: List, Filter, Create, Edit, Toggle, Delete.
     */
    public function test_trucks_crud_operations(): void
    {
        // 1. List trucks
        $response = $this->actingAs($this->admin)->get(route('trucks.index'));
        $response->assertStatus(200);
        $response->assertSee('Trucks Fleet Master');

        // 2. Filter by truck registration
        $firstTruck = Truck::firstOrFail();
        $searchResponse = $this->actingAs($this->admin)->get(route('trucks.index', ['search' => $firstTruck->truck_no]));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee($firstTruck->truck_no);

        // 3. Create view
        $createView = $this->actingAs($this->admin)->get(route('trucks.create'));
        $createView->assertStatus(200);

        // 4. Store truck
        $newTruckData = [
            'truck_no' => 'TKA-9900',
            'driver_name' => 'Ghulam Abbas',
            'driver_phone' => '0300-8889999',
            'transporter_name' => 'Faisal Movers Logistics',
            'notes' => '12-wheeler container',
            'is_active' => true,
        ];
        $storeResponse = $this->actingAs($this->admin)->post(route('trucks.store'), $newTruckData);
        $storeResponse->assertRedirect(route('trucks.index'));

        $createdTruck = Truck::where('truck_no', 'TKA-9900')->first();
        $this->assertNotNull($createdTruck);
        $this->assertStringStartsWith('TR', $createdTruck->code);

        // 5. Edit view
        $editView = $this->actingAs($this->admin)->get(route('trucks.edit', $createdTruck));
        $editView->assertStatus(200);
        $editView->assertSee('TKA-9900');

        // 6. Update truck
        $updateResponse = $this->actingAs($this->admin)->put(route('trucks.update', $createdTruck), [
            'truck_no' => 'TKA-9900',
            'driver_name' => 'Ghulam Abbas Updated',
            'driver_phone' => '0300-8889999',
            'transporter_name' => 'Faisal Movers Logistics',
            'is_active' => true,
        ]);
        $updateResponse->assertRedirect(route('trucks.index'));
        $this->assertEquals('Ghulam Abbas Updated', $createdTruck->fresh()->driver_name);

        // 7. Toggle status
        $toggleResponse = $this->actingAs($this->admin)->post(route('trucks.toggle-status', $createdTruck));
        $toggleResponse->assertSessionHas('success');
        $this->assertFalse($createdTruck->fresh()->is_active);

        // 8. Delete truck without arrivals
        $deleteResponse = $this->actingAs($this->admin)->delete(route('trucks.destroy', $createdTruck));
        $deleteResponse->assertRedirect(route('trucks.index'));
        $this->assertDatabaseMissing('trucks', ['truck_no' => 'TKA-9900']);
    }

    /**
     * Test Truck cannot be deleted if associated with arrivals.
     */
    public function test_truck_cannot_be_deleted_if_associated_with_arrivals(): void
    {
        $truckWithArrival = Truck::has('arrivals')->firstOrFail();

        $response = $this->actingAs($this->admin)->delete(route('trucks.destroy', $truckWithArrival));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('trucks', ['id' => $truckWithArrival->id]);
    }

    /**
     * Test Delivery Staff CRUD: List, Create, Update, Toggle, Delete.
     */
    public function test_delivery_staff_crud_operations(): void
    {
        // 1. List
        $response = $this->actingAs($this->admin)->get(route('delivery-staff.index'));
        $response->assertStatus(200);
        $response->assertSee('Delivery Staff Roster');

        // 2. Create view
        $createView = $this->actingAs($this->admin)->get(route('delivery-staff.create'));
        $createView->assertStatus(200);

        // 3. Store
        $staffData = [
            'name' => 'Sohail Anwar',
            'phone' => '0312-3456789',
            'cnic' => '35201-9988776-5',
            'vehicle_type' => 'Qingqi Rickshaw',
            'vehicle_reg_no' => 'LHR-7721',
            'is_active' => true,
        ];
        $storeResponse = $this->actingAs($this->admin)->post(route('delivery-staff.store'), $staffData);
        $storeResponse->assertRedirect(route('delivery-staff.index'));

        $staff = DeliveryStaff::where('name', 'Sohail Anwar')->first();
        $this->assertNotNull($staff);
        $this->assertStringStartsWith('DS', $staff->code);

        // 4. Edit view
        $editView = $this->actingAs($this->admin)->get(route('delivery-staff.edit', $staff));
        $editView->assertStatus(200);
        $editView->assertSee('Sohail Anwar');

        // 5. Update
        $updateResponse = $this->actingAs($this->admin)->put(route('delivery-staff.update', $staff), [
            'name' => 'Sohail Anwar Jr',
            'phone' => '0312-3456789',
            'is_active' => true,
        ]);
        $updateResponse->assertRedirect(route('delivery-staff.index'));
        $this->assertEquals('Sohail Anwar Jr', $staff->fresh()->name);

        // 6. Toggle status
        $toggleResponse = $this->actingAs($this->admin)->post(route('delivery-staff.toggle-status', $staff));
        $toggleResponse->assertSessionHas('success');
        $this->assertFalse($staff->fresh()->is_active);

        // 7. Delete
        $deleteResponse = $this->actingAs($this->admin)->delete(route('delivery-staff.destroy', $staff));
        $deleteResponse->assertRedirect(route('delivery-staff.index'));
        $this->assertDatabaseMissing('delivery_staff', ['id' => $staff->id]);
    }

    /**
     * Test Parties Master CRUD: List, Filter, Create, Edit, Show Ledger, Toggle.
     */
    public function test_parties_master_crud_operations(): void
    {
        // 1. List
        $response = $this->actingAs($this->admin)->get(route('parties.index'));
        $response->assertStatus(200);
        $response->assertSee('Parties & Accounts Ledger');

        // 2. Filter by Monthly Credit
        $creditFilter = $this->actingAs($this->admin)->get(route('parties.index', ['type' => 'monthly_credit']));
        $creditFilter->assertStatus(200);

        // 3. Create view
        $createView = $this->actingAs($this->admin)->get(route('parties.create'));
        $createView->assertStatus(200);

        // 4. Store
        $partyData = [
            'name' => 'Kohinoor Textile Mills',
            'phone' => '042-3588990',
            'address' => 'Industrial Area, Kot Lakhpat, Lahore',
            'is_monthly_credit' => true,
            'credit_limit' => 500000.00,
            'is_active' => true,
        ];
        $storeResponse = $this->actingAs($this->admin)->post(route('parties.store'), $partyData);
        $storeResponse->assertRedirect(route('parties.index'));

        $party = Party::where('name', 'Kohinoor Textile Mills')->first();
        $this->assertNotNull($party);
        $this->assertStringStartsWith('PR', $party->code);
        $this->assertTrue($party->is_monthly_credit);

        // 5. Show Ledger Statement
        $ledgerView = $this->actingAs($this->admin)->get(route('parties.show', $party));
        $ledgerView->assertStatus(200);
        $ledgerView->assertSee('Kohinoor Textile Mills');
        $ledgerView->assertSee($party->code);
        $ledgerView->assertSee('Monthly Credit Account');

        // 6. Edit view
        $editView = $this->actingAs($this->admin)->get(route('parties.edit', $party));
        $editView->assertStatus(200);

        // 7. Update
        $updateResponse = $this->actingAs($this->admin)->put(route('parties.update', $party), [
            'name' => 'Kohinoor Textile Mills Ltd',
            'phone' => '042-3588990',
            'is_monthly_credit' => true,
            'credit_limit' => 750000.00,
            'is_active' => true,
        ]);
        $updateResponse->assertRedirect(route('parties.index'));
        $this->assertEquals('Kohinoor Textile Mills Ltd', $party->fresh()->name);
        $this->assertEquals('750000.00', $party->fresh()->credit_limit);

        // 8. Toggle status
        $this->actingAs($this->admin)->post(route('parties.toggle-status', $party));
        $this->assertFalse($party->fresh()->is_active);

        // 9. Delete
        $deleteResponse = $this->actingAs($this->admin)->delete(route('parties.destroy', $party));
        $deleteResponse->assertRedirect(route('parties.index'));
        $this->assertDatabaseMissing('parties', ['id' => $party->id]);
    }

    /**
     * Test Universal Search Endpoint returns JSON for Trucks, Parties, and Manifests.
     */
    public function test_universal_search_endpoint_returns_json_results(): void
    {
        $truck = Truck::firstOrFail();

        $response = $this->actingAs($this->admin)->get(route('search', ['q' => substr($truck->truck_no, 0, 3)]));
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'results' => [
                '*' => ['title', 'subtitle', 'url', 'group', 'icon'],
            ],
        ]);
    }

    /**
     * Test Operations Dashboard renders metrics.
     */
    public function test_dashboard_renders_metrics(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Operations Dashboard & Analytics');
        $response->assertSee("Today's Biltys", false);
        $response->assertSee('Pending Deliveries');
    }

    /**
     * Test Profile and Appearance view loads successfully.
     */
    public function test_profile_and_appearance_view_loads(): void
    {
        $response = $this->actingAs($this->admin)->get(route('profile'));
        $response->assertStatus(200);
        $response->assertSee('User Profile & Appearance');
        $response->assertSee('Primary Accent Token Color');
    }

    /**
     * Test Authentication Flow: Login and Logout.
     */
    public function test_authentication_login_and_logout(): void
    {
        // 1. Guest can view login
        $loginView = $this->get(route('login'));
        $loginView->assertStatus(200);
        $loginView->assertSee('Sign In to Terminal');

        // 2. Attempt login with correct credentials
        $loginPost = $this->post(route('login'), [
            'email' => 'demo.manager@demodelivery.test',
            'password' => 'admin123',
        ]);
        $loginPost->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->admin);

        // 3. Logout
        $logoutPost = $this->post(route('logout'));
        $logoutPost->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
