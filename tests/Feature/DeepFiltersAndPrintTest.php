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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DeepFiltersAndPrintTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;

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

        $this->operator = User::create([
            'name' => 'General Operator',
            'email' => 'operator@demodelivery.test',
            'username' => 'operator',
            'role' => 'Operator',
            'status' => 'Active',
            'password' => Hash::make('password123'),
        ]);
    }

    /**
     * Test from_date and to_date filtering on Truck Arrivals index.
     */
    public function test_truck_arrivals_filter_by_from_date_and_to_date(): void
    {
        $truck = Truck::create([
            'truck_no' => 'TK-FLT-01',
            'driver_name' => 'Rasheed',
            'is_active' => true,
        ]);

        $arrivalOct = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => '2026-10-15',
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-OCT-991',
            'status' => 'finalized',
        ]);

        $arrivalNov = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => '2026-11-15',
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-NOV-992',
            'status' => 'finalized',
        ]);

        $response = $this->actingAs($this->admin)->get(route('truck-arrivals.index', [
            'from_date' => '2026-11-01',
            'to_date' => '2026-11-30',
        ]));

        $response->assertStatus(200);
        $response->assertSee('CH-NOV-992');
        $response->assertDontSee('CH-OCT-991');
    }

    /**
     * Test from_date and to_date filtering on Parties master index.
     */
    public function test_parties_filter_by_from_date_and_to_date(): void
    {
        $partyOct = Party::create([
            'name' => 'Alpha October Fabrics',
            'phone' => '0300-1110001',
            'city' => 'Sargodha',
            'is_active' => true,
        ]);
        $partyOct->created_at = Carbon::parse('2026-10-10 12:00:00');
        $partyOct->save();

        $partyNov = Party::create([
            'name' => 'Beta November Textiles',
            'phone' => '0300-2220002',
            'city' => 'Sargodha',
            'is_active' => true,
        ]);
        $partyNov->created_at = Carbon::parse('2026-11-10 12:00:00');
        $partyNov->save();

        $response = $this->actingAs($this->admin)->get(route('parties.index', [
            'from_date' => '2026-11-01',
            'to_date' => '2026-11-30',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Beta November Textiles');
        $response->assertDontSee('Alpha October Fabrics');
    }

    /**
     * Test from_date and to_date filtering on Delivery Staff index.
     */
    public function test_delivery_staff_filter_by_from_date_and_to_date(): void
    {
        $staffOct = DeliveryStaff::create([
            'name' => 'Tariq October Staff',
            'phone' => '0311-1110001',
            'cnic' => '35201-1110001-1',
            'vehicle_type' => 'Bike',
            'vehicle_reg_no' => 'LE-1001',
            'is_active' => true,
        ]);
        $staffOct->created_at = Carbon::parse('2026-10-10 12:00:00');
        $staffOct->save();

        $staffNov = DeliveryStaff::create([
            'name' => 'Salman November Staff',
            'phone' => '0311-2220002',
            'cnic' => '35201-2220002-2',
            'vehicle_type' => 'Rikshaw',
            'vehicle_reg_no' => 'LE-2002',
            'is_active' => true,
        ]);
        $staffNov->created_at = Carbon::parse('2026-11-10 12:00:00');
        $staffNov->save();

        $response = $this->actingAs($this->admin)->get(route('delivery-staff.index', [
            'from_date' => '2026-11-01',
            'to_date' => '2026-11-30',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Salman November Staff');
        $response->assertDontSee('Tariq October Staff');
    }

    /**
     * Test from_date and to_date filtering on Trucks index.
     */
    public function test_trucks_filter_by_from_date_and_to_date(): void
    {
        $truckOct = Truck::create([
            'truck_no' => 'TK-OCT-777',
            'driver_name' => 'Driver Oct',
            'is_active' => true,
        ]);
        $truckOct->created_at = Carbon::parse('2026-10-10 12:00:00');
        $truckOct->save();

        $truckNov = Truck::create([
            'truck_no' => 'TK-NOV-888',
            'driver_name' => 'Driver Nov',
            'is_active' => true,
        ]);
        $truckNov->created_at = Carbon::parse('2026-11-10 12:00:00');
        $truckNov->save();

        $response = $this->actingAs($this->admin)->get(route('trucks.index', [
            'from_date' => '2026-11-01',
            'to_date' => '2026-11-30',
        ]));

        $response->assertStatus(200);
        $response->assertSee('TK-NOV-888');
        $response->assertDontSee('TK-OCT-777');
    }

    /**
     * Test from_date and to_date filtering on Payments collection index.
     */
    public function test_payments_filter_by_from_date_and_to_date(): void
    {
        $truck = Truck::create([
            'truck_no' => 'TK-PAY-01',
            'driver_name' => 'Akram',
            'is_active' => true,
        ]);

        $arrival = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => '2026-11-01',
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-PAY-01',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => '5501',
            'receiver_name' => 'Test Receiver',
            'item_name' => 'Hardware',
            'booked_packages' => 5,
            'received_packages' => 5,
            'net_amount' => 5000.0,
            'paid_amount' => 3000.0,
            'balance_amount' => 2000.0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'partial',
        ]);

        $paymentOct = Payment::create([
            'bilty_id' => $bilty->id,
            'received_by_user_id' => $this->admin->id,
            'amount' => 1500.0,
            'payment_date' => '2026-10-15',
            'payment_method' => 'cash',
            'transaction_ref' => 'REF-OCT-PAYMENT-991',
        ]);

        $paymentNov = Payment::create([
            'bilty_id' => $bilty->id,
            'received_by_user_id' => $this->admin->id,
            'amount' => 1500.0,
            'payment_date' => '2026-11-15',
            'payment_method' => 'cash',
            'transaction_ref' => 'REF-NOV-PAYMENT-992',
        ]);

        $response = $this->actingAs($this->admin)->get(route('payments.index', [
            'from_date' => '2026-11-01',
            'to_date' => '2026-11-30',
        ]));

        $response->assertStatus(200);
        $response->assertSee('REF-NOV-PAYMENT-992');
        $response->assertDontSee('REF-OCT-PAYMENT-991');
    }

    /**
     * Test from_date and to_date filtering on Bilties index (/bilties).
     */
    public function test_bilties_filter_by_from_date_and_to_date(): void
    {
        $truck = Truck::create([
            'truck_no' => 'TK-BILTY-01',
            'driver_name' => 'Nawaz',
            'is_active' => true,
        ]);

        $arrivalOct = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => '2026-10-15',
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-BOCT-01',
            'status' => 'finalized',
        ]);

        $biltyOct = Bilty::create([
            'truck_arrival_id' => $arrivalOct->id,
            'manual_bilty_no' => 'OCT-BILTY-101',
            'receiver_name' => 'October Consignee',
            'item_name' => 'October Parts',
            'booked_packages' => 8,
            'received_packages' => 8,
            'net_amount' => 8000.0,
            'paid_amount' => 0.0,
            'balance_amount' => 8000.0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $arrivalNov = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => '2026-11-15',
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-BNOV-02',
            'status' => 'finalized',
        ]);

        $biltyNov = Bilty::create([
            'truck_arrival_id' => $arrivalNov->id,
            'manual_bilty_no' => 'NOV-BILTY-202',
            'receiver_name' => 'November Consignee',
            'item_name' => 'November Auto Parts',
            'booked_packages' => 14,
            'received_packages' => 14,
            'net_amount' => 14000.0,
            'paid_amount' => 0.0,
            'balance_amount' => 14000.0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->admin)->get(route('bilties.index', [
            'from_date' => '2026-11-01',
            'to_date' => '2026-11-30',
        ]));

        $response->assertStatus(200);
        $response->assertSee('NOV-BILTY-202');
        $response->assertDontSee('OCT-BILTY-101');
    }

    /**
     * Test party ledger statement print route renders successfully.
     */
    public function test_party_ledger_statement_print_route_renders_successfully(): void
    {
        $party = Party::create([
            'name' => 'Haji Kareem & Sons Traders',
            'phone' => '0300-9988776',
            'city' => 'Sargodha',
            'is_monthly_credit' => true,
            'balance' => 25000.00,
            'is_active' => true,
        ]);

        $truck = Truck::create([
            'truck_no' => 'TK-LDG-01',
            'driver_name' => 'Kareem Driver',
            'is_active' => true,
        ]);

        $arrival = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-LDG-01',
            'status' => 'finalized',
        ]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $party->id,
            'manual_bilty_no' => 'LDG-7711',
            'receiver_name' => 'Haji Kareem & Sons Traders',
            'item_name' => 'Cotton Rolls',
            'booked_packages' => 20,
            'received_packages' => 20,
            'net_amount' => 25000.0,
            'paid_amount' => 0.0,
            'balance_amount' => 25000.0,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'delivered',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->admin)->get(route('print.party-ledger.a4', $party->code));

        $response->assertStatus(200);
        $response->assertSee('Haji Kareem & Sons Traders');
        $response->assertSee('LDG-7711');
        $response->assertSee('Party Ledger Statement');
    }

    /**
     * Test consignee party link rendering (linked to party show vs plain text).
     */
    public function test_consignee_party_link_rendering_in_bilty_register(): void
    {
        $party = Party::create([
            'name' => 'Linked Registered Merchant',
            'phone' => '0300-5544332',
            'city' => 'Sargodha',
            'is_active' => true,
        ]);

        $truck = Truck::create([
            'truck_no' => 'TK-LINK-01',
            'driver_name' => 'Driver Link',
            'is_active' => true,
        ]);

        $arrival = TruckArrival::create([
            'truck_id' => $truck->id,
            'arrival_date' => now()->toDateString(),
            'origin_station' => 'Lahore',
            'challan_no' => 'CH-LNK-01',
            'status' => 'finalized',
        ]);

        // Linked Bilty
        $biltyLinked = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => $party->id,
            'manual_bilty_no' => 'LNK-1111',
            'receiver_name' => 'Linked Consignee VIP',
            'item_name' => 'Electronics',
            'booked_packages' => 10,
            'received_packages' => 10,
            'net_amount' => 10000.0,
            'paid_amount' => 0.0,
            'balance_amount' => 10000.0,
            'payment_type' => 'monthly_credit',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        // Unlinked Walk-In Bilty
        $biltyWalkIn = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'party_id' => null,
            'manual_bilty_no' => 'WLK-2222',
            'receiver_name' => 'Unlinked WalkIn Customer',
            'item_name' => 'Shoes Box',
            'booked_packages' => 2,
            'received_packages' => 2,
            'net_amount' => 2000.0,
            'paid_amount' => 0.0,
            'balance_amount' => 2000.0,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->admin)->get(route('bilties.index'));

        $response->assertStatus(200);

        // Linked party has anchor link to parties.show
        $partyUrl = route('parties.show', $party);
        $response->assertSee($partyUrl, false);
        $response->assertSee('Linked Registered Merchant');

        // Unlinked party has receiver name displayed as plain text
        $response->assertSee('Unlinked WalkIn Customer');
    }

    /**
     * Test SettingController::update blocks non-admin users and allows admin.
     */
    public function test_setting_controller_update_requires_admin_privilege(): void
    {
        $payload = [
            'brand_name' => 'Demo Delivery Logistics Co.',
            'sender_city' => 'Lahore',
            'receiver_city' => 'Sargodha',
            'office_address' => 'Grain Market, Sargodha',
            'lahore_address' => 'Badami Bagh, Lahore',
            'local_phone' => '048-3721234',
            'lahore_phone' => '042-37721234',
            'email' => 'contact@demodelivery.test',
            'default_labour_cost' => 50.00,
            'default_local_delivery_cost' => 100.00,
        ];

        // Non-admin operator receives 403 Forbidden
        $responseForbidden = $this->actingAs($this->operator)->post(route('settings.update'), $payload);
        $responseForbidden->assertStatus(403);

        // System Admin receives 302 Redirect with success flash
        $responseAdmin = $this->actingAs($this->admin)->post(route('settings.update'), $payload);
        $responseAdmin->assertRedirect(route('settings.index'));
        $responseAdmin->assertSessionHas('success');
    }
}
