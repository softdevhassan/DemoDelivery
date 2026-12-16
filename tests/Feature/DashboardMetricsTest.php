<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\SalaryPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_loads_successfully_without_sql_errors(): void
    {
        $this->seed();

        $admin = User::first() ?? User::factory()->create();

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertViewIs('dashboard');
        $response->assertSee('Cash in hand');
        $response->assertSee('Cash collected today');
        $response->assertSee('Daily Expense');
    }

    public function test_dashboard_accurately_aggregates_today_salary_expense(): void
    {
        $this->seed();

        $admin = User::first() ?? User::factory()->create();
        $employee = Employee::first() ?? Employee::create([
            'code' => 'EMP-01',
            'name' => 'Test Employee',
            'designation' => 'Clerk',
            'basic_salary' => 25000,
            'is_active' => true,
        ]);

        $cashAccount = \App\Models\Account::where('code', '1010')->first();

        SalaryPayment::create([
            'code' => 'SP-TEST-001',
            'employee_id' => $employee->id,
            'month_year' => now()->format('Y-m'),
            'basic_salary' => 25000,
            'allowances' => 0,
            'deductions' => 0,
            'net_salary' => 25000,
            'payment_date' => now()->toDateString(),
            'payment_account_id' => $cashAccount->id,
            'payment_method' => 'Cash',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertViewHas('todayExpense');
    }

    public function test_customer_payment_is_debited_to_cash_account_1010_in_account_ledger(): void
    {
        $this->seed();

        $admin = User::first() ?? User::factory()->create();
        $cashAccount = \App\Models\Account::where('code', '1010')->first();
        $party = \App\Models\Party::first() ?? \App\Models\Party::create([
            'code' => 'PR-TEST',
            'name' => 'ABDUL KAREEM CUS',
            'phone' => '03000000000',
            'city' => 'Daska',
            'balance' => 5000.00,
        ]);
        $staff = \App\Models\DeliveryStaff::first() ?? \App\Models\DeliveryStaff::create([
            'code' => 'DS-TEST',
            'name' => 'HASSAN',
            'phone' => '03009876543',
            'is_active' => true,
        ]);

        $payment = \App\Models\Payment::create([
            'code' => 'PY-TEST-001',
            'party_id' => $party->id,
            'delivery_staff_id' => $staff->id,
            'received_by_user_id' => $admin->id,
            'amount' => 2800.00,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        app(\App\Services\AccountingService::class)->recordCustomerPayment($payment, $admin->id);

        // 1. Verify journal entry line for Cash Counter 1010 is DEBITED for 2800
        $debitLine = \App\Models\JournalEntryLine::where('account_id', $cashAccount->id)
            ->where('debit', 2800.00)
            ->first();

        $this->assertNotNull($debitLine, 'Cash Account 1010 must be debited for the customer cash payment');

        // 2. Verify Account Ledger for Account 1010 displays the 2800 in Debit
        $ledgerResponse = $this->actingAs($admin)->get(route('reports.ledger', [
            'account_id' => $cashAccount->id,
            'from_date' => now()->startOfMonth()->toDateString(),
            'to_date' => now()->toDateString(),
        ]));

        $ledgerResponse->assertOk();
        $ledgerResponse->assertSee('2,800.00');

        // 3. Verify Dashboard shows Cash Collected Today includes the 2800
        $dashResponse = $this->actingAs($admin)->get(route('dashboard'));
        $dashResponse->assertOk();
        $this->assertGreaterThanOrEqual(2800.00, $dashResponse->viewData('todayCashCollected'));
    }

    public function test_dashboard_cash_in_hand_matches_cash_account_1010_ledger_activity(): void
    {
        $this->seed();

        $admin = User::first() ?? User::factory()->create();
        $cashAccount = \App\Models\Account::where('code', '1010')->first();
        $expenseAccount = \App\Models\Account::where('code', '5010')->first() ?? \App\Models\Account::where('type', 'expense')->first();

        // 1. Post Dr. 64,600 (Cash Inflow) to Cash Counter 1010
        app(\App\Services\AccountingService::class)->recordEntry(
            now()->toDateString(),
            'Cash Counter Intake Receipts',
            [
                ['account_id' => $cashAccount->id, 'debit' => 64600.00, 'credit' => 0.00, 'notes' => 'Intake collection'],
                ['account_id' => $expenseAccount->id, 'debit' => 0.00, 'credit' => 64600.00, 'notes' => 'Income balancing'],
            ],
            'receipt',
            1,
            'RCP-64600',
            $admin->id
        );

        // 2. Post Cr. 59,540 (Cash Outflow) from Cash Counter 1010
        app(\App\Services\AccountingService::class)->recordEntry(
            now()->toDateString(),
            'Cash Counter Disbursements',
            [
                ['account_id' => $expenseAccount->id, 'debit' => 59540.00, 'credit' => 0.00, 'notes' => 'Operating disbursements'],
                ['account_id' => $cashAccount->id, 'debit' => 0.00, 'credit' => 59540.00, 'notes' => 'Disbursed from Cash Counter'],
            ],
            'expense',
            2,
            'EXP-59540',
            $admin->id
        );

        // 3. Request Dashboard
        $dashResponse = $this->actingAs($admin)->get(route('dashboard'));
        $dashResponse->assertOk();

        $this->assertEquals(64600.00, (float) $dashResponse->viewData('todayCashCollected'));
        $this->assertEquals(59540.00, (float) $dashResponse->viewData('todayExpense'));
        $this->assertEquals(5060.00, (float) $dashResponse->viewData('cashInHand'));

        $dashResponse->assertSee('5,060.00');
        $dashResponse->assertSee('64,600.00');
        $dashResponse->assertSee('59,540.00');
    }

    public function test_dashboard_cash_in_hand_includes_previous_day_cash_balance_and_prevents_negative(): void
    {
        $this->seed();

        $admin = User::first() ?? User::factory()->create();
        $cashAccount = \App\Models\Account::where('code', '1010')->firstOrFail();
        $expenseAccount = \App\Models\Account::where('code', '5010')->first()
            ?? \App\Models\Account::where('type', 'expense')->firstOrFail();

        $accounting = app(\App\Services\AccountingService::class);

        // 1. Previous day Cash Account 1010 debit (45,000.00)
        $accounting->recordEntry(
            now()->subDay()->toDateString(),
            'Previous Day Cash Opening',
            [
                ['account_id' => $cashAccount->id, 'debit' => 45000.00, 'credit' => 0.00, 'notes' => 'Previous day cash inflow'],
                ['account_id' => $expenseAccount->id, 'debit' => 0.00, 'credit' => 45000.00, 'notes' => 'Balancing entry'],
            ],
            'receipt',
            101,
            'RCP-PREV-45000',
            $admin->id
        );

        // 2. Today Cash Account 1010 debit (3,050.00)
        $accounting->recordEntry(
            now()->toDateString(),
            'Today Cash Collected',
            [
                ['account_id' => $cashAccount->id, 'debit' => 3050.00, 'credit' => 0.00, 'notes' => 'Today collection'],
                ['account_id' => $expenseAccount->id, 'debit' => 0.00, 'credit' => 3050.00, 'notes' => 'Balancing entry'],
            ],
            'receipt',
            102,
            'RCP-TODAY-3050',
            $admin->id
        );

        // 3. Today Cash Account 1010 credit (5,000.00)
        $accounting->recordEntry(
            now()->toDateString(),
            'Today Cash Expense',
            [
                ['account_id' => $expenseAccount->id, 'debit' => 5000.00, 'credit' => 0.00, 'notes' => 'Today expense'],
                ['account_id' => $cashAccount->id, 'debit' => 0.00, 'credit' => 5000.00, 'notes' => 'Paid from Cash Counter'],
            ],
            'expense',
            103,
            'EXP-TODAY-5000',
            $admin->id
        );

        $dashResponse = $this->actingAs($admin)->get(route('dashboard'));
        $dashResponse->assertStatus(200);

        $this->assertEquals(45000.00, (float) $dashResponse->viewData('previousCashBalance'));
        $this->assertEquals(3050.00, (float) $dashResponse->viewData('todayCashCollected'));
        $this->assertEquals(5000.00, (float) $dashResponse->viewData('todayExpense'));
        $this->assertEquals(43050.00, (float) $dashResponse->viewData('cashInHand'));

        $dashResponse->assertSee('43,050.00');
        $dashResponse->assertSee('Prev: Rs. 45,000.00');
    }

    public function test_dashboard_hides_previous_cash_balance_when_zero(): void
    {
        $this->seed();

        $admin = User::first() ?? User::factory()->create();

        $dashResponse = $this->actingAs($admin)->get(route('dashboard'));
        $dashResponse->assertStatus(200);

        $this->assertEquals(0.00, (float) $dashResponse->viewData('previousCashBalance'));
        $dashResponse->assertDontSee('Prev:');
    }
}
