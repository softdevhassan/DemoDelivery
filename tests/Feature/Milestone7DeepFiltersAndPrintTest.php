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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Milestone7DeepFiltersAndPrintTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Truck $defaultTruck;
    protected TruckArrival $defaultArrival;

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

        $this->defaultTruck = Truck::create([
            'truck_no' => 'TK-DEFAULT',
            'driver_name' => 'Default Driver',
            'is_active' => true,
        ]);

        $this->defaultArrival = TruckArrival::create([
            'truck_id' => $this->defaultTruck->id,
            'challan_no' => 'CH-DEFAULT',
            'arrival_date' => '2026-05-15',
            'status' => 'completed',
        ]);
    }

    /**
     * Test Truck Arrivals index supports from_date/to_date filters and Print Manifests button.
     */
    public function test_truck_arrivals_deep_filters_and_print_manifests(): void
    {
        $inRange = TruckArrival::create([
            'truck_id' => $this->defaultTruck->id,
            'challan_no' => 'CH-IN-RANGE',
            'arrival_date' => '2026-05-15',
            'status' => 'completed',
        ]);

        $outOfRange = TruckArrival::create([
            'truck_id' => $this->defaultTruck->id,
            'challan_no' => 'CH-OUT-RANGE',
            'arrival_date' => '2026-01-10',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->admin)->get(route('truck-arrivals.index', [
            'from_date' => '2026-05-01',
            'to_date' => '2026-05-31',
        ]));

        $response->assertOk();
        $response->assertSee('CH-IN-RANGE');
        $response->assertDontSee('CH-OUT-RANGE');

        // Check Print button and window.openPrint()
        $response->assertSee('<span>Print</span>', false);
        $response->assertSee('window.openPrint', false);

        // Check filter form inputs
        $response->assertSee('name="from_date"', false);
        $response->assertSee('name="to_date"', false);
    }

    /**
     * Test Parties index supports from_date/to_date on created_at, Print Directory button, and Print Statement row action.
     */
    public function test_parties_deep_filters_and_print_directory(): void
    {
        $partyA = Party::create([
            'name' => 'Alpha Corporation',
            'phone' => '03000000000',
            'address' => 'Lahore',
            'is_active' => true,
            'is_monthly_credit' => true,
        ]);
        DB::table('parties')->where('id', $partyA->id)->update(['created_at' => '2026-04-10 12:00:00']);

        $partyB = Party::create([
            'name' => 'Beta Traders',
            'phone' => '03110000000',
            'address' => 'Karachi',
            'is_active' => true,
            'is_monthly_credit' => false,
        ]);
        DB::table('parties')->where('id', $partyB->id)->update(['created_at' => '2026-01-10 12:00:00']);

        $response = $this->actingAs($this->admin)->get(route('parties.index', [
            'from_date' => '2026-04-01',
            'to_date' => '2026-04-30',
        ]));

        $response->assertOk();
        $response->assertSee('Alpha Corporation');
        $response->assertDontSee('Beta Traders');

        // Check Print button in header
        $response->assertSee('Print');
        $response->assertSee('window.openPrint', false);

        // Check filter inputs
        $response->assertSee('name="from_date"', false);
        $response->assertSee('name="to_date"', false);

        // Check row action Print Statement button calling print.party-ledger.a4
        $expectedPrintUrl = route('print.party-ledger.a4', $partyA->code);
        $response->assertSee($expectedPrintUrl, false);
        $response->assertSee('Print Monthly Statement');
    }

    /**
     * Test party show view forwards active date filter parameters to print statement button.
     */
    public function test_party_show_print_button_forwards_date_parameters(): void
    {
        $party = Party::create([
            'name' => 'Gamma Logistics',
            'phone' => '03211112233',
            'is_active' => true,
            'is_monthly_credit' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('parties.show', [
            'party' => $party,
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-31',
        ]));

        $response->assertOk();
        $response->assertSee('start_date=2026-03-01');
        $response->assertSee('end_date=2026-03-31');
    }

    /**
     * Test Delivery Staff index supports from_date/to_date on created_at and Print Roster button.
     */
    public function test_delivery_staff_deep_filters_and_print_roster(): void
    {
        $staffA = DeliveryStaff::create([
            'name' => 'Tariq Rider',
            'phone' => '03331112233',
            'is_active' => true,
        ]);
        DB::table('delivery_staff')->where('id', $staffA->id)->update(['created_at' => '2026-06-15 10:00:00']);

        $staffB = DeliveryStaff::create([
            'name' => 'Rashid Rider',
            'phone' => '03334445566',
            'is_active' => true,
        ]);
        DB::table('delivery_staff')->where('id', $staffB->id)->update(['created_at' => '2026-02-15 10:00:00']);

        $response = $this->actingAs($this->admin)->get(route('delivery-staff.index', [
            'from_date' => '2026-06-01',
            'to_date' => '2026-06-30',
        ]));

        $response->assertOk();
        $response->assertSee('Tariq Rider');
        $response->assertDontSee('Rashid Rider');

        // Check Print button
        $response->assertSee('Print');
        $response->assertSee('window.openPrint', false);

        // Check filter form inputs
        $response->assertSee('name="from_date"', false);
        $response->assertSee('name="to_date"', false);
    }

    /**
     * Test Trucks fleet index supports from_date/to_date on created_at and Print Fleet button.
     */
    public function test_trucks_deep_filters_and_print_fleet(): void
    {
        $truckA = Truck::create([
            'truck_no' => 'LX-2026',
            'driver_name' => 'Kamran',
            'is_active' => true,
        ]);
        DB::table('trucks')->where('id', $truckA->id)->update(['created_at' => '2026-07-10 10:00:00']);

        $truckB = Truck::create([
            'truck_no' => 'LX-1999',
            'driver_name' => 'Suleman',
            'is_active' => true,
        ]);
        DB::table('trucks')->where('id', $truckB->id)->update(['created_at' => '2026-01-10 10:00:00']);

        $response = $this->actingAs($this->admin)->get(route('trucks.index', [
            'from_date' => '2026-07-01',
            'to_date' => '2026-07-31',
        ]));

        $response->assertOk();
        $response->assertSee('LX-2026');
        $response->assertDontSee('LX-1999');

        // Check Print button
        $response->assertSee('Print');
        $response->assertSee('window.openPrint', false);

        // Check filter form inputs
        $response->assertSee('name="from_date"', false);
        $response->assertSee('name="to_date"', false);
    }

    /**
     * Test Payments index supports from_date/to_date on payment_date, Print Cash Register, and consignee party link.
     */
    public function test_payments_deep_filters_and_consignee_party_link(): void
    {
        $party = Party::create([
            'name' => 'Zubair Cloth House',
            'phone' => '03009998877',
            'is_active' => true,
            'is_monthly_credit' => false,
        ]);

        $biltyWithParty = Bilty::create([
            'truck_arrival_id' => $this->defaultArrival->id,
            'manual_bilty_no' => '9901',
            'receiver_name' => 'Zubair Cloth House',
            'receiver_phone' => '03009998877',
            'party_id' => $party->id,
            'item_name' => 'Fabric Rolls',
            'booked_packages' => 10,
            'received_packages' => 10,
            'freight_amount' => 5000,
            'net_amount' => 5000,
            'paid_amount' => 5000,
            'balance_amount' => 0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'delivered',
            'payment_status' => 'paid',
        ]);

        $paymentInRange = Payment::create([
            'bilty_id' => $biltyWithParty->id,
            'party_id' => $party->id,
            'received_by_user_id' => $this->admin->id,
            'payment_date' => '2026-08-15',
            'payment_method' => 'cash',
            'amount' => 5000,
        ]);

        $paymentOutOfRange = Payment::create([
            'bilty_id' => $biltyWithParty->id,
            'party_id' => $party->id,
            'received_by_user_id' => $this->admin->id,
            'payment_date' => '2026-01-15',
            'payment_method' => 'cash',
            'amount' => 2000,
        ]);

        $response = $this->actingAs($this->admin)->get(route('payments.index', [
            'from_date' => '2026-08-01',
            'to_date' => '2026-08-31',
        ]));

        $response->assertOk();
        $response->assertSee('5,000.00');
        $response->assertDontSee('2,000.00');

        // Check Print button
        $response->assertSee('Print');
        $response->assertSee('window.openPrint', false);

        // Check filter form inputs
        $response->assertSee('name="from_date"', false);
        $response->assertSee('name="to_date"', false);

        // Check that consignee name links to party show route
        $partyUrl = route('parties.show', $party);
        $response->assertSee($partyUrl, false);
        $response->assertSee('Zubair Cloth House');
    }

    /**
     * Test Bilty Register consignee deduplication: consignee name is accent link to party, no redundant second pill.
     */
    public function test_bilty_register_consignee_deduplication(): void
    {
        $party = Party::create([
            'name' => 'Haji Kareem & Sons',
            'phone' => '03225556677',
            'is_active' => true,
            'is_monthly_credit' => true,
        ]);

        $biltyWithParty = Bilty::create([
            'truck_arrival_id' => $this->defaultArrival->id,
            'manual_bilty_no' => '5544',
            'receiver_name' => 'Haji Kareem & Sons',
            'receiver_phone' => '03225556677',
            'party_id' => $party->id,
            'item_name' => 'Hardware Goods',
            'booked_packages' => 20,
            'received_packages' => 20,
            'freight_amount' => 8000,
            'net_amount' => 8000,
            'paid_amount' => 0,
            'balance_amount' => 8000,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $biltyWithoutParty = Bilty::create([
            'truck_arrival_id' => $this->defaultArrival->id,
            'manual_bilty_no' => '5545',
            'receiver_name' => 'Walk-in Customer Kashif',
            'receiver_phone' => '03110009988',
            'party_id' => null,
            'item_name' => 'Plastic Pipes',
            'booked_packages' => 5,
            'received_packages' => 5,
            'freight_amount' => 2000,
            'net_amount' => 2000,
            'paid_amount' => 2000,
            'balance_amount' => 0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'delivered',
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)->get(route('reports.bilty-register'));
        $response->assertOk();

        // 1. Linked bilty has receiver_name rendered as an accent link to party show
        $partyUrl = route('parties.show', $party);
        $response->assertSee($partyUrl, false);
        $response->assertSee('title="View Party Account Ledger (' . $party->code . ')"', false);

        // 2. Redundant second pill with bg-indigo-500/10 must NOT exist
        $response->assertDontSee('bg-indigo-500/10 text-indigo-500', false);

        // 3. Unlinked bilty renders plain text div
        $response->assertSee('Walk-in Customer Kashif');
    }
}
