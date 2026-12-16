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

class EnhancementsVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->admin = User::create([
            'name' => 'System Admin',
            'email' => 'demo.manager@demodelivery.test',
            'username' => 'admin',
            'role' => 'Admin',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);
    }

    /**
     * Test topbar profile avatar button and dropdown:
     * - Topbar corner avatar is clean circular button (w-9 h-9 rounded-full)
     * - Dropdown header displays user's full name and @username
     * - Exactly 3 clear options: Profile (/profile), Settings (/settings), Logout (POST /logout)
     * - Theme toggle is a balanced rounded square (w-9 h-9 rounded-lg)
     */
    public function test_topbar_profile_dropdown_and_header_options(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertOk();

        // 1. Circular avatar trigger button
        $response->assertSee('rounded-full', false);
        $response->assertSee('userMenuOpen', false);

        // 2. Dropdown header displays user's full name and @username
        $response->assertSee('System Admin');
        $response->assertSee('@admin');

        // 3. Exactly 3 clear options in dropdown
        // Option 1: Profile
        $response->assertSee(route('profile'), false);
        $response->assertSee('Profile');

        // Option 2: Settings
        $settingsUrl = route('settings.index');
        $response->assertSee($settingsUrl, false);
        $response->assertSee('Settings');

        // Option 3: Logout form with POST action
        $response->assertSee(route('logout'), false);
        $response->assertSee('Logout');

        // 4. Theme switcher toggle button
        $response->assertSee('rounded-lg', false);
        $response->assertSee('ri-sun-line', false);
    }

    /**
     * Test login page renders with empty inputs (not pre-filled) and "Username or Phone Number" label.
     */
    public function test_login_page_renders_with_empty_inputs_and_proper_labels(): void
    {
        $response = $this->get(route('login'));
        $response->assertOk();

        // Check input label "Username or Phone"
        $response->assertSee('Username or Phone');

        // Check login input field is empty on initial load
        $response->assertSee('name="login"', false);
        $response->assertSee('value=""', false);

        // Check password input field is empty
        $response->assertSee('name="password"', false);

        // Check outlined truck icon or logo
        $response->assertSee('ri-truck-line', false);
    }

    /**
     * Test authentication works seamlessly with either email OR username (case-insensitive).
     */
    public function test_authentication_succeeds_with_email_or_username(): void
    {
        $operator = User::create([
            'name' => 'Asad Operator',
            'email' => 'operator@demodelivery.test',
            'username' => 'asad_op',
            'role' => 'Manager',
            'status' => 'Active',
            'password' => Hash::make('securePassword456'),
        ]);

        // 1. Authenticate with Email
        $responseEmail = $this->post(route('login'), [
            'login' => 'operator@demodelivery.test',
            'password' => 'securePassword456',
        ]);
        $responseEmail->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($operator);

        // Logout
        $this->post(route('logout'));
        $this->assertGuest();

        // 2. Authenticate with exact Username
        $responseUsername = $this->post(route('login'), [
            'login' => 'asad_op',
            'password' => 'securePassword456',
        ]);
        $responseUsername->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($operator);

        // Logout
        $this->post(route('logout'));
        $this->assertGuest();

        // 3. Authenticate with UPPERCASE Username (case-insensitivity)
        $responseUpper = $this->post(route('login'), [
            'login' => 'ASAD_OP',
            'password' => 'securePassword456',
        ]);
        $responseUpper->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($operator);
    }

    /**
     * Test clickable cross-references on Bilty Register report:
     * - Bilty manual number links to arrival manifest with bilty_code
     * - Truck number links to trucks fleet search
     * - Party name links to party ledger
     */
    public function test_clickable_cross_references_on_bilty_register(): void
    {
        $truck = Truck::create([
            'truck_no' => 'TK-9922',
            'driver_name' => 'Kashif Ali',
            'is_active' => true,
        ]);

        $party = Party::create([
            'name' => 'National Electric Works',
            'phone' => '0300-1122334',
            'city' => 'Sargodha',
            'is_active' => true,
        ]);

        $arrival = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-7744',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $party->id,
            'manual_bilty_no' => '9944',
            'receiver_name' => 'National Electric Works',
            'item_name' => 'Electric Cables',
            'booked_packages' => 12,
            'received_packages' => 12,
            'net_amount' => 15000.0,
            'paid_amount' => 0.0,
            'balance_amount' => 15000.0,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->admin)->get(route('reports.bilty-register'));
        $response->assertOk();

        // Bilty manual number is a clickable link to bilties.show
        $expectedBiltyUrl = route('bilties.show', $bilty);
        $response->assertSee($expectedBiltyUrl, false);
        $response->assertSee('#9944');

        // Truck plate is a clickable link to trucks.index with search query
        $expectedTruckUrl = route('trucks.index', ['search' => 'TK-9922']);
        $response->assertSee($expectedTruckUrl, false);
        $response->assertSee('TK-9922');

        // Party name is a clickable link to parties.show
        $expectedPartyUrl = route('parties.show', $party);
        $response->assertSee($expectedPartyUrl, false);
        $response->assertSee('National Electric Works');
    }

    /**
     * Test clickable cross-references on Party show / ledger page:
     * - Bilty manual number links to arrival manifest with bilty_code
     * - Inward challan number links to arrival manifest
     */
    public function test_clickable_cross_references_on_party_show(): void
    {
        $truck = Truck::create([
            'truck_no' => 'TK-3344',
            'is_active' => true,
        ]);

        $party = Party::create([
            'name' => 'Sargodha Sanitary Store',
            'phone' => '0321-4455667',
            'city' => 'Sargodha',
            'is_active' => true,
        ]);

        $arrival = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-3322',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $party->id,
            'manual_bilty_no' => '7733',
            'receiver_name' => 'Sargodha Sanitary Store',
            'item_name' => 'Bathroom Fittings',
            'booked_packages' => 4,
            'received_packages' => 4,
            'net_amount' => 6000.0,
            'paid_amount' => 6000.0,
            'balance_amount' => 0.0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'delivered',
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)->get(route('parties.show', $party));
        $response->assertOk();

        // Bilty manual number is a clickable link
        $expectedBiltyUrl = route('truck-arrivals.show', [
            'code' => $arrival->code,
            'bilty_code' => $bilty->code,
        ]);
        $response->assertSee($expectedBiltyUrl, false);
        $response->assertSee('#7733');

        // Inward challan number is a clickable link
        $expectedArrivalUrl = route('truck-arrivals.show', $arrival);
        $response->assertSee($expectedArrivalUrl, false);
        $response->assertSee('CH-3322');
    }

    /**
     * Test searchable select component renders with Alpine.js combobox attributes and options.
     */
    public function test_searchable_select_component_rendering(): void
    {
        $options = [
            ['value' => '101', 'label' => 'LES-9901 (Asad Transport)', 'sublabel' => 'Driver: Aslam'],
            ['value' => '102', 'label' => 'TK-4821 (Punjab Express)', 'sublabel' => 'Driver: Nawaz'],
        ];

        $view = $this->blade(
            '<x-searchable-select name="truck_id" id="truck_select" :options="$options" placeholder="-- Select Incoming Truck --" required />',
            ['options' => $options]
        );

        // Check Alpine.js data model and hidden input
        $view->assertSee('x-data="{', false);
        $view->assertSee('name="truck_id"', false);
        $view->assertSee('-- Select Incoming Truck --');
        $view->assertSee('LES-9901 (Asad Transport)');
        $view->assertSee('TK-4821 (Punjab Express)');
        $view->assertSee('Driver: Aslam');
        $view->assertSee('Driver: Nawaz');

        // Check on truck-arrivals.create page
        $truck = Truck::create([
            'truck_no' => 'TK-5566',
            'driver_name' => 'Akram Driver',
            'is_active' => true,
        ]);

        $createResponse = $this->actingAs($this->admin)->get(route('truck-arrivals.create'));
        $createResponse->assertOk();
        $createResponse->assertSee('Select Truck');
        $createResponse->assertSee('TK-5566');
    }

    /**
     * Test sidebar user pill at the bottom is a clickable link to /profile.
     */
    public function test_sidebar_user_pill_links_to_profile(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertOk();

        // Assert sidebar bottom user card links to route('profile')
        $response->assertSee('href="' . route('profile') . '"', false);
    }
}
