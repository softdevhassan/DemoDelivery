<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseRequest;
use App\Models\Account;
use App\Models\Expense;
use App\Services\AccountingService;
use App\Services\CodeGeneratorService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Display a listing of operating business expenses.
     */
    public function index(Request $request): View
    {
        $query = Expense::query()
            ->with(['expenseAccount', 'paymentAccount', 'creator'])
            ->orderByDesc('expense_date')
            ->orderByDesc('id');

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('account_id')) {
            $query->where('account_id', $request->account_id);
        }

        $fromDate = $request->input('from_date') ?? $request->input('date_from');
        $toDate = $request->input('to_date') ?? $request->input('date_to');

        if ($fromDate) {
            $query->whereDate('expense_date', '>=', $fromDate);
        }
        if ($toDate) {
            $query->whereDate('expense_date', '<=', $toDate);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('paid_to', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $summaryQuery = clone $query;
        $totalExpenses = (float) $summaryQuery->sum('amount');

        $expenses = $query->paginate(100)->withQueryString();

        // 5000-series Expense accounts
        $expenseAccounts = Account::where('is_active', true)
            ->where('type', 'expense')
            ->orderBy('code')
            ->get();

        // Cash & Bank accounts for payment
        $paymentAccounts = Account::where('is_active', true)
            ->whereIn('sub_type', ['cash', 'bank'])
            ->orderBy('code')
            ->get();

        $categories = [
            'Tea & Refreshments',
            'Generator Fuel & Oil',
            'Vehicle Maintenance',
            'Office Rent & Utilities',
            'Warehouse Labour / Loader',
            'Stationery & Printing',
            'General & Miscellaneous',
        ];

        return view('expenses.index', [
            'expenses' => $expenses,
            'totalExpenses' => $totalExpenses,
            'expenseAccounts' => $expenseAccounts,
            'paymentAccounts' => $paymentAccounts,
            'categories' => $categories,
            'filters' => $request->only(['category', 'account_id', 'from_date', 'to_date', 'date_from', 'date_to', 'search']),
        ]);
    }

    /**
     * Store a newly created operating expense and post to COA.
     */
    public function store(ExpenseRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $expense = DB::transaction(function () use ($validated, $request): Expense {
            $expenseDate = Carbon::parse($validated['expense_date']);
            $code = $this->codeGenerator->generate('EX', 'expenses', 'code', $expenseDate);

            $receiptPath = null;
            if ($request->hasFile('receipt')) {
                $receiptPath = $request->file('receipt')->store('receipts', 'public');
            }

            $expense = Expense::create([
                'code' => $code,
                'account_id' => (int) $validated['account_id'],
                'payment_account_id' => (int) $validated['payment_account_id'],
                'amount' => (float) $validated['amount'],
                'expense_date' => $expenseDate->toDateString(),
                'category' => $validated['category'],
                'paid_to' => $validated['paid_to'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'receipt_path' => $receiptPath,
                'created_by_user_id' => Auth::id(),
            ]);

            // Post double-entry transaction
            $this->accountingService->recordExpense($expense, (int) Auth::id());

            return $expense;
        });

        return redirect()->route('expenses.index')->with('success', "Expense {$expense->code} of Rs. " . number_format((float) $expense->amount, 2) . " ({$expense->category}) recorded successfully.");
    }

    /**
     * Remove an expense and revert its journal entry.
     */
    public function destroy(Expense $expense): RedirectResponse
    {
        DB::transaction(function () use ($expense): void {
            if ($expense->journalEntry) {
                // Reverse account balance effects
                foreach ($expense->journalEntry->lines as $line) {
                    $account = Account::lockForUpdate()->find($line->account_id);
                    if ($account) {
                        if ($account->isDebitNormal()) {
                            $account->current_balance -= ((float) $line->debit - (float) $line->credit);
                        } else {
                            $account->current_balance -= ((float) $line->credit - (float) $line->debit);
                        }
                        $account->save();
                    }
                }
                $expense->journalEntry->delete();
            }

            if ($expense->receipt_path) {
                Storage::disk('public')->delete($expense->receipt_path);
            }

            $expense->delete();
        });

        return redirect()->route('expenses.index')->with('success', "Expense {$expense->code} deleted and accounting entry reversed.");
    }

    /**
     * Print expense statement summary.
     */
    public function printStatement(Request $request): View
    {
        $query = Expense::query()
            ->with(['expenseAccount', 'paymentAccount', 'creator'])
            ->orderBy('expense_date')
            ->orderBy('id');

        $fromDate = $request->input('from_date') ?? $request->input('date_from', Carbon::now()->startOfMonth()->toDateString());
        $toDate = $request->input('to_date') ?? $request->input('date_to', Carbon::now()->toDateString());

        $query->whereDate('expense_date', '>=', $fromDate)
              ->whereDate('expense_date', '<=', $toDate);

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $expenses = $query->get();
        $totalAmount = (float) $expenses->sum('amount');
        $byCategory = $expenses->groupBy('category')->map(fn($group) => $group->sum('amount'));

        return view('print.expenses', [
            'expenses' => $expenses,
            'totalAmount' => $totalAmount,
            'byCategory' => $byCategory,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }
}

