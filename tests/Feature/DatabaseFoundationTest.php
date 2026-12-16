<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DummyDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_all_foundation_tables(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DummyDataSeeder::class);

        // 1. Verify default admin user
        $admin = User::where('email', 'demo.manager@demodelivery.test')->first();
        $this->assertNotNull($admin);
        $this->assertTrue(Hash::check('admin123', $admin->password));

        // 2. Verify trucks
        $this->assertGreaterThanOrEqual(4, Truck::count());
        $this->assertDatabaseHas('trucks', ['truck_no' => 'LES-4521']);
        $this->assertDatabaseHas('trucks', ['truck_no' => 'TKA-8812']);

        // 3. Verify delivery staff
        $this->assertGreaterThanOrEqual(4, DeliveryStaff::count());
        $this->assertDatabaseHas('delivery_staff', ['name' => 'Tariq Mehmood']);
        $this->assertDatabaseHas('delivery_staff', ['name' => 'Imran Ali']);

        // 4. Verify parties including monthly credit parties
        $this->assertGreaterThanOrEqual(6, Party::count());
        $this->assertDatabaseHas('parties', [
            'name' => 'Al-Karam Fabrics',
            'is_monthly_credit' => true,
        ]);
        $this->assertDatabaseHas('parties', [
            'name' => 'Sitara Auto Spares',
            'is_monthly_credit' => true,
        ]);
        $this->assertDatabaseHas('parties', [
            'name' => 'Chenab Garments',
            'is_monthly_credit' => true,
        ]);

        // 5. Verify truck arrivals
        $this->assertGreaterThanOrEqual(2, TruckArrival::count());
        $this->assertDatabaseHas('truck_arrivals', ['challan_no' => 'LHR-2611-01']);
        $this->assertDatabaseHas('truck_arrivals', ['challan_no' => 'LHR-2611-02']);

        // 6. Verify bilties
        $this->assertGreaterThanOrEqual(30, Bilty::count());

        // 7. Verify delivery assignments
        $this->assertGreaterThan(0, DeliveryAssignment::count());

        // 8. Verify payments
        $this->assertGreaterThan(0, Payment::count());
    }

    public function test_route_model_binding_uses_code(): void
    {
        $this->assertSame('code', (new Truck())->getRouteKeyName());
        $this->assertSame('code', (new Party())->getRouteKeyName());
        $this->assertSame('code', (new DeliveryStaff())->getRouteKeyName());
        $this->assertSame('code', (new TruckArrival())->getRouteKeyName());
        $this->assertSame('code', (new Bilty())->getRouteKeyName());
        $this->assertSame('code', (new DeliveryAssignment())->getRouteKeyName());
        $this->assertSame('code', (new Payment())->getRouteKeyName());
    }

    public function test_bilty_package_shortages_are_tracked_accurately(): void
    {
        $truck = Truck::factory()->create();
        $arrival = TruckArrival::factory()->finalized()->create(['truck_id' => $truck->id]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => '99001',
            'receiver_name' => 'Test Consignee',
            'item_name' => 'Cloth Bales',
            'booked_packages' => 10,
            'received_packages' => 7,
            'freight_amount' => 1000.0,
            'labour_amount' => 50.0,
            'other_charges' => 20.0,
            'payment_type' => 'to_pay',
        ]);

        $this->assertSame(3, $bilty->shortage_packages);
        $this->assertEquals(1070.0, $bilty->net_amount);
        $this->assertEquals(1070.0, $bilty->balance_amount);
        $this->assertSame('unpaid', $bilty->payment_status);
    }

    public function test_bilty_record_payment_updates_balance_and_status(): void
    {
        $truck = Truck::factory()->create();
        $arrival = TruckArrival::factory()->finalized()->create(['truck_id' => $truck->id]);
        $staff = DeliveryStaff::factory()->create();

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => '99002',
            'receiver_name' => 'Cash Customer',
            'item_name' => 'Machine Parts',
            'booked_packages' => 5,
            'received_packages' => 5,
            'freight_amount' => 5000.0,
            'labour_amount' => 0.0,
            'other_charges' => 0.0,
            'payment_type' => 'to_pay',
        ]);

        $this->assertEquals(5000.0, $bilty->balance_amount);
        $this->assertSame('unpaid', $bilty->payment_status);

        // 1. Partial payment of Rs 2,000
        $payment1 = $bilty->recordPayment(
            amount: 2000.0,
            method: 'cash',
            staffId: $staff->id,
            notes: 'First installment'
        );

        $bilty->refresh();
        $this->assertNotNull($payment1->code);
        $this->assertStringStartsWith('PY', $payment1->code);
        $this->assertEquals(2000.0, $bilty->paid_amount);
        $this->assertEquals(3000.0, $bilty->balance_amount);
        $this->assertSame('partial', $bilty->payment_status);

        // 2. Final payment of Rs 3,000
        $bilty->recordPayment(
            amount: 3000.0,
            method: 'cash',
            staffId: $staff->id,
            notes: 'Final installment'
        );

        $bilty->refresh();
        $this->assertEquals(5000.0, $bilty->paid_amount);
        $this->assertEquals(0.0, $bilty->balance_amount);
        $this->assertSame('paid', $bilty->payment_status);
    }

    public function test_bilty_overpayment_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $truck = Truck::factory()->create();
        $arrival = TruckArrival::factory()->finalized()->create(['truck_id' => $truck->id]);

        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => '99003',
            'receiver_name' => 'Overpayer',
            'item_name' => 'Spares',
            'booked_packages' => 1,
            'received_packages' => 1,
            'freight_amount' => 1000.0,
            'payment_type' => 'to_pay',
        ]);

        // Attempt to pay 1,500 on 1,000 balance
        $bilty->recordPayment(1500.0);
    }

    public function test_relationships_are_correctly_navigable(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DummyDataSeeder::class);

        $arrival = TruckArrival::with(['truck', 'bilties.payments', 'bilties.deliveryAssignments.staff'])->first();
        $this->assertNotNull($arrival);
        $this->assertInstanceOf(Truck::class, $arrival->truck);
        $this->assertNotEmpty($arrival->bilties);

        $biltyWithStaff = $arrival->bilties->first(fn ($b) => $b->deliveryAssignments->isNotEmpty());
        $this->assertNotNull($biltyWithStaff);
        $this->assertNotEmpty($biltyWithStaff->deliveryAssignments->first()->staff);
    }
}
