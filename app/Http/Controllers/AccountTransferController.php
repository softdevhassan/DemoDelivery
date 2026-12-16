<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AccountTransfer;
use App\Services\AccountingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccountTransferController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService
    ) {}

    /**
     * Display list of account transfers.
     */
    public function index(Request $request): View
    {
        $transfers = AccountTransfer::with(['fromAccount', 'toAccount', 'creator'])
            ->orderBy('transfer_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(100);

        return view('transfers.index', compact('transfers'));
    }

    /**
     * Show form to transfer funds between accounts.
     */
    public function create(): View
    {
        // Typically cash and bank accounts
        $accounts = Account::where('is_active', true)
            ->whereIn('type', ['asset', 'liability'])
            ->orderBy('code')
            ->get();

        return view('transfers.create', compact('accounts'));
    }

    /**
     * Store and execute the fund transfer with balanced double entry.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transfer_date' => ['required', 'date'],
            'from_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'to_account_id' => ['required', 'integer', 'different:from_account_id', 'exists:accounts,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $fromAccount = Account::findOrFail($validated['from_account_id']);
        $toAccount = Account::findOrFail($validated['to_account_id']);
        $amount = round((float) $validated['amount'], 2);

        DB::transaction(function () use ($validated, $fromAccount, $toAccount, $amount): void {
            // 1. Create balanced journal entry
            // Debit: To Account (receiving asset / reducing liability)
            // Credit: From Account (giving asset / increasing liability)
            $lines = [
                [
                    'account_id' => $toAccount->id,
                    'debit' => $amount,
                    'credit' => 0.0,
                    'notes' => "Transfer received from {$fromAccount->name}",
                ],
                [
                    'account_id' => $fromAccount->id,
                    'debit' => 0.0,
                    'credit' => $amount,
                    'notes' => "Transfer sent to {$toAccount->name}",
                ],
            ];

            $desc = "Fund Transfer from {$fromAccount->name} to {$toAccount->name}";
            if (! empty($validated['reference_no'])) {
                $desc .= " (Ref: {$validated['reference_no']})";
            }

            $journalEntry = $this->accountingService->recordEntry(
                $validated['transfer_date'],
                $desc,
                $lines,
                'transfer',
                null,
                $validated['reference_no'] ?? null,
                Auth::id()
            );

            // 2. Create Transfer record
            $transfer = AccountTransfer::create([
                'transfer_date' => $validated['transfer_date'],
                'from_account_id' => $fromAccount->id,
                'to_account_id' => $toAccount->id,
                'amount' => $amount,
                'reference_no' => $validated['reference_no'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'journal_entry_id' => $journalEntry->id,
                'created_by_user_id' => Auth::id(),
            ]);

            // Update journal reference id
            $journalEntry->update([
                'reference_id' => $transfer->id,
                'reference_code' => $transfer->code,
            ]);
        });

        return redirect()->route('transfers.index')->with('success', 'Funds transferred successfully with double-entry ledger update.');
    }
}

