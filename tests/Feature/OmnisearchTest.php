<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OmnisearchTest extends TestCase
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
     * Test searching trucks by truck number, driver name, and driver phone.
     */
    public function test_search_trucks_by_number_driver_name_and_phone(): void
    {
        $this->actingAs($this->admin);

        $truck = Truck::create([
            'truck_no' => 'TK-4821',
            'driver_name' => 'Nawaz Sharif Driver',
            'driver_phone' => '0300-8877665',
            'transporter_name' => 'Punjab Goods Transport',
            'is_active' => true,
        ]);

        // Search by truck plate number
        $resPlate = $this->getJson(route('search', ['q' => 'TK-4821']));
        $resPlate->assertOk();
        $dataPlate = $resPlate->json('results');
        $matchPlate = collect($dataPlate)->firstWhere('group', 'Trucks');
        $this->assertNotNull($matchPlate, 'Truck should be found by truck plate');
        $this->assertSame('TK-4821', $matchPlate['title']);
        $this->assertStringContainsString('Nawaz Sharif Driver', $matchPlate['subtitle']);
        $this->assertSame(route('trucks.index', ['search' => 'TK-4821']), $matchPlate['url']);

        // Search by driver name
        $resDriver = $this->getJson(route('search', ['q' => 'Nawaz Sharif']));
        $resDriver->assertOk();
        $dataDriver = $resDriver->json('results');
        $matchDriver = collect($dataDriver)->firstWhere('group', 'Trucks');
        $this->assertNotNull($matchDriver, 'Truck should be found by driver name');
        $this->assertSame('TK-4821', $matchDriver['title']);

        // Search by driver phone
        $resPhone = $this->getJson(route('search', ['q' => '0300-8877665']));
        $resPhone->assertOk();
        $dataPhone = $resPhone->json('results');
        $matchPhone = collect($dataPhone)->firstWhere('group', 'Trucks');
        $this->assertNotNull($matchPhone, 'Truck should be found by driver phone');
        $this->assertSame('TK-4821', $matchPhone['title']);
    }

    /**
     * Test searching delivery staff: 'Imran' MUST return Imran Ali, plus phone, vehicle plate, CNIC.
     */
    public function test_search_delivery_staff_imran_ali_and_vehicle_phone_cnic(): void
    {
        $this->actingAs($this->admin);

        $staff = DeliveryStaff::create([
            'name' => 'Imran Ali',
            'phone' => '0321-7654321',
            'cnic' => '35202-1234567-9',
            'vehicle_type' => 'Loader Rickshaw',
            'vehicle_reg_no' => 'LHR-7890',
            'is_active' => true,
        ]);

        // Search 'Imran' MUST return Imran Ali
        $resImran = $this->getJson(route('search', ['q' => 'Imran']));
        $resImran->assertOk();
        $dataImran = $resImran->json('results');
        $matchImran = collect($dataImran)->firstWhere('title', 'Imran Ali');
        $this->assertNotNull($matchImran, "Searching 'Imran' MUST return Imran Ali");
        $this->assertSame('Delivery Staff', $matchImran['group']);
        $this->assertSame(route('delivery-staff.edit', $staff), $matchImran['url']);

        // Search by phone
        $resPhone = $this->getJson(route('search', ['q' => '0321-7654321']));
        $resPhone->assertOk();
        $dataPhone = $resPhone->json('results');
        $matchPhone = collect($dataPhone)->firstWhere('title', 'Imran Ali');
        $this->assertNotNull($matchPhone, 'Staff should be found by phone number');

        // Search by vehicle plate
        $resVehicle = $this->getJson(route('search', ['q' => 'LHR-7890']));
        $resVehicle->assertOk();
        $dataVehicle = $resVehicle->json('results');
        $matchVehicle = collect($dataVehicle)->firstWhere('title', 'Imran Ali');
        $this->assertNotNull($matchVehicle, 'Staff should be found by vehicle plate');

        // Search by CNIC
        $resCnic = $this->getJson(route('search', ['q' => '35202-1234567']));
        $resCnic->assertOk();
        $dataCnic = $resCnic->json('results');
        $matchCnic = collect($dataCnic)->firstWhere('title', 'Imran Ali');
        $this->assertNotNull($matchCnic, 'Staff should be found by CNIC');
    }

    /**
     * Test searching truck inward arrivals by challan number, origin, and arrival date.
     */
    public function test_search_truck_inward_arrivals_by_challan_origin_and_arrival_date(): void
    {
        $this->actingAs($this->admin);

        $truck = Truck::create([
            'truck_no' => 'LES-5544',
            'driver_name' => 'Ghulam Abbas',
            'is_active' => true,
        ]);

        $arrivalDate = Carbon::create(2026, 11, 20);
        $arrival = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => $arrivalDate->toDateString(),
            'origin_station' => 'Lahore Central Terminal',
            'driver_name' => 'Ghulam Abbas',
            'driver_phone' => '0311-2233445',
            'challan_no' => 'CH-9021',
            'declared_bilty_count' => 8,
            'actual_bilty_count' => 8,
            'total_freight_amount' => 32000.0,
            'status' => 'finalized',
        ]);

        // Search by challan number
        $resChallan = $this->getJson(route('search', ['q' => 'CH-9021']));
        $resChallan->assertOk();
        $dataChallan = $resChallan->json('results');
        $matchChallan = collect($dataChallan)->firstWhere('group', 'Truck Vouchers');
        $this->assertNotNull($matchChallan, 'Arrival should be found by challan number');
        $this->assertStringContainsString('CH-9021', $matchChallan['title']);
        $this->assertSame(route('truck-arrivals.show', $arrival), $matchChallan['url']);

        // Search by origin station
        $resOrigin = $this->getJson(route('search', ['q' => 'Lahore Central']));
        $resOrigin->assertOk();
        $dataOrigin = $resOrigin->json('results');
        $matchOrigin = collect($dataOrigin)->firstWhere('group', 'Truck Vouchers');
        $this->assertNotNull($matchOrigin, 'Arrival should be found by origin station');
        $this->assertStringContainsString('CH-9021', $matchOrigin['title']);

        // Search by arrival date (both ISO format Y-m-d and year-month)
        $resDate = $this->getJson(route('search', ['q' => '2026-11-20']));
        $resDate->assertOk();
        $dataDate = $resDate->json('results');
        $matchDate = collect($dataDate)->firstWhere('group', 'Truck Vouchers');
        $this->assertNotNull($matchDate, 'Arrival should be found by arrival date');
        $this->assertStringContainsString('CH-9021', $matchDate['title']);
    }

    /**
     * Test searching bilties by manual bilty no, receiver, phone, item, party,
     * and strictly verify the result URL points to truck-arrivals.show (HTML view, NOT raw JSON).
     */
    public function test_search_bilties_and_verify_result_url_is_html_view_not_raw_json(): void
    {
        $this->actingAs($this->admin);

        $truck = Truck::create([
            'truck_no' => 'LES-3322',
            'is_active' => true,
        ]);

        $party = Party::create([
            'name' => 'Faisalabad Textile Mills',
            'phone' => '0345-6677889',
            'city' => 'Faisalabad',
            'is_active' => true,
        ]);

        $arrival = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-8800',
            'declared_bilty_count' => 1,
            'actual_bilty_count' => 1,
            'total_freight_amount' => 8000.0,
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $party->id,
            'manual_bilty_no' => 'BL-7788',
            'receiver_name' => 'Rashid Auto Works',
            'receiver_phone' => '0345-1122334',
            'receiver_address' => 'Circular Road, Sargodha',
            'sender_name' => 'Lahore Hub',
            'item_name' => 'Heavy Truck Bearings',
            'booked_packages' => 6,
            'received_packages' => 6,
            'shortage_packages' => 0,
            'freight_amount' => 7500.0,
            'labour_amount' => 500.0,
            'other_charges' => 0.0,
            'net_amount' => 8000.0,
            'paid_amount' => 0.0,
            'balance_amount' => 8000.0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // 1. Search by manual bilty number
        $resBilty = $this->getJson(route('search', ['q' => 'BL-7788']));
        $resBilty->assertOk();
        $dataBilty = $resBilty->json('results');
        $matchBilty = collect($dataBilty)->firstWhere('group', 'Bilties');
        $this->assertNotNull($matchBilty, 'Bilty should be found by manual bilty number');
        $this->assertSame('Bilty #BL-7788', $matchBilty['title']);
        $this->assertStringContainsString('Rashid Auto Works', $matchBilty['subtitle']);
        $this->assertStringContainsString('Heavy Truck Bearings', $matchBilty['subtitle']);

        // CRITICAL CHECK: Verify URL points to vouchers/truck-arrivals show with bilty_code parameter, NOT raw JSON bilties.show!
        $this->assertTrue(str_contains($matchBilty['url'], 'vouchers/') || str_contains($matchBilty['url'], 'truck-arrivals/'));
        $this->assertStringContainsString('bilty_code=' . $bilty->code, $matchBilty['url']);
        $this->assertStringNotContainsString('/bilties/' . $bilty->id, $matchBilty['url']);
        $this->assertStringNotContainsString('/bilties/' . $bilty->code, $matchBilty['url']);

        // Navigate to the returned URL and verify it renders a clean HTML view (not JSON)
        $htmlResponse = $this->get($matchBilty['url']);
        $htmlResponse->assertOk();
        $contentType = $htmlResponse->headers->get('content-type', '');
        $this->assertStringContainsString('text/html', $contentType, 'Target URL must render an HTML view, not application/json');
        $htmlResponse->assertSee('BL-7788');
        $htmlResponse->assertSee('Rashid Auto Works');

        // 2. Search by receiver name
        $resReceiver = $this->getJson(route('search', ['q' => 'Rashid Auto']));
        $resReceiver->assertOk();
        $matchReceiver = collect($resReceiver->json('results'))->firstWhere('title', 'Bilty #BL-7788');
        $this->assertNotNull($matchReceiver, 'Bilty should be found by receiver name');

        // 3. Search by receiver phone
        $resRPhone = $this->getJson(route('search', ['q' => '0345-1122334']));
        $resRPhone->assertOk();
        $matchRPhone = collect($resRPhone->json('results'))->firstWhere('title', 'Bilty #BL-7788');
        $this->assertNotNull($matchRPhone, 'Bilty should be found by receiver phone');

        // 4. Search by item name
        $resItem = $this->getJson(route('search', ['q' => 'Heavy Truck Bearings']));
        $resItem->assertOk();
        $matchItem = collect($resItem->json('results'))->firstWhere('title', 'Bilty #BL-7788');
        $this->assertNotNull($matchItem, 'Bilty should be found by item description');

        // 5. Search by party name
        $resParty = $this->getJson(route('search', ['q' => 'Faisalabad Textile']));
        $resParty->assertOk();
        $matchParty = collect($resParty->json('results'))->firstWhere('title', 'Bilty #BL-7788');
        $this->assertNotNull($matchParty, 'Bilty should be found by associated party name');
    }

    /**
     * Test searching parties by name, phone, city/address.
     */
    public function test_search_parties_by_name_phone_and_address(): void
    {
        $this->actingAs($this->admin);

        $party = Party::create([
            'name' => 'Madina Cloth House',
            'phone' => '0301-4455667',
            'address' => 'Fatima Jinnah Road Sargodha',
            'city' => 'Sargodha',
            'is_monthly_credit' => false,
            'is_active' => true,
        ]);

        // Search by party name
        $resName = $this->getJson(route('search', ['q' => 'Madina Cloth']));
        $resName->assertOk();
        $matchName = collect($resName->json('results'))->firstWhere('group', 'Parties & Ledgers');
        $this->assertNotNull($matchName, 'Party should be found by name');
        $this->assertSame('Madina Cloth House', $matchName['title']);
        $this->assertSame(route('parties.show', $party), $matchName['url']);

        // Search by party phone
        $resPhone = $this->getJson(route('search', ['q' => '0301-4455667']));
        $resPhone->assertOk();
        $matchPhone = collect($resPhone->json('results'))->firstWhere('title', 'Madina Cloth House');
        $this->assertNotNull($matchPhone, 'Party should be found by phone');

        // Search by party address
        $resAddr = $this->getJson(route('search', ['q' => 'Fatima Jinnah']));
        $resAddr->assertOk();
        $matchAddr = collect($resAddr->json('results'))->firstWhere('title', 'Madina Cloth House');
        $this->assertNotNull($matchAddr, 'Party should be found by address');
    }

    /**
     * Test searching payments by receipt code, transaction_ref, and related manual bilty number.
     */
    public function test_search_payments_by_code_transaction_ref_and_manual_bilty(): void
    {
        $this->actingAs($this->admin);

        $truck = Truck::create([
            'truck_no' => 'LES-7711',
            'is_active' => true,
        ]);

        $party = Party::create([
            'name' => 'Kamran Hardware Store',
            'phone' => '0300-4433221',
            'is_active' => true,
        ]);

        $arrival = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-1122',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $party->id,
            'manual_bilty_no' => 'BL-9911',
            'receiver_name' => 'Kamran Hardware Store',
            'item_name' => 'Steel Pipes',
            'net_amount' => 12500.0,
            'paid_amount' => 12500.0,
            'balance_amount' => 0.0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'delivered',
            'payment_status' => 'paid',
        ]);

        $payment = Payment::create([
            'bilty_id' => $bilty->id,
            'party_id' => $party->id,
            'received_by_user_id' => $this->admin->id,
            'amount' => 12500.0,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
            'transaction_ref' => 'TXN-MEEZAN-9988',
            'notes' => 'Settled via online transfer',
        ]);

        // Search by receipt / payment code
        $resCode = $this->getJson(route('search', ['q' => $payment->code]));
        $resCode->assertOk();
        $matchCode = collect($resCode->json('results'))->firstWhere('group', 'Payments');
        $this->assertNotNull($matchCode, 'Payment should be found by payment code');
        $this->assertStringContainsString($payment->code, $matchCode['title']);
        $this->assertSame(route('payments.index', ['search' => $payment->code]), $matchCode['url']);

        // Search by transaction reference
        $resTxn = $this->getJson(route('search', ['q' => 'TXN-MEEZAN-9988']));
        $resTxn->assertOk();
        $matchTxn = collect($resTxn->json('results'))->firstWhere('group', 'Payments');
        $this->assertNotNull($matchTxn, 'Payment should be found by transaction reference');
        $this->assertStringContainsString($payment->code, $matchTxn['title']);

        // Search by related manual bilty number
        $resBiltyNo = $this->getJson(route('search', ['q' => 'BL-9911']));
        $resBiltyNo->assertOk();
        $matchPaymentBilty = collect($resBiltyNo->json('results'))->firstWhere('group', 'Payments');
        $this->assertNotNull($matchPaymentBilty, 'Payment should be indexed by related manual bilty number');
        $this->assertStringContainsString($payment->code, $matchPaymentBilty['title']);
    }

    /**
     * Test searching navigation pages and reports.
     */
    public function test_search_navigation_pages_and_reports(): void
    {
        $this->actingAs($this->admin);

        // Search 'Bilty Register'
        $resBiltyReg = $this->getJson(route('search', ['q' => 'Bilty Register']));
        $resBiltyReg->assertOk();
        $matchBiltyReg = collect($resBiltyReg->json('results'))->firstWhere('title', 'Bilty Register');
        $this->assertNotNull($matchBiltyReg, 'Bilty Register should appear in navigation results');
        $this->assertSame(route('bilties.index'), $matchBiltyReg['url']);
        $this->assertSame('Navigation', $matchBiltyReg['group']);

        // Search 'Users Management' (Admin)
        $resUsers = $this->getJson(route('search', ['q' => 'Users Management']));
        $resUsers->assertOk();
        $matchUsers = collect($resUsers->json('results'))->firstWhere('title', 'Users Management');
        $this->assertNotNull($matchUsers, 'Users Management should be accessible to Admin in navigation search');
        $this->assertSame(route('users.index'), $matchUsers['url']);

        // Search 'Database Backups' (Admin)
        $resBackups = $this->getJson(route('search', ['q' => 'Database Backups']));
        $resBackups->assertOk();
        $matchBackups = collect($resBackups->json('results'))->firstWhere('title', 'Database Backups');
        $this->assertNotNull($matchBackups, 'Database Backups should be accessible to Admin in navigation search');
        $this->assertSame(route('backups.index'), $matchBackups['url']);
    }

    /**
     * Test non-admin user cannot see sensitive system navigation pages (Users, Backups).
     */
    public function test_search_non_admin_does_not_see_sensitive_system_nav_links(): void
    {
        $cashier = User::create([
            'name' => 'Tariq Cashier',
            'email' => 'tariq@demodelivery.test',
            'username' => 'tariq',
            'role' => 'Cashier',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);

        $this->actingAs($cashier);

        // Non-admin searches 'Users'
        $resUsers = $this->getJson(route('search', ['q' => 'Users']));
        $resUsers->assertOk();
        $matchUsers = collect($resUsers->json('results'))->firstWhere('title', 'Users Management');
        $this->assertNull($matchUsers, 'Non-admin MUST NOT see Users Management in search results');

        // Non-admin searches 'Backups'
        $resBackups = $this->getJson(route('search', ['q' => 'Backups']));
        $resBackups->assertOk();
        $matchBackups = collect($resBackups->json('results'))->firstWhere('title', 'Database Backups');
        $this->assertNull($matchBackups, 'Non-admin MUST NOT see Database Backups in search results');
    }

    /**
     * Test empty search queries return empty result sets with 200 OK.
     */
    public function test_empty_search_query_returns_empty_results(): void
    {
        $this->actingAs($this->admin);

        $resEmpty = $this->getJson(route('search', ['q' => '']));
        $resEmpty->assertOk();
        $resEmpty->assertJson(['results' => []]);

        $resWhitespace = $this->getJson(route('search', ['q' => '   ']));
        $resWhitespace->assertOk();
        $resWhitespace->assertJson(['results' => []]);
    }

    /**
     * Test unauthenticated guest request to /search redirects to login.
     */
    public function test_unauthenticated_user_cannot_access_search(): void
    {
        $response = $this->get(route('search', ['q' => 'Trucks']));
        $response->assertRedirect(route('login'));
    }
}
