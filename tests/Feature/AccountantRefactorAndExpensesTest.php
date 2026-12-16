<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bilty;
use App\Models\Expense;
use App\Models\Party;
use App\Models\TruckArrival;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountantRefactorAndExpensesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Account $cashAccount;
    protected Account $bankAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\EssentialDataSeeder::class);
        $this->seed(\Database\Seeders\ChartOfAccountsSeeder::class);

        $this->admin = User::where('role', 'admin')->first()
            ?? User::factory()->create(['role' => 'admin', 'username' => 'admin_test']);

        $this->cashAccount = Account::where('code', '1010')->first();
        $this->bankAccount = Account::where('code', '1020')->first();
    }

    public function test_step_1_rapid_gate_intake_creates_voucher_with_commission(): void
    {
        $vendor = Vendor::create([
            'code' => 'VN-TEST-1',
            'name' => 'Faisalabad Cargo Goods',
            'city' => 'Faisalabad',
            'is_active' => true,
        ]);

        $payload = [
            'case_type' => 'vendor_truck',
            'vendor_id' => $vendor->id,
            'commission_rate' => 6.00,
            'truck_no' => 'FSD-9988',
            'origin_station' => 'Faisalabad',
            'arrival_date' => now()->toDateString(),
            'challan_no' => 'VCH-8800',
            'driver_name' => 'Ghulam Ali',
            'driver_paid_amount' => 5000,
            'declared_bilty_count' => 2,
            'bilties' => [
                [
                    'manual_bilty_no' => '501',
                    'freight_amount' => 20000,
                    'labour_amount' => 200,
                    'other_charges' => 300,
                ],
                [
                    'manual_bilty_no' => '502',
                    'freight_amount' => 30000,
                    'labour_amount' => 300,
                    'other_charges' => 500,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->postJson(route('truck-arrivals.store'), $payload);

        $response->assertOk();
        $response->assertJson(['status' => true]);

        $arrival = TruckArrival::latest('id')->first();
        $this->assertNotNull($arrival);
        $this->assertEquals(50000.00, (float) $arrival->origin_total);
        $this->assertEquals(3000.00, (float) $arrival->commission_amount); // 6% of 50,000
        $this->assertEquals(47000.00, (float) $arrival->subtotal_balance); // 50,000 - 3,000
        $this->assertEquals(42000.00, (float) $arrival->net_vendor_payable); // 47,000 - 5,000 driver paid advance
        $this->assertEquals(1300.00, (float) $arrival->local_addition_total); // 200+300+300+500
        $this->assertEquals(51300.00, (float) $arrival->total_freight_amount);

        // Verify Journal Entry is perfectly balanced
        $this->assertNotNull($arrival->journal_entry_id);
        $this->assertTrue($arrival->journalEntry->isBalanced());

        // Vendor net liability should be 47,000 - 5,000 paid to driver = 42,000
        $vendor->refresh();
        $this->assertEquals(42000.00, (float) $vendor->balance);
    }

    public function test_step_2_allocation_updates_consignees_and_handles_walkin_customers(): void
    {
        $arrival = TruckArrival::create([
            'code' => 'TA261100099',
            'truck_no' => 'KHI-1122',
            'challan_no' => 'VCH-9911',
            'origin_station' => 'Karachi',
            'arrival_date' => now()->toDateString(),
            'status' => 'finalized',
        ]);

        $bilty1 = Bilty::create([
            'code' => 'BL261100091',
            'truck_arrival_id' => $arrival->id,
            'manual_bilty_no' => '701',
            'receiver_name' => 'Walk-in Customer',
            'item_name' => 'General Goods',
            'freight_amount' => 10000,
            'net_amount' => 10000,
            'balance_amount' => 10000,
            'payment_type' => 'to_pay',
        ]);

        $party = Party::create([
            'code' => 'PT-ALLOC-1',
            'name' => 'Al-Madina Traders',
            'city' => 'Daska',
            'is_active' => true,
        ]);

        $allocPayload = [
            'bilties' => [
                $bilty1->id => [
                    'party_id' => $party->id,
                    'receiver_name' => 'Al-Madina Traders Daska',
                    'receiver_phone' => '03217788990',
                    'booked_packages' => 10,
                    'received_packages' => 10,
                    'item_name' => 'Hardware Tools',
                    'payment_type' => 'monthly_credit',
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('truck-arrivals.save-allocate', $arrival->code), $allocPayload);

        $response->assertRedirect(route('truck-arrivals.show', $arrival->code));
        $bilty1->refresh();

        $this->assertEquals($party->id, $bilty1->party_id);
        $this->assertEquals('Al-Madina Traders Daska', $bilty1->receiver_name);
        $this->assertEquals('Hardware Tools', $bilty1->item_name);
        $this->assertEquals(10, $bilty1->booked_packages);
        $this->assertEquals('monthly_credit', $bilty1->payment_type);
    }

    public function test_vendor_freight_payout_records_settlement_and_decreases_payable(): void
    {
        $vendor = Vendor::create([
            'code' => 'VN-PAY-1',
            'name' => 'Multan Goods Forwarding',
            'city' => 'Multan',
            'balance' => 80000.00,
            'is_active' => true,
        ]);

        // Ensure vendor account exists with initial balance
        app(\App\Services\AccountingService::class)->ensureAccountForVendor($vendor);

        $payoutPayload = [
            'vendor_id' => $vendor->id,
            'payment_account_id' => $this->cashAccount->id,
            'amount' => 30000.00,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'Cash',
            'reference_no' => 'SLIP-4411',
            'notes' => 'Partial freight settlement',
        ];

        $response = $this->actingAs($this->admin)->post(route('vendors.payments.store'), $payoutPayload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $payment = VendorPayment::latest('id')->first();
        $this->assertNotNull($payment);
        $this->assertEquals(30000.00, (float) $payment->amount);
        $this->assertEquals($vendor->id, $payment->vendor_id);

        // Verify Journal Entry
        $this->assertNotNull($payment->journal_entry_id);
        $this->assertTrue($payment->journalEntry->isBalanced());

        // Vendor payable balance reduced from 80,000 to 50,000
        $vendor->refresh();
        $this->assertEquals(50000.00, (float) $vendor->balance);
    }

    public function test_operating_business_expense_records_and_updates_cash(): void
    {
        $teaAccount = Account::where('code', '5060')->first()
            ?? Account::where('code', '5090')->first();

        $expensePayload = [
            'account_id' => $teaAccount->id,
            'payment_account_id' => $this->cashAccount->id,
            'category' => 'Tea & Refreshments',
            'amount' => 1500.00,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Al-Karam Hotel',
            'notes' => 'Evening refreshments for office staff',
        ];

        $response = $this->actingAs($this->admin)->post(route('expenses.store'), $expensePayload);

        $response->assertRedirect(route('expenses.index'));
        $response->assertSessionHas('success');

        $expense = Expense::latest('id')->first();
        $this->assertNotNull($expense);
        $this->assertEquals(1500.00, (float) $expense->amount);
        $this->assertEquals('Tea & Refreshments', $expense->category);

        // Verify Journal Entry
        $this->assertNotNull($expense->journal_entry_id);
        $this->assertTrue($expense->journalEntry->isBalanced());

        // Verify Print Statement View
        $printResponse = $this->actingAs($this->admin)->get(route('expenses.print'));
        $printResponse->assertOk();
        $printResponse->assertSee('OPERATING EXPENSES STATEMENT');
        $printResponse->assertSee('Tea & Refreshments');
    }

    public function test_salaries_module_creates_employee_and_disburses_salary(): void
    {
        // 1. Create permanent employee
        $empPayload = [
            'name' => 'Kashif Mehmood',
            'designation' => 'Billing Accountant',
            'phone' => '03009876543',
            'cnic' => '34601-5555555-1',
            'joining_date' => now()->toDateString(),
            'basic_salary' => 45000.00,
        ];

        $empResponse = $this->actingAs($this->admin)->post(route('salaries.employees.store'), $empPayload);
        $empResponse->assertRedirect(route('salaries.index'));
        $empResponse->assertSessionHas('success');

        $employee = \App\Models\Employee::where('name', 'Kashif Mehmood')->first();
        $this->assertNotNull($employee);
        $this->assertEquals(45000.00, (float) $employee->basic_salary);

        // 2. Disburse monthly salary
        $salaryPayload = [
            'employee_id' => $employee->id,
            'month_year' => '2026-11',
            'payment_date' => now()->toDateString(),
            'payment_account_id' => $this->cashAccount->id,
            'basic_salary' => 45000.00,
            'allowances' => 5000.00,
            'deductions' => 2000.00,
            'payment_method' => 'Cash',
            'reference_no' => 'SLIP-NOV-01',
            'notes' => 'November salary with performance bonus',
        ];

        $salResponse = $this->actingAs($this->admin)->post(route('salaries.payments.store'), $salaryPayload);
        $salResponse->assertRedirect(route('salaries.index'));
        $salResponse->assertSessionHas('success');

        $payment = \App\Models\SalaryPayment::where('employee_id', $employee->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals(48000.00, (float) $payment->net_salary); // 45000 + 5000 - 2000

        // Verify Journal Entry is perfectly balanced
        $this->assertNotNull($payment->journal_entry_id);
        $this->assertTrue($payment->journalEntry->isBalanced());

        // Verify printable salary slip
        $printResponse = $this->actingAs($this->admin)->get(route('salaries.payments.print', $payment->id));
        $printResponse->assertOk();
        $printResponse->assertSee('STAFF SALARY VOUCHER');
        $printResponse->assertSee('Kashif Mehmood');
        $printResponse->assertSee('48,000.00');
    }
}

