<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountTransfer;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\AccountingService;
use Carbon\Carbon;
use Database\Seeders\ChartOfAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class DoubleEntryAccountingTest extends TestCase
{
    use RefreshDatabase;

    protected AccountingService $accountingService;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ChartOfAccountsSeeder::class);
        $this->accountingService = app(AccountingService::class);

        $this->admin = User::factory()->create([
            'email' => 'admin@demodelivery.test',
            'role' => 'admin',
        ]);
    }

    public function test_rejects_imbalanced_journal_entries(): void
    {
        $cash = Account::where('code', '1010')->firstOrFail();
        $revenue = Account::where('code', '4010')->firstOrFail();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('out of balance');

        $this->accountingService->recordEntry(
            date: Carbon::today(),
            description: 'Test Imbalanced Entry',
            lines: [
                ['account_id' => $cash->id, 'debit' => 1000.00, 'credit' => 0],
                ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 900.00], // Imbalanced by 100
            ],
            refType: 'MANUAL',
            refId: null,
            userId: $this->admin->id
        );
    }

    public function test_records_balanced_journal_entries_and_updates_account_balances(): void
    {
        $cash = Account::where('code', '1010')->firstOrFail();
        $revenue = Account::where('code', '4010')->firstOrFail();

        $initialCashBalance = (float) $cash->current_balance;
        $initialRevBalance = (float) $revenue->current_balance;

        $entry = $this->accountingService->recordEntry(
            date: Carbon::today(),
            description: 'Customer Cash Freight Payment',
            lines: [
                ['account_id' => $cash->id, 'debit' => 15000.00, 'credit' => 0, 'notes' => 'Cash received'],
                ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 15000.00, 'notes' => 'Freight Revenue'],
            ],
            refType: 'MANUAL',
            refId: null,
            userId: $this->admin->id
        );

        $this->assertNotNull($entry->id);
        $this->assertStringStartsWith('JE', $entry->code);
        $this->assertEquals(15000.00, $entry->total_debit);
        $this->assertEquals(15000.00, $entry->total_credit);
        $this->assertTrue($entry->isBalanced());

        $cash->refresh();
        $revenue->refresh();

        // Cash is an asset: normal debit increases balance
        $this->assertEquals($initialCashBalance + 15000.00, (float) $cash->current_balance);
        // Revenue is revenue: normal credit increases balance
        $this->assertEquals($initialRevBalance + 15000.00, (float) $revenue->current_balance);
    }

    public function test_account_transfer_generates_balanced_journal_entry(): void
    {
        $cash = Account::where('code', '1010')->firstOrFail();
        $bank = Account::where('code', '1020')->firstOrFail();

        $response = $this->actingAs($this->admin)->post(route('transfers.store'), [
            'from_account_id' => $cash->id,
            'to_account_id' => $bank->id,
            'amount' => 25000,
            'transfer_date' => now()->toDateString(),
            'notes' => 'Daily cash deposited into bank account',
        ]);

        $response->assertRedirect(route('transfers.index'));

        $transfer = AccountTransfer::first();
        $this->assertNotNull($transfer);
        $this->assertEquals(25000.00, (float) $transfer->amount);
        $this->assertNotNull($transfer->journal_entry_id);

        $cash->refresh();
        $bank->refresh();

        $this->assertEquals(-25000.00, (float) $cash->current_balance);
        $this->assertEquals(25000.00, (float) $bank->current_balance);
    }

    public function test_general_ledger_calculates_running_balances_accurately(): void
    {
        $cash = Account::where('code', '1010')->firstOrFail();
        $revenue = Account::where('code', '4010')->firstOrFail();
        $expense = Account::where('code', '5050')->firstOrFail();

        // Day 1: Cash received 10,000
        $this->accountingService->recordEntry(
            date: Carbon::parse('2026-11-01'),
            description: 'Day 1 Cash',
            lines: [
                ['account_id' => $cash->id, 'debit' => 10000.00, 'credit' => 0],
                ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 10000.00],
            ],
            refType: 'MANUAL',
            userId: $this->admin->id
        );

        // Day 2: Paid Rent 3,000 from Cash
        $this->accountingService->recordEntry(
            date: Carbon::parse('2026-11-02'),
            description: 'Rent Payment',
            lines: [
                ['account_id' => $expense->id, 'debit' => 3000.00, 'credit' => 0],
                ['account_id' => $cash->id, 'debit' => 0, 'credit' => 3000.00],
            ],
            refType: 'MANUAL',
            userId: $this->admin->id
        );

        // Query ledger for Day 2 only (opening balance should be 10,000 from Day 1)
        $ledger = $this->accountingService->getAccountLedger(
            $cash,
            Carbon::parse('2026-11-02'),
            Carbon::parse('2026-11-02')
        );

        $this->assertEquals(10000.00, $ledger['opening_balance']);
        $this->assertEquals(0.0, $ledger['total_debit']);
        $this->assertEquals(3000.00, $ledger['total_credit']);
        $this->assertEquals(7000.00, $ledger['closing_balance']);
        $this->assertCount(1, $ledger['lines']);
        $this->assertEquals(7000.00, $ledger['lines'][0]['running_balance']);
    }

    public function test_trial_balance_verifies_total_debits_equal_total_credits(): void
    {
        $cash = Account::where('code', '1010')->firstOrFail();
        $revenue = Account::where('code', '4010')->firstOrFail();
        $expense = Account::where('code', '5010')->firstOrFail();

        $this->accountingService->recordEntry(
            date: Carbon::today(),
            description: 'Operation setup',
            lines: [
                ['account_id' => $cash->id, 'debit' => 50000.00, 'credit' => 0],
                ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 50000.00],
            ],
            refType: 'MANUAL',
            userId: $this->admin->id
        );

        $this->accountingService->recordEntry(
            date: Carbon::today(),
            description: 'Truck freight charge',
            lines: [
                ['account_id' => $expense->id, 'debit' => 20000.00, 'credit' => 0],
                ['account_id' => $cash->id, 'debit' => 0, 'credit' => 20000.00],
            ],
            refType: 'MANUAL',
            userId: $this->admin->id
        );

        $trialBalance = $this->accountingService->getTrialBalance(Carbon::today());

        $this->assertTrue($trialBalance['is_balanced']);
        $this->assertEquals($trialBalance['total_debit'], $trialBalance['total_credit']);
        $this->assertEquals(50000.00, $trialBalance['total_debit']);
    }

    public function test_income_statement_reports_accurate_net_profit_or_loss(): void
    {
        $cash = Account::where('code', '1010')->firstOrFail();
        $revenue = Account::where('code', '4010')->firstOrFail();
        $expense = Account::where('code', '5050')->firstOrFail();

        $this->accountingService->recordEntry(
            date: Carbon::today(),
            description: 'Freight collection',
            lines: [
                ['account_id' => $cash->id, 'debit' => 80000.00, 'credit' => 0],
                ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 80000.00],
            ],
            refType: 'MANUAL',
            userId: $this->admin->id
        );

        $this->accountingService->recordEntry(
            date: Carbon::today(),
            description: 'Warehouse Rent',
            lines: [
                ['account_id' => $expense->id, 'debit' => 30000.00, 'credit' => 0],
                ['account_id' => $cash->id, 'debit' => 0, 'credit' => 30000.00],
            ],
            refType: 'MANUAL',
            userId: $this->admin->id
        );

        $incomeStatement = $this->accountingService->getIncomeStatement(
            Carbon::today()->startOfMonth(),
            Carbon::today()->endOfMonth()
        );

        $this->assertEquals(80000.00, $incomeStatement['total_revenue']);
        $this->assertEquals(30000.00, $incomeStatement['total_operating_expense']);
        $this->assertEquals(50000.00, $incomeStatement['net_profit']);
    }

    public function test_accounts_index_supports_hierarchy_and_list_mode_with_hierarchy_as_default(): void
    {
        $response = $this->actingAs($this->admin)->get(route('accounts.index'));
        $response->assertStatus(200);

        // Verify hierarchy data in view
        $response->assertViewHas('hierarchy');
        $hierarchy = $response->viewData('hierarchy');
        $this->assertArrayHasKey('asset', $hierarchy);
        $this->assertArrayHasKey('liability', $hierarchy);
        $this->assertArrayHasKey('equity', $hierarchy);
        $this->assertArrayHasKey('revenue', $hierarchy);
        $this->assertArrayHasKey('expense', $hierarchy);

        // Verify UI contains both mode tabs and hierarchy is default
        $response->assertSee('Hierarchy Mode');
        $response->assertSee('List Mode');
        $response->assertSee("viewMode: 'hierarchy'", false);
        $response->assertSee('1000 - 1999');
        $response->assertSee('2000 - 2999');
        $response->assertSee('Cash Counter / Cash in Hand');
    }
}
