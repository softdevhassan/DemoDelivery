<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bilty;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BiltyPrintAndReprintTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Vendor $vendor;

    protected Truck $truck;

    protected TruckArrival $arrival;

    protected Bilty $bilty;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->seed(DatabaseSeeder::class);

        $this->admin = User::firstOrFail();

        $this->vendor = Vendor::create([
            'name' => 'Al-Makkah Goods Transport',
            'phone' => '03000000000',
            'city' => 'Lahore',
            'status' => 'active',
        ]);

        $this->truck = Truck::create([
            'truck_no' => 'TK-9876',
            'is_active' => true,
        ]);

        $this->arrival = TruckArrival::create([
            'truck_id' => $this->truck->id,
            'vendor_id' => $this->vendor->id,
            'arrival_date' => Carbon::now()->toDateString(),
            'origin_station' => 'Lahore',
            'status' => 'finalized',
        ]);

        $this->bilty = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'manual_bilty_no' => '54321',
            'receiver_name' => 'Hamza Traders',
            'receiver_phone' => '03217654321',
            'sender_name' => 'Malik Fabrics',
            'item_name' => 'Cotton Rolls',
            'booked_packages' => 20,
            'received_packages' => 20,
            'freight_amount' => 5000.00,
            'net_amount' => 5000.00,
            'balance_amount' => 5000.00,
            'payment_type' => 'to_pay',
            'delivery_status' => 'in_warehouse',
            'payment_status' => 'unpaid',
            'print_count' => 0,
            'printed_at' => null,
        ]);
    }

    /**
     * Test 1: Bilty starts with zero print count and not printed.
     */
    public function test_bilty_starts_with_zero_print_count_and_not_printed(): void
    {
        $this->assertSame(0, (int) $this->bilty->print_count);
        $this->assertNull($this->bilty->printed_at);
        $this->assertFalse($this->bilty->isPrinted());
    }

    /**
     * Test 2: Single bilty print renders single document and records print.
     */
    public function test_single_bilty_print_renders_single_document_and_records_print(): void
    {
        $response = $this->actingAs($this->admin)->get(route('print.bilty.a4', $this->bilty->code));

        $response->assertOk();
        $response->assertViewIs('print.a4-single-bilty');
        $response->assertViewHas('isReprint', false);

        $this->bilty->refresh();
        $this->assertSame(1, (int) $this->bilty->print_count);
        $this->assertNotNull($this->bilty->printed_at);
        $this->assertTrue($this->bilty->isPrinted());
    }

    /**
     * Test 3: Second bilty print marks as reprint and increments count.
     */
    public function test_second_bilty_print_marks_as_reprint_and_increments_count(): void
    {
        // First print
        $this->actingAs($this->admin)->get(route('print.bilty.a4', $this->bilty->code))->assertOk();
        $this->bilty->refresh();
        $this->assertSame(1, (int) $this->bilty->print_count);

        // Second print
        $response = $this->actingAs($this->admin)->get(route('print.bilty.a4', $this->bilty->code));

        $response->assertOk();
        $this->bilty->refresh();
        $this->assertSame(2, (int) $this->bilty->print_count);
        $response->assertViewHas('isReprint', true);

        $content = $response->getContent();
        $containsReprintNotice = str_contains($content, 'RE-PRINT') || str_contains($content, 'DUPLICATE COPY');
        $this->assertTrue(
            $containsReprintNotice,
            'Failed asserting that print view contains RE-PRINT or DUPLICATE COPY notice'
        );
    }

    /**
     * Test 4: Mark printed AJAX endpoint increments count.
     */
    public function test_mark_printed_ajax_endpoint_increments_count(): void
    {
        // Set count to 2 so the mark-printed endpoint increments to 3
        $this->bilty->update(['print_count' => 2, 'printed_at' => Carbon::now()]);

        $response = $this->actingAs($this->admin)->postJson(route('bilties.mark-printed', $this->bilty->code));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'print_count' => 3,
        ]);
        $response->assertJsonStructure([
            'success',
            'print_count',
        ]);

        $this->bilty->refresh();
        $this->assertSame(3, (int) $this->bilty->print_count);
    }

    /**
     * Test 5: Combined bill with mixed parties displays party column and no single customer heading.
     */
    public function test_combined_bill_print_with_mixed_parties_shows_party_column_and_no_single_customer_heading(): void
    {
        $party1 = \App\Models\Party::create([
            'code' => 'PT-MIX-1',
            'name' => 'Al-Rehman Steel',
            'phone' => '03001112233',
            'balance' => 0.00,
            'is_active' => true,
        ]);

        $party2 = \App\Models\Party::create([
            'code' => 'PT-MIX-2',
            'name' => 'Madina Electronics',
            'phone' => '03004445566',
            'balance' => 0.00,
            'is_active' => true,
        ]);

        $bilty1 = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'party_id' => $party1->id,
            'manual_bilty_no' => 'MB-101',
            'receiver_name' => 'Al-Rehman Steel',
            'sender_name' => 'Lahore Mill',
            'item_name' => 'Steel Rods',
            'package_type' => 'BUNDLE',
            'booked_packages' => 10,
            'received_packages' => 10,
            'net_amount' => 15000.00,
            'paid_amount' => 0.00,
            'balance_amount' => 15000.00,
            'payment_type' => 'to_pay',
            'payment_status' => 'unpaid',
            'delivery_status' => 'in_warehouse',
        ]);

        $bilty2 = Bilty::create([
            'truck_arrival_id' => $this->arrival->id,
            'party_id' => $party2->id,
            'manual_bilty_no' => 'MB-102',
            'receiver_name' => 'Madina Electronics',
            'sender_name' => 'Karachi Import',
            'item_name' => 'Solar Cables',
            'package_type' => 'ROLL',
            'booked_packages' => 5,
            'received_packages' => 5,
            'net_amount' => 8000.00,
            'paid_amount' => 0.00,
            'balance_amount' => 8000.00,
            'payment_type' => 'to_pay',
            'payment_status' => 'unpaid',
            'delivery_status' => 'in_warehouse',
        ]);

        $response = $this->actingAs($this->admin)->get(route('print.combined-bill', ['ids' => "{$bilty1->id},{$bilty2->id}"]));

        $response->assertOk();
        // Header should show general mixed manifest title, NOT a single customer's name
        $response->assertSee('Consolidated Cargo');
        $response->assertDontSee('<div class="party-name">Al-Rehman Steel</div>', false);

        // Table must contain Party / Consignee header and each party name
        $response->assertSee('Party / Consignee');
        $response->assertSee('Al-Rehman Steel');
        $response->assertSee('Madina Electronics');
        $response->assertSee('#MB-101');
        $response->assertSee('#MB-102');
    }
}
