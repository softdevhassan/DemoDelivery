<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalEntryLine;
use App\Services\AccountingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class FinancialReportController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService
    ) {}

    /**
     * Account Ledger Statement & General Ledger.
     */
    public function ledger(Request $request): View
    {
        $accounts = Account::where('is_active', true)->orderBy('code')->get();

        $rawAccountId = $request->get('account_id');
        $selectedAccount = null;

        // If $rawAccountId is empty or 'all', load general ledger across ALL accounts!
        // DO NOT default to $accounts->first()?->id
        if (! empty($rawAccountId) && $rawAccountId !== 'all') {
            $selectedAccount = Account::find((int) $rawAccountId);
        }

        $fromDate = (string) $request->get('from_date', Carbon::now()->startOfMonth()->toDateString());
        $toDate = (string) $request->get('to_date', Carbon::now()->toDateString());

        $ledgerData = $this->buildLedgerData($accounts, $selectedAccount, $fromDate, $toDate);

        if ($request->boolean('print') || $request->get('print') == '1' || $request->has('print')) {
            return view('print.ledger', compact('accounts', 'selectedAccount', 'ledgerData', 'fromDate', 'toDate'));
        }

        return view('reports.ledger', compact('accounts', 'selectedAccount', 'ledgerData', 'fromDate', 'toDate'));
    }

    /**
     * Build ledger data either for a specific account or across all accounts.
     *
     * @param \Illuminate\Support\Collection<int, Account> $accounts
     * @return array{
     *     is_all_accounts: bool,
     *     account: ?Account,
     *     from_date: string,
     *     to_date: string,
     *     opening_balance: float,
     *     lines: array<int, array<string, mixed>>,
     *     total_debit: float,
     *     total_credit: float,
     *     closing_balance: float
     * }
     */
    protected function buildLedgerData(
        $accounts,
        ?Account $selectedAccount,
        string $fromDate,
        string $toDate
    ): array {
        $query = JournalEntryLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->whereDate('journal_entries.entry_date', '>=', $fromDate)
            ->whereDate('journal_entries.entry_date', '<=', $toDate)
            ->with([
                'account',
                'journalEntry.lines.account',
            ])
            ->select('journal_entry_lines.*');

        if ($selectedAccount) {
            $query->where('journal_entry_lines.account_id', $selectedAccount->id);

            // Compute opening balance for single account prior to $fromDate
            $baseOpening = (float) $selectedAccount->opening_balance;
            if ($selectedAccount->isDebitNormal() && $selectedAccount->opening_balance_type === 'credit') {
                $baseOpening = -$baseOpening;
            } elseif ($selectedAccount->isCreditNormal() && $selectedAccount->opening_balance_type === 'debit') {
                $baseOpening = -$baseOpening;
            }

            $priorLines = JournalEntryLine::query()
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
                ->where('journal_entry_lines.account_id', $selectedAccount->id)
                ->whereDate('journal_entries.entry_date', '<', $fromDate)
                ->selectRaw('SUM(journal_entry_lines.debit) as prior_debit, SUM(journal_entry_lines.credit) as prior_credit')
                ->first();

            $priorDebit = (float) ($priorLines->prior_debit ?? 0);
            $priorCredit = (float) ($priorLines->prior_credit ?? 0);

            $openingBalance = $selectedAccount->isDebitNormal()
                ? $baseOpening + ($priorDebit - $priorCredit)
                : $baseOpening + ($priorCredit - $priorDebit);

            // Fetch lines chronologically to compute running balance correctly
            $periodLines = (clone $query)
                ->orderBy('journal_entries.entry_date', 'asc')
                ->orderBy('journal_entry_lines.id', 'asc')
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

                if ($selectedAccount->isDebitNormal()) {
                    $running += ($dr - $cr);
                } else {
                    $running += ($cr - $dr);
                }

                $entry = $item->journalEntry;
                $contra = $this->resolveContraAccount($item);
                $module = $this->resolveModuleType(
                    $entry?->reference_type,
                    $entry?->reference_code,
                    $entry?->description
                );

                $linesWithRunning[] = [
                    'id' => $item->id,
                    'entry_id' => $item->journal_entry_id,
                    'entry_code' => $entry?->code ?? ('JE-' . $item->journal_entry_id),
                    'entry_date' => $entry?->entry_date ? $entry->entry_date->format('Y-m-d') : '',
                    'date_formatted' => $entry?->entry_date ? $entry->entry_date->format('d-M-Y') : '',
                    'time_formatted' => ($item->created_at ?? $entry?->created_at)?->format('h:i A') ?? '',
                    'reference' => $entry?->reference_code ?? '-',
                    'reference_type' => $entry?->reference_type,
                    'module' => $module,
                    'account_id' => $item->account_id,
                    'account_code' => $item->account?->code ?? '',
                    'account_name' => $item->account?->name ?? '',
                    'account_full' => $item->account ? ($item->account->code . ' — ' . $item->account->name) : '—',
                    'contra_account' => $contra,
                    'description' => $entry?->description ?? '',
                    'notes' => $item->notes,
                    'debit' => $dr,
                    'credit' => $cr,
                    'running_balance' => round($running, 2),
                ];
            }

            // Order so the latest transactions appear at the TOP!
            $linesWithRunning = array_reverse($linesWithRunning);

            return [
                'is_all_accounts' => false,
                'account' => $selectedAccount,
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'opening_balance' => round($openingBalance, 2),
                'lines' => $linesWithRunning,
                'total_debit' => round($totalDebit, 2),
                'total_credit' => round($totalCredit, 2),
                'closing_balance' => round($running, 2),
            ];
        }

        // --- ALL ACCOUNTS (GENERAL LEDGER) ---
        $priorByAccount = JournalEntryLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->whereDate('journal_entries.entry_date', '<', $fromDate)
            ->groupBy('journal_entry_lines.account_id')
            ->selectRaw('journal_entry_lines.account_id, SUM(journal_entry_lines.debit) as prior_debit, SUM(journal_entry_lines.credit) as prior_credit')
            ->get()
            ->keyBy('account_id');

        $runningBalances = [];
        foreach ($accounts as $acc) {
            $base = (float) $acc->opening_balance;
            if ($acc->isDebitNormal() && $acc->opening_balance_type === 'credit') {
                $base = -$base;
            } elseif ($acc->isCreditNormal() && $acc->opening_balance_type === 'debit') {
                $base = -$base;
            }
            $p = $priorByAccount->get($acc->id);
            $pDr = (float) ($p->prior_debit ?? 0);
            $pCr = (float) ($p->prior_credit ?? 0);
            $bal = $acc->isDebitNormal() ? ($base + $pDr - $pCr) : ($base + $pCr - $pDr);
            $runningBalances[$acc->id] = $bal;
        }

        $periodLines = (clone $query)
            ->orderBy('journal_entries.entry_date', 'asc')
            ->orderBy('journal_entry_lines.id', 'asc')
            ->get();

        $linesWithRunning = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($periodLines as $item) {
            $dr = (float) $item->debit;
            $cr = (float) $item->credit;
            $totalDebit += $dr;
            $totalCredit += $cr;

            $acc = $item->account;
            $accId = (int) $item->account_id;
            $isDebitNorm = $acc ? $acc->isDebitNormal() : true;

            if (! isset($runningBalances[$accId])) {
                $runningBalances[$accId] = 0.0;
            }

            if ($isDebitNorm) {
                $runningBalances[$accId] += ($dr - $cr);
            } else {
                $runningBalances[$accId] += ($cr - $dr);
            }

            $entry = $item->journalEntry;
            $contra = $this->resolveContraAccount($item);
            $module = $this->resolveModuleType(
                $entry?->reference_type,
                $entry?->reference_code,
                $entry?->description
            );

            $linesWithRunning[] = [
                'id' => $item->id,
                'entry_id' => $item->journal_entry_id,
                'entry_code' => $entry?->code ?? ('JE-' . $item->journal_entry_id),
                'entry_date' => $entry?->entry_date ? $entry->entry_date->format('Y-m-d') : '',
                'date_formatted' => $entry?->entry_date ? $entry->entry_date->format('d-M-Y') : '',
                'time_formatted' => ($item->created_at ?? $entry?->created_at)?->format('h:i A') ?? '',
                'reference' => $entry?->reference_code ?? '-',
                'reference_type' => $entry?->reference_type,
                'module' => $module,
                'account_id' => $item->account_id,
                'account_code' => $item->account?->code ?? '',
                'account_name' => $item->account?->name ?? '',
                'account_full' => $item->account ? ($item->account->code . ' — ' . $item->account->name) : '—',
                'contra_account' => $contra,
                'description' => $entry?->description ?? '',
                'notes' => $item->notes,
                'debit' => $dr,
                'credit' => $cr,
                'running_balance' => round($runningBalances[$accId], 2),
            ];
        }

        // Order so the latest transactions appear at the TOP!
        $linesWithRunning = array_reverse($linesWithRunning);

        return [
            'is_all_accounts' => true,
            'account' => null,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'opening_balance' => 0.0,
            'lines' => $linesWithRunning,
            'total_debit' => round($totalDebit, 2),
            'total_credit' => round($totalCredit, 2),
            'closing_balance' => 0.0,
        ];
    }

    /**
     * Resolve the contra/counter account(s) for a given journal entry line.
     */
    protected function resolveContraAccount(JournalEntryLine $line): string
    {
        $entry = $line->journalEntry;
        if (! $entry || ! $entry->relationLoaded('lines')) {
            return '—';
        }

        $allLines = $entry->lines;

        if ((float) $line->debit > 0) {
            $counterLines = $allLines->filter(static fn (JournalEntryLine $other): bool =>
                (int) $other->account_id !== (int) $line->account_id && (float) $other->credit > 0
            );
        } else {
            $counterLines = $allLines->filter(static fn (JournalEntryLine $other): bool =>
                (int) $other->account_id !== (int) $line->account_id && (float) $other->debit > 0
            );
        }

        if ($counterLines->isEmpty()) {
            $counterLines = $allLines->filter(static fn (JournalEntryLine $other): bool =>
                (int) $other->account_id !== (int) $line->account_id
            );
        }

        $contraAccounts = $counterLines->map(static fn (JournalEntryLine $cl) => $cl->account)->filter()->unique('id');

        if ($contraAccounts->isEmpty()) {
            return '—';
        }

        return $contraAccounts->map(static fn (Account $acc): string => $acc->code . ' — ' . $acc->name)->implode(', ');
    }

    /**
     * Resolve human-readable transaction module type.
     */
    protected function resolveModuleType(?string $referenceType, ?string $referenceCode, ?string $description = null): string
    {
        $type = strtolower(trim((string) $referenceType));
        $code = strtoupper(trim((string) $referenceCode));
        $desc = strtolower(trim((string) $description));

        if (str_contains($type, 'truck_arrival') || str_contains($type, 'manifest') || str_starts_with($code, 'TA') || str_contains($desc, 'truck arrival') || str_contains($desc, 'challan')) {
            return 'Inward Voucher';
        }

        if (str_contains($type, 'vendor_payment') || str_starts_with($code, 'VP')) {
            return 'Vendor Payment';
        }

        if (str_contains($type, 'customer_payment') || $type === 'payment' || str_starts_with($code, 'PAY') || str_starts_with($code, 'REC')) {
            return 'Customer Payment';
        }

        if (str_contains($type, 'salary') || str_starts_with($code, 'SAL') || str_contains($desc, 'salary')) {
            return 'Staff Salary';
        }

        if (str_contains($type, 'expense') || str_starts_with($code, 'EXP') || str_contains($desc, 'expense')) {
            return 'Expense';
        }

        if (str_contains($type, 'transfer') || str_starts_with($code, 'TR') || str_contains($desc, 'transfer')) {
            return 'Transfer';
        }

        if (str_contains($desc, 'payment')) {
            return 'Customer Payment';
        }

        return $referenceType ? ucwords(str_replace('_', ' ', $referenceType)) : 'Journal Entry';
    }

    /**
     * Trial Balance (Simple & Comparative).
     */
    public function trialBalance(Request $request): View
    {
        $asOfDate = (string) $request->get('as_of_date', Carbon::now()->toDateString());
        $fromDate = $request->has('comparative') && $request->get('comparative') === '1'
            ? (string) $request->get('from_date', Carbon::now()->startOfMonth()->toDateString())
            : null;

        $trialBalance = $this->accountingService->getTrialBalance($asOfDate, $fromDate);

        if ($request->boolean('print') || $request->get('print') == '1' || $request->has('print')) {
            return view('print.trial-balance', compact('trialBalance', 'asOfDate', 'fromDate'));
        }

        return view('reports.trial-balance', compact('trialBalance', 'asOfDate', 'fromDate'));
    }

    /**
     * Income Statement / Profit & Loss.
     */
    public function profitLoss(Request $request): View
    {
        $fromDate = (string) $request->get('from_date', Carbon::now()->startOfMonth()->toDateString());
        $toDate = (string) $request->get('to_date', Carbon::now()->toDateString());

        $statement = $this->accountingService->getIncomeStatement($fromDate, $toDate);

        if ($request->boolean('print') || $request->get('print') == '1' || $request->has('print')) {
            return view('print.profit-loss', compact('statement', 'fromDate', 'toDate'));
        }

        return view('reports.profit-loss', compact('statement', 'fromDate', 'toDate'));
    }
}
