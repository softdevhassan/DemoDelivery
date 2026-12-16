<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bilty;
use App\Models\DeliveryStaff;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Party;
use App\Models\SalaryPayment;
use App\Models\TruckArrival;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPayment;
use Database\Seeders\RealLifeScenarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RealLifeHumanScenarioTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Run our realistic scenario seeder in testing environment
        $this->seed(RealLifeScenarioSeeder::class);

        $this->admin = User::where('username', 'admin')->first();
    }

    /**
     * Test 1: User can login using username as primary or phone as optional.
     */
    public function test_user_can_login_with_username_or_phone(): void
    {
        // Login via username
        $response = $this->post('/login', [
            'login' => 'admin',
            'password' => 'password123',
        ]);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->admin);

        $this->post(route('logout'));
        $this->assertGuest();

        // Login via phone
        $response2 = $this->post('/login', [
            'login' => '03206403229',
            'password' => 'password123',
        ]);
        $response2->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    /**
     * Test 2: Real-life operations seeded correctly (Vendors, Staff, Parties, Employees).
     */
    public function test_real_life_master_entities_seeded(): void
    {
        $this->assertDatabaseHas('vendors', ['name' => 'Al-Madina Cargo Lahore']);
        $this->assertDatabaseHas('vendors', ['name' => 'Shahbaz Goods Forwarding Lahore']);

        $this->assertDatabaseHas('delivery_staff', ['name' => 'Rashid Minhas', 'vehicle_type' => 'Rickshaw Loader']);
        $this->assertDatabaseHas('delivery_staff', ['name' => 'Muhammad Akram', 'vehicle_type' => 'Qingqi Loader']);

        $this->assertDatabaseHas('parties', ['name' => 'Al-Rehman Sanitary Store']);
        $this->assertDatabaseHas('parties', ['name' => 'Bismillah Auto Parts']);

        $this->assertDatabaseHas('employees', ['name' => 'Muhammad Bilal', 'designation' => 'Senior Accountant']);
        $this->assertDatabaseHas('employees', ['name' => 'Usman Tariq', 'designation' => 'Gate & Manifest Clerk']);
    }

    /**
     * Test 3: Truck Vouchers list returns HTTP 200 and loads manifests with open space.
     */
    public function test_truck_vouchers_index_renders_with_human_data(): void
    {
        $response = $this->actingAs($this->admin)->get(route('truck-arrivals.index'));
        $response->assertOk();
        $response->assertSee('LHR-8901');
        $response->assertSee('LHR-8942');
        $response->assertSee('LHR-8960');
        $response->assertSee('Al-Madina Cargo Lahore');
        $response->assertSee('Finalized');
        $response->assertSee('Draft');
    }

    /**
     * Test 4: Walk-in customer cash payment cleared to cash counter without party.
     */
    public function test_walk_in_customer_bilty_cleared_on_counter(): void
    {
        $walkinBilty = Bilty::where('manual_bilty_no', '1002')->first();
        $this->assertNotNull($walkinBilty);
        $this->assertNull($walkinBilty->party_id);
        $this->assertEquals(0.00, (float) $walkinBilty->balance_amount);
        $this->assertEquals('delivered', $walkinBilty->delivery_status);

        $this->assertDatabaseHas('payments', [
            'bilty_id' => $walkinBilty->id,
            'amount' => 1250.00,
        ]);
    }

    /**
     * Test 5: Direct daily expenses recorded and reflected in accounts.
     */
    public function test_daily_expenses_recorded(): void
    {
        $this->assertEquals(3, Expense::count());

        $teaExp = Expense::where('paid_to', 'Chacha Bashir Hotel Daska')->first();
        $this->assertNotNull($teaExp);
        $this->assertEquals(950.00, (float) $teaExp->amount);

        $response = $this->actingAs($this->admin)->get(route('expenses.index'));
        $response->assertOk();
        $response->assertSee('Chacha Bashir Hotel Daska');
        $response->assertSee('PSO Filling Station Daska');
        $response->assertSee('Al-Farooq Paper Mart Daska');
    }

    /**
     * Test 6: Permanent employee salary disbursement and printable slip.
     */
    public function test_employee_salary_disbursement_and_print_slip(): void
    {
        $salary = SalaryPayment::where('code', 'SAL2611001')->first();
        $this->assertNotNull($salary);
        $this->assertEquals(46000.00, (float) $salary->net_salary);

        $response = $this->actingAs($this->admin)->get(route('salaries.index'));
        $response->assertOk();
        $response->assertSee('Muhammad Bilal');
        $response->assertSee('Senior Accountant');
        $response->assertSee('Rs. 46,000');

        $printResponse = $this->actingAs($this->admin)->get(route('salaries.payments.print', $salary));
        $printResponse->assertOk();
        $printResponse->assertSee('STAFF SALARY VOUCHER');
        $printResponse->assertSee('Muhammad Bilal');
    }

    /**
     * Test 7: Vendor payout recorded from Bank with reference.
     */
    public function test_vendor_payout_recorded(): void
    {
        $payout = VendorPayment::where('code', 'VP261106001')->first();
        $this->assertNotNull($payout);
        $this->assertEquals(15000.00, (float) $payout->amount);
        $this->assertEquals('TRX-MZB-99214', $payout->reference_no);

        $response = $this->actingAs($this->admin)->get(route('vendors.payments.index'));
        $response->assertOk();
        $response->assertSee('Al-Madina Cargo Lahore');
        $response->assertSee('15,000');
    }

    /**
     * Test 8: Chart of Accounts trial balance is mathematically balanced.
     */
    public function test_chart_of_accounts_trial_balance_is_balanced(): void
    {
        $response = $this->actingAs($this->admin)->get(route('accounts.index'));
        $response->assertOk();

        $trialBalanceResponse = $this->actingAs($this->admin)->get(route('reports.trial-balance'));
        $trialBalanceResponse->assertOk();

        // Total Debits must match Total Credits in double-entry journal entries
        $totalDebits = (float) \App\Models\JournalEntryLine::sum('debit');
        $totalCredits = (float) \App\Models\JournalEntryLine::sum('credit');

        $this->assertGreaterThan(0, $totalDebits);
        $this->assertEquals($totalDebits, $totalCredits, "Double entry accounting is unbalanced: Debits ({$totalDebits}) != Credits ({$totalCredits})");
    }
}
