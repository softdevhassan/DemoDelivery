<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\DeliveryStaff;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Vendor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AccountingService
{
    /**
     * Record a balanced double-entry journal entry.
     *
     * @param array<int, array{account_id: int, debit: float|int|string, credit: float|int|string, notes?: string|null}> $lines
     */
    public function recordEntry(
        \DateTimeInterface|string $date,
        string $description,
        array $lines,
        ?string $refType = null,
        ?int $refId = null,
        ?string $refCode = null,
        ?int $userId = null
    ): JournalEntry {
        if (empty($lines)) {
            throw new InvalidArgumentException('Journal entry lines cannot be empty.');
        }

        $entryDate = is_string($date) ? Carbon::parse($date) : Carbon::instance($date);
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($lines as $line) {
            $totalDebit += (float) ($line['debit'] ?? 0);
            $totalCredit += (float) ($line['credit'] ?? 0);
        }

        $totalDebit = round($totalDebit, 2);
        $totalCredit = round($totalCredit, 2);

        if ($totalDebit !== $totalCredit) {
            throw new InvalidArgumentException(
                "Journal entry is out of balance. Total Debit: {$totalDebit}, Total Credit: {$totalCredit} (Diff: " . abs($totalDebit - $totalCredit) . ')'
            );
        }

        return DB::transaction(function () use ($entryDate, $description, $lines, $refType, $refId, $refCode, $userId): JournalEntry {
            $entry = JournalEntry::create([
                'entry_date' => $entryDate->toDateString(),
                'reference_type' => $refType,
                'reference_id' => $refId,
                'reference_code' => $refCode,
                'description' => $description,
                'created_by_user_id' => $userId,
            ]);

            foreach ($lines as $line) {
                $debit = round((float) ($line['debit'] ?? 0), 2);
                $credit = round((float) ($line['credit'] ?? 0), 2);

                if ($debit == 0.0 && $credit == 0.0) {
                    continue;
                }

                JournalEntryLine::create([
                    'journal_entry_id' => $entry->id,
                    'account_id' => (int) $line['account_id'],
                    'debit' => $debit,
                    'credit' => $credit,
                    'notes' => $line['notes'] ?? null,
                ]);

                // Update live balance on account
                $account = Account::lockForUpdate()->find($line['account_id']);
                if ($account) {
                    if ($account->isDebitNormal()) {
                        $account->current_balance += ($debit - $credit);
                    } else {
                        $account->current_balance += ($credit - $debit);
                    }
                    $account->save();
                }
            }

            return $entry;
        });
    }

    /**
     * Get account ledger statement with opening balance and running balances.
     *
     * @return array{
     *     account: Account,
     *     from_date: string,
     *     to_date: string,
     *     opening_balance: float,
     *     lines: array<int, array<string, mixed>>,
     *     total_debit: float,
     *     total_credit: float,
     *     closing_balance: float
     * }
     */
    public function getAccountLedger(Account $account, \DateTimeInterface|string|null $fromDate = null, \DateTimeInterface|string|null $toDate = null): array
    {
        $fromDate = $fromDate instanceof \DateTimeInterface ? $fromDate->format('Y-m-d') : ($fromDate ?: Carbon::now()->startOfMonth()->toDateString());
        $toDate = $toDate instanceof \DateTimeInterface ? $toDate->format('Y-m-d') : ($toDate ?: Carbon::now()->toDateString());

        // 1. Initial Account Opening Balance
        $baseOpening = (float) $account->opening_balance;
        if ($account->isDebitNormal() && $account->opening_balance_type === 'credit') {
            $baseOpening = -$baseOpening;
        } elseif ($account->isCreditNormal() && $account->opening_balance_type === 'debit') {
            $baseOpening = -$baseOpening;
        }

        // 2. Pre-period movements (prior to fromDate)
        $priorLines = JournalEntryLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->whereNull('journal_entries.deleted_at')
            ->where('journal_entry_lines.account_id', $account->id)
            ->whereDate('journal_entries.entry_date', '<', $fromDate)
            ->selectRaw('SUM(journal_entry_lines.debit) as prior_debit, SUM(journal_entry_lines.credit) as prior_credit')
            ->first();

        $priorDebit = (float) ($priorLines->prior_debit ?? 0);
        $priorCredit = (float) ($priorLines->prior_credit ?? 0);

        if ($account->isDebitNormal()) {
            $openingBalance = $baseOpening + ($priorDebit - $priorCredit);
        } else {
            $openingBalance = $baseOpening + ($priorCredit - $priorDebit);
        }

        // 3. Transactions within the selected period
        $periodLines = JournalEntryLine::query()
            ->with(['journalEntry'])
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->whereNull('journal_entries.deleted_at')
            ->where('journal_entry_lines.account_id', $account->id)
            ->whereDate('journal_entries.entry_date', '>=', $fromDate)
            ->whereDate('journal_entries.entry_date', '<=', $toDate)
            ->orderBy('journal_entries.entry_date', 'asc')
            ->orderBy('journal_entries.id', 'asc')
            ->select('journal_entry_lines.*')
            ->get();

        $linesWithRunning = [];
        $running = $openingBalance;
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($periodLines as $item) {
            $dr = (float) $item->debit;
            $cr = (float) $item->credit;
            $totalDebit += $dr;
            $totalCredit += $cr;

            if ($account->isDebitNormal()) {
                $running += ($dr - $cr);
            } else {
                $running += ($cr - $dr);
            }

            $linesWithRunning[] = [
                'id' => $item->id,
                'entry_id' => $item->journal_entry_id,
                'entry_code' => $item->journalEntry->code ?? 'JE-',
                'entry_date' => $item->journalEntry->entry_date ? $item->journalEntry->entry_date->format('Y-m-d') : '',
                'reference' => $item->journalEntry->reference_code ?? '-',
                'description' => $item->journalEntry->description ?? '',
                'notes' => $item->notes,
                'debit' => $dr,
                'credit' => $cr,
                'running_balance' => round($running, 2),
            ];
        }

        return [
            'account' => $account,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'opening_balance' => round($openingBalance, 2),
            'lines' => $linesWithRunning,
            'total_debit' => round($totalDebit, 2),
            'total_credit' => round($totalCredit, 2),
            'closing_balance' => round($running, 2),
        ];
    }

    /**
     * Compute Simple or Comparative Trial Balance.
     *
     * @return array{
     *     mode: string,
     *     as_of_date: string,
     *     from_date?: string,
     *     accounts: array<string, array<int, array<string, mixed>>>,
     *     total_debit: float,
     *     total_credit: float,
     *     difference: float,
     *     is_balanced: bool
     * }
     */
    public function getTrialBalance(\DateTimeInterface|string|null $asOfDate = null, \DateTimeInterface|string|null $fromDate = null): array
    {
        $asOfDate = $asOfDate instanceof \DateTimeInterface ? $asOfDate->format('Y-m-d') : ($asOfDate ?: Carbon::now()->toDateString());
        $fromDate = $fromDate instanceof \DateTimeInterface ? $fromDate->format('Y-m-d') : $fromDate;
        $isComparative = ! empty($fromDate);

        $accounts = Account::where('is_active', true)->orderBy('code')->get();

        $grouped = [
            'asset' => [],
            'liability' => [],
            'equity' => [],
            'revenue' => [],
            'expense' => [],
        ];

        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($accounts as $acc) {
            $ledger = $this->getAccountLedger($acc, $fromDate ?: '2000-01-01', $asOfDate);
            $netBalance = $ledger['closing_balance'];

            $dr = 0.0;
            $cr = 0.0;

            if ($acc->isDebitNormal()) {
                if ($netBalance >= 0) {
                    $dr = $netBalance;
                } else {
                    $cr = abs($netBalance);
                }
            } else {
                if ($netBalance >= 0) {
                    $cr = $netBalance;
                } else {
                    $dr = abs($netBalance);
                }
            }

            $totalDebit += $dr;
            $totalCredit += $cr;

            $grouped[$acc->type][] = [
                'id' => $acc->id,
                'code' => $acc->code,
                'name' => $acc->name,
                'type' => $acc->type,
                'sub_type' => $acc->sub_type,
                'opening_balance' => $ledger['opening_balance'],
                'period_debit' => $ledger['total_debit'],
                'period_credit' => $ledger['total_credit'],
                'debit' => round($dr, 2),
                'credit' => round($cr, 2),
            ];
        }

        $totalDebit = round($totalDebit, 2);
        $totalCredit = round($totalCredit, 2);
        $difference = round(abs($totalDebit - $totalCredit), 2);

        return [
            'mode' => $isComparative ? 'comparative' : 'simple',
            'as_of_date' => $asOfDate,
            'from_date' => $fromDate,
            'accounts' => $grouped,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'difference' => $difference,
            'is_balanced' => ($difference === 0.0),
        ];
    }

    /**
     * Compute Profit and Loss / Income Statement.
     *
     * @return array{
     *     from_date: string,
     *     to_date: string,
     *     revenues: array<int, array<string, mixed>>,
     *     total_revenue: float,
     *     direct_costs: array<int, array<string, mixed>>,
     *     total_direct_cost: float,
     *     gross_profit: float,
     *     gross_margin_percentage: float,
     *     operating_expenses: array<int, array<string, mixed>>,
     *     total_operating_expense: float,
     *     net_profit: float
     * }
     */
    public function getIncomeStatement(\DateTimeInterface|string|null $fromDate = null, \DateTimeInterface|string|null $toDate = null): array
    {
        $fromDate = $fromDate instanceof \DateTimeInterface ? $fromDate->format('Y-m-d') : ($fromDate ?: Carbon::now()->startOfMonth()->toDateString());
        $toDate = $toDate instanceof \DateTimeInterface ? $toDate->format('Y-m-d') : ($toDate ?: Carbon::now()->toDateString());
        $accounts = Account::where('is_active', true)
            ->whereIn('type', ['revenue', 'expense'])
            ->orderBy('code')
            ->get();

        $revenues = [];
        $totalRevenue = 0.0;

        $directCosts = [];
        $totalDirectCost = 0.0;

        $operatingExpenses = [];
        $totalOperatingExpense = 0.0;

        foreach ($accounts as $acc) {
            $ledger = $this->getAccountLedger($acc, $fromDate, $toDate);
            $amount = $ledger['closing_balance'] - $ledger['opening_balance'];

            if ($acc->type === 'revenue') {
                $revAmount = round($amount, 2);
                if ($revAmount != 0.0) {
                    $revenues[] = [
                        'code' => $acc->code,
                        'name' => $acc->name,
                        'amount' => $revAmount,
                    ];
                    $totalRevenue += $revAmount;
                }
            } elseif ($acc->type === 'expense') {
                $expAmount = round($amount, 2);
                if ($expAmount != 0.0) {
                    if ($acc->sub_type === 'direct_cost') {
                        $directCosts[] = [
                            'code' => $acc->code,
                            'name' => $acc->name,
                            'amount' => $expAmount,
                        ];
                        $totalDirectCost += $expAmount;
                    } else {
                        $operatingExpenses[] = [
                            'code' => $acc->code,
                            'name' => $acc->name,
                            'amount' => $expAmount,
                        ];
                        $totalOperatingExpense += $expAmount;
                    }
                }
            }
        }

        $biltyCharges = \App\Models\Bilty::query()
            ->whereHas('truckArrival', function ($q) use ($fromDate, $toDate): void {
                $q->where('status', '!=', 'draft')
                    ->whereDate('arrival_date', '>=', $fromDate)
                    ->whereDate('arrival_date', '<=', $toDate);
            })
            ->selectRaw('COALESCE(SUM(labour_amount), 0) as total_labour, COALESCE(SUM(other_charges), 0) as total_service')
            ->first();

        $labourIncome = round((float) ($biltyCharges->total_labour ?? 0), 2);
        $serviceIncome = round((float) ($biltyCharges->total_service ?? 0), 2);

        if ($labourIncome > 0.0 && ! collect($revenues)->contains('code', '4020')) {
            $revenues[] = [
                'code' => '4020',
                'name' => 'Labour Charges Income',
                'amount' => $labourIncome,
            ];
            $totalRevenue += $labourIncome;
        }

        if ($serviceIncome > 0.0 && ! collect($revenues)->contains('code', '4030')) {
            $revenues[] = [
                'code' => '4030',
                'name' => 'Service Charges Income',
                'amount' => $serviceIncome,
            ];
            $totalRevenue += $serviceIncome;
        }

        $grossProfit = round($totalRevenue - $totalDirectCost, 2);
        $grossMarginPct = $totalRevenue > 0 ? round(($grossProfit / $totalRevenue) * 100, 1) : 0.0;
        $netProfit = round($grossProfit - $totalOperatingExpense, 2);

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'revenues' => $revenues,
            'total_revenue' => round($totalRevenue, 2),
            'direct_costs' => $directCosts,
            'total_direct_cost' => round($totalDirectCost, 2),
            'gross_profit' => $grossProfit,
            'gross_margin_percentage' => $grossMarginPct,
            'operating_expenses' => $operatingExpenses,
            'total_operating_expense' => round($totalOperatingExpense, 2),
            'total_expenses' => round($totalDirectCost + $totalOperatingExpense, 2),
            'net_profit' => $netProfit,
        ];
    }

    /**
     * Auto-ensure a Customer Receivable Account for a Party.
     */
    /**
     * Auto-ensure a Customer Receivable Account in Chart of Accounts for a Party.
     */
    public function ensureAccountForParty(Party $party): Account
    {
        /** @var Account|null $account */
        $account = $party->account_id ? Account::find($party->account_id) : null;

        $openingBal = (float) ($party->opening_balance ?? $party->balance ?? 0.0);
        $openingType = $party->opening_balance_type ?: ($openingBal >= 0 ? 'debit' : 'credit');
        $openingDate = $party->opening_date ? $party->opening_date->toDateString() : Carbon::now()->toDateString();

        $accountData = [
            'name' => 'Party: ' . $party->name,
            'ntn' => $party->ntn,
            'email' => $party->email,
            'phone' => $party->phone,
            'address' => $party->address,
            'type' => 'asset',
            'sub_type' => 'customer',
            'opening_balance' => abs($openingBal),
            'opening_balance_type' => $openingType,
            'opening_date' => $openingDate,
            'current_balance' => (float) $party->balance,
            'is_system' => false,
            'is_active' => (bool) $party->is_active,
        ];

        if (! $account) {
            $account = Account::firstOrCreate(
                ['code' => '1100-' . $party->code],
                $accountData
            );
        } else {
            $account->update($accountData);
        }

        if ($party->account_id !== $account->id) {
            $party->updateQuietly(['account_id' => $account->id]);
        }

        return $account;
    }

    /**
     * Auto-ensure a Vendor Payable Account for a Vendor.
     */
    public function ensureAccountForVendor(Vendor $vendor): Account
    {
        /** @var Account|null $account */
        $account = $vendor->account_id ? Account::find($vendor->account_id) : null;

        $openingBal = (float) ($vendor->opening_balance ?? 0.0);
        $openingType = $vendor->opening_balance_type ?: 'credit';
        $openingDate = $vendor->opening_date ? $vendor->opening_date->toDateString() : Carbon::now()->toDateString();

        $accountData = [
            'name' => 'Vendor: ' . $vendor->name . ($vendor->city ? " ({$vendor->city})" : ''),
            'ntn' => $vendor->ntn,
            'email' => $vendor->email,
            'phone' => $vendor->phone,
            'address' => $vendor->address,
            'type' => 'liability',
            'sub_type' => 'vendor',
            'opening_balance' => abs($openingBal),
            'opening_balance_type' => $openingType,
            'opening_date' => $openingDate,
            'current_balance' => (float) $vendor->balance,
            'is_system' => false,
            'is_active' => (bool) $vendor->is_active,
        ];

        if (! $account) {
            $account = Account::firstOrCreate(
                ['code' => '2010-' . $vendor->code],
                $accountData
            );
        } else {
            $account->update($accountData);
        }

        if ($vendor->account_id !== $account->id) {
            $vendor->updateQuietly(['account_id' => $account->id]);
        }

        return $account;
    }

    /**
     * Auto-ensure a Staff Float/Advance Asset Account in Chart of Accounts for a Delivery Staff member.
     */
    public function ensureAccountForStaff(\App\Models\DeliveryStaff $staff): Account
    {
        /** @var Account|null $account */
        $account = $staff->account_id ? Account::find($staff->account_id) : null;

        $accountData = [
            'name' => 'Staff: ' . $staff->name . ' (Float/Advance)',
            'ntn' => $staff->ntn,
            'email' => $staff->email,
            'phone' => $staff->phone,
            'address' => $staff->address,
            'type' => 'asset',
            'sub_type' => 'staff',
            'opening_balance' => 0.00,
            'opening_balance_type' => 'debit',
            'opening_date' => Carbon::now()->toDateString(),
            'current_balance' => 0.00,
            'is_system' => false,
            'is_active' => (bool) $staff->is_active,
        ];

        if (! $account) {
            $account = Account::firstOrCreate(
                ['code' => '1200-' . $staff->code],
                $accountData
            );
        } else {
            $account->update($accountData);
        }

        if ($staff->account_id !== $account->id) {
            $staff->updateQuietly(['account_id' => $account->id]);
        }

        return $account;
    }

    /**
     * Get or create the default Walk-in Cash Customer Account.
     */
    public function getWalkinAccount(): Account
    {
        return Account::firstOrCreate(
            ['code' => '1100-WALKIN'],
            [
                'name' => 'Walk-in Cash Customers',
                'type' => 'asset',
                'sub_type' => 'customer',
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => Carbon::now()->toDateString(),
                'current_balance' => 0.00,
                'is_system' => true,
                'is_active' => true,
                'notes' => 'Clearing and receivable account for walk-in cash customers.',
            ]
        );
    }

    /**
     * Record a Vendor Payout / Freight settlement.
     * Decreases Vendor Payable (Debit) and Decreases Cash/Bank (Credit).
     */
    public function recordVendorPayment(\App\Models\VendorPayment $payment, int $userId): JournalEntry
    {
        $vendor = $payment->vendor;
        $vendorAccount = $this->ensureAccountForVendor($vendor);
        $paymentAccount = $payment->paymentAccount;

        $amount = (float) $payment->amount;

        $lines = [
            [
                'account_id' => $vendorAccount->id,
                'debit' => $amount,
                'credit' => 0.00,
                'notes' => "Vendor payout to {$vendor->name} (Payment #{$payment->code})" . ($payment->reference_no ? " Ref: {$payment->reference_no}" : ''),
            ],
            [
                'account_id' => $paymentAccount->id,
                'debit' => 0.00,
                'credit' => $amount,
                'notes' => "Disbursement from {$paymentAccount->name} to {$vendor->name}",
            ],
        ];

        $journalEntry = $this->recordEntry(
            $payment->payment_date,
            "Vendor Payment {$payment->code} to {$vendor->name} via {$payment->payment_method}",
            $lines,
            'vendor_payment',
            $payment->id,
            $payment->code,
            $userId
        );

        $payment->journal_entry_id = $journalEntry->id;
        $payment->saveQuietly();

        // Update vendor balance (decreases payable)
        $vendor->recalculateBalance();

        return $journalEntry;
    }

    /**
     * Record a business operating expense.
     * Increases Expense (Debit) and Decreases Cash/Bank (Credit).
     */
    public function recordExpense(\App\Models\Expense $expense, int $userId): JournalEntry
    {
        $expenseAccount = $expense->expenseAccount;
        $paymentAccount = $expense->paymentAccount;
        $amount = (float) $expense->amount;

        $lines = [
            [
                'account_id' => $expenseAccount->id,
                'debit' => $amount,
                'credit' => 0.00,
                'notes' => "Operating expense [{$expense->category}]" . ($expense->paid_to ? " Paid to: {$expense->paid_to}" : ''),
            ],
            [
                'account_id' => $paymentAccount->id,
                'debit' => 0.00,
                'credit' => $amount,
                'notes' => "Disbursement from {$paymentAccount->name} for {$expense->category}",
            ],
        ];

        $journalEntry = $this->recordEntry(
            $expense->expense_date,
            "Expense {$expense->code}: {$expense->category} (" . ($expense->paid_to ?: $expenseAccount->name) . ")",
            $lines,
            'expense',
            $expense->id,
            $expense->code,
            $userId
        );

        $expense->journal_entry_id = $journalEntry->id;
        $expense->saveQuietly();

        return $journalEntry;
    }

    /**
     * Record a permanent staff salary payout.
     * Increases Salary Expense (Debit 5035) and Decreases Cash/Bank (Credit 1010/1020).
     */
    public function recordSalaryPayment(\App\Models\SalaryPayment $salaryPayment, int $userId): JournalEntry
    {
        $employee = $salaryPayment->employee;
        $salaryExpenseAccount = Account::where('code', '5035')->first()
            ?? Account::where('code', '5040')->first()
            ?? Account::where('type', 'expense')->first();

        $paymentAccount = $salaryPayment->paymentAccount;
        $amount = (float) $salaryPayment->net_salary;

        $lines = [
            [
                'account_id' => $salaryExpenseAccount->id,
                'debit' => $amount,
                'credit' => 0.00,
                'notes' => "Monthly salary [{$salaryPayment->month_year}] for {$employee->name} ({$employee->designation})",
            ],
            [
                'account_id' => $paymentAccount->id,
                'debit' => 0.00,
                'credit' => $amount,
                'notes' => "Salary disbursement from {$paymentAccount->name} to {$employee->name}",
            ],
        ];

        $journalEntry = $this->recordEntry(
            $salaryPayment->payment_date,
            "Salary Slip {$salaryPayment->code}: {$employee->name} ({$salaryPayment->month_year}) via {$salaryPayment->payment_method}",
            $lines,
            'salary_payment',
            $salaryPayment->id,
            $salaryPayment->code,
            $userId
        );

        $salaryPayment->journal_entry_id = $journalEntry->id;
        $salaryPayment->saveQuietly();

        return $journalEntry;
    }

    /**
     * Record customer payment double-entry transaction.
     * Increases Cash/Bank or Staff Float (Debit) and Decreases Party Receivable or Walk-in Clearing (Credit).
     */
    public function recordCustomerPayment(Payment $payment, ?int $userId = null): JournalEntry
    {
        $resolvedUserId = $userId ?? \Illuminate\Support\Facades\Auth::id() ?? \App\Models\User::value('id');
        $validUserId = ($resolvedUserId && \App\Models\User::where('id', $resolvedUserId)->exists()) ? (int) $resolvedUserId : null;
        // Prevent duplicate journal entry for the same payment
        $existing = JournalEntry::where('reference_type', 'Customer Payment')
            ->where(function ($q) use ($payment) {
                $q->where('reference_id', $payment->id)
                    ->orWhere('reference_code', $payment->code);
            })
            ->first();

        if ($existing) {
            return $existing;
        }

        // Determine Debit Account:
        // - Cash receipts always Debit Cash Counter 1010 (Account::where('code', '1010')->first()).
        // - Bank receipts Debit Bank Account 1030 or 1020.
        // - Default Debit: 1010 (Cash Counter / Cash in Hand).
        $debitAccount = null;

        if ($payment->payment_method === 'cash') {
            $debitAccount = Account::where('code', '1010')->first();
        } elseif (in_array($payment->payment_method, ['bank_transfer', 'online', 'cheque'], true)) {
            $debitAccount = Account::where('code', '1030')->first() ?? Account::where('code', '1020')->first();
        }

        if (! $debitAccount) {
            $debitAccount = Account::where('code', '1010')->first()
                ?? Account::firstOrCreate(
                    ['code' => '1010'],
                    [
                        'name' => 'Cash Counter / Cash in Hand',
                        'type' => 'asset',
                        'sub_type' => 'cash',
                        'opening_balance' => 0.00,
                        'opening_balance_type' => 'debit',
                        'opening_date' => Carbon::now()->toDateString(),
                        'current_balance' => 0.00,
                        'is_system' => true,
                        'is_active' => true,
                    ]
                );
        }

        // Determine Credit Account:
        // - If $payment->party_id and $payment->party, Credit party's account (1020-PR... via ensureAccountForParty($payment->party)).
        // - Otherwise, Credit Walk-in Customer Account ($this->getWalkinAccount()).
        $creditAccount = null;
        if ($payment->party_id) {
            $party = $payment->party ?? Party::find($payment->party_id);
            if ($party) {
                $creditAccount = $this->ensureAccountForParty($party);
            }
        }

        if (! $creditAccount) {
            $creditAccount = $this->getWalkinAccount();
        }

        $amount = (float) $payment->amount;
        $discount = max(0.0, (float) ($payment->discount_amount ?? 0));
        $totalCredit = round($amount + $discount, 2);

        $lines = [
            [
                'account_id' => $debitAccount->id,
                'debit' => $amount,
                'credit' => 0.00,
                'notes' => "Customer payment received (#{$payment->code}) via {$payment->payment_method}" . ($payment->transaction_ref ? " Ref: {$payment->transaction_ref}" : ''),
            ],
        ];

        if ($discount > 0) {
            $discountAccount = Account::where('code', '5055')->first()
                ?? Account::firstOrCreate(
                    ['code' => '5055'],
                    [
                        'name' => 'Discount Allowed',
                        'type' => 'expense',
                        'sub_type' => 'operating_expense',
                        'opening_balance' => 0.00,
                        'opening_balance_type' => 'debit',
                        'opening_date' => Carbon::now()->toDateString(),
                        'current_balance' => 0.00,
                        'is_system' => true,
                        'is_active' => true,
                    ]
                );

            $lines[] = [
                'account_id' => $discountAccount->id,
                'debit' => $discount,
                'credit' => 0.00,
                'notes' => "Discount allowed on customer payment (#{$payment->code})",
            ];
        }

        $lines[] = [
            'account_id' => $creditAccount->id,
            'debit' => 0.00,
            'credit' => $totalCredit,
            'notes' => "Customer credit for payment #{$payment->code}" . ($discount > 0 ? " (incl. Rs " . number_format($discount, 2) . " discount)" : ''),
        ];

        return $this->recordEntry(
            $payment->payment_date,
            "Customer Payment {$payment->code} via {$payment->payment_method}",
            $lines,
            'Customer Payment',
            $payment->id,
            $payment->code,
            $validUserId
        );
    }

    /**
     * Soft-delete a journal entry and reverse its balance impact on all affected accounts.
     */
    public function softDeleteJournalEntry(?JournalEntry $entry): void
    {
        if (! $entry || $entry->trashed()) {
            return;
        }

        DB::transaction(function () use ($entry): void {
            $entry->load('lines');

            foreach ($entry->lines as $line) {
                $debit = round((float) $line->debit, 2);
                $credit = round((float) $line->credit, 2);

                $account = Account::lockForUpdate()->find($line->account_id);
                if ($account) {
                    if ($account->isDebitNormal()) {
                        $account->current_balance -= ($debit - $credit);
                    } else {
                        $account->current_balance -= ($credit - $debit);
                    }
                    $account->save();
                }
            }

            $entry->delete();
        });
    }

    /**
     * Restore a soft-deleted journal entry and re-apply its balance impact on all affected accounts.
     */
    public function restoreJournalEntry(?JournalEntry $entry): void
    {
        if (! $entry || ! $entry->trashed()) {
            return;
        }

        DB::transaction(function () use ($entry): void {
            $entry->restore();
            $entry->load('lines');

            foreach ($entry->lines as $line) {
                $debit = round((float) $line->debit, 2);
                $credit = round((float) $line->credit, 2);

                $account = Account::lockForUpdate()->find($line->account_id);
                if ($account) {
                    if ($account->isDebitNormal()) {
                        $account->current_balance += ($debit - $credit);
                    } else {
                        $account->current_balance += ($credit - $debit);
                    }
                    $account->save();
                }
            }
        });
    }
}
