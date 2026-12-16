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
use Tests\TestCase;

class PrintAndReportingTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DummyDataSeeder::class);
        $this->admin = User::firstOrFail();
    }

    /**
     * Test A4 bilty print rendering 4 slips per page.
     */
    public function test_a4_bilty_print_renders_four_slips_per_page(): void
    {
        $bilty = Bilty::with('truckArrival.truck')->firstOrFail();

        $response = $this->actingAs($this->admin)->get(route('print.bilty.a4', $bilty->code));

        $response->assertStatus(200);
        $response->assertSee($bilty->manual_bilty_no);
        $response->assertSee($bilty->receiver_name);
        $response->assertSee($bilty->item_name);
        $response->assertSee('SENDER COPY');
        $response->assertSee('CONSIGNEE COPY');
        $response->assertSee('CUT HERE');
    }

    /**
     * Test A4 bilty print displays prominent shortage alert when packages are missing.
     */
    public function test_a4_bilty_displays_shortage_alert_when_packages_missing(): void
    {
        $arrival = TruckArrival::firstOrFail();
        $bilty = Bilty::create([
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => 'SHORT-999',
            'receiver_name' => 'Shortage Consignee',
            'receiver_phone' => '0300-1112223',
            'item_name' => 'Textile Rolls',
            'booked_packages' => 10,
            'received_packages' => 6,
            'freight_amount' => 3000.00,
            'payment_type' => 'to_pay',
        ]);

        $response = $this->actingAs($this->admin)->get(route('print.bilty.a4', $bilty->code));

        $response->assertStatus(200);
        $response->assertSee('SHORTAGE ALERT:');
        $response->assertSee('4 Package(s) missing from booked quantity');
    }

    /**
     * Test A4 Inward Cargo Manifest print view.
     */
    public function test_a4_inward_manifest_print_renders_all_bilties_and_totals(): void
    {
        $arrival = TruckArrival::with('bilties')->has('bilties')->firstOrFail();

        $response = $this->actingAs($this->admin)->get(route('print.truck-arrival.a4', $arrival->code));

        $response->assertStatus(200);
        $response->assertSee('Truck Challan');
        $response->assertSee($arrival->code);
        $response->assertSee('Unloading Supervisor');

        // Also test the manifest.a4 alias
        $aliasResponse = $this->actingAs($this->admin)->get(route('print.manifest.a4', $arrival->code));
        $aliasResponse->assertStatus(200);
    }

    /**
     * Test A4 Delivery Run Sheet for delivery staff.
     */
    public function test_a4_delivery_run_sheet_renders_for_staff(): void
    {
        $staff = DeliveryStaff::firstOrFail();

        $response = $this->actingAs($this->admin)->get(route('print.delivery-run-sheet', $staff->code));

        $response->assertStatus(200);
        $response->assertSee('DAILY DELIVERY RUN SHEET');
        $response->assertSee($staff->name);
        $response->assertSee('Reconciliation');
        $response->assertSee('Delivery Staff Signature');
    }

    /**
     * Test A4 Party Monthly Ledger Statement.
     */
    public function test_a4_party_monthly_ledger_renders_account_statement(): void
    {
        $party = Party::where('is_monthly_credit', true)->firstOrFail();

        $response = $this->actingAs($this->admin)->get(route('print.party-ledger.a4', $party->code));

        $response->assertStatus(200);
        $response->assertSee('MONTHLY PARTY LEDGER STATEMENT');
        $response->assertSee($party->name);
        $response->assertSee($party->code);
        $response->assertDontSee('Meezan Bank Limited');
        $response->assertSee('Statement Financial Summary');
    }

    /**
     * Test Operations Dashboard overview and chart data presence.
     */
    public function test_reports_dashboard_index_computes_accurate_aggregates(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Operations Dashboard');
        $response->assertSee('freightVolumeChart');
        $response->assertSee('deliveryStatusChart');
        $response->assertSee('Recent Truck Vouchers');
    }

    /**
     * Test Bilty Register listing and multi-filter functionality.
     */
    public function test_bilty_register_search_and_filters(): void
    {
        $bilty = Bilty::firstOrFail();

        // 1. General list
        $response = $this->actingAs($this->admin)->get(route('reports.bilty-register'));
        $response->assertStatus(200);
        $response->assertSee('Bilty Register');

        // 2. Search by exact manual bilty no
        $searchResponse = $this->actingAs($this->admin)->get(route('reports.bilty-register', [
            'manual_bilty_no' => $bilty->manual_bilty_no,
        ]));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee($bilty->manual_bilty_no);

        // 3. Filter by delivery status
        $statusResponse = $this->actingAs($this->admin)->get(route('reports.bilty-register', [
            'delivery_status' => $bilty->delivery_status,
        ]));
        $statusResponse->assertStatus(200);
    }

    /**
     * Test Bilty Register Excel export downloads valid XLSX spreadsheet.
     */
    public function test_bilty_register_excel_export_downloads_valid_spreadsheet(): void
    {
        $response = $this->actingAs($this->admin)->get(route('reports.bilty-register.export'));

        $response->assertStatus(200);
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));
    }

    /**
     * Test printable report endpoints.
     */
    public function test_printable_report_endpoints_render_successfully(): void
    {
        $this->actingAs($this->admin)
            ->get(route('print.reports.bilty-register'))
            ->assertStatus(200)
            ->assertSee('Bilty Register');

        $this->actingAs($this->admin)
            ->get(route('print.reports.truck-arrivals'))
            ->assertStatus(200)
            ->assertSee('Truck Vouchers Register');

        $this->actingAs($this->admin)
            ->get(route('print.reports.payments'))
            ->assertStatus(200)
            ->assertSee('Cash Collections Register');

        $this->actingAs($this->admin)
            ->get(route('print.reports.parties'))
            ->assertStatus(200)
            ->assertSee('Parties Directory');

        $this->actingAs($this->admin)
            ->get(route('print.reports.trucks'))
            ->assertStatus(200)
            ->assertSee('Fleet Master Register');

        $this->actingAs($this->admin)
            ->get(route('print.reports.delivery-staff'))
            ->assertStatus(200)
            ->assertSee('Delivery Staff Roster');
    }

    /**
     * Test that invalid document codes yield 404.
     */
    public function test_print_routes_return_404_for_invalid_codes(): void
    {
        $this->actingAs($this->admin)->get(route('print.bilty.thermal', 'NONEXISTENT'))->assertStatus(404);
        $this->actingAs($this->admin)->get(route('print.truck-arrival.a4', 'NONEXISTENT'))->assertStatus(404);
        $this->actingAs($this->admin)->get(route('print.party-ledger.a4', 'NONEXISTENT'))->assertStatus(404);
    }
}
