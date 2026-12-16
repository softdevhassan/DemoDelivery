<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\AccountingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService
    ) {}

    /**
     * Display the Chart of Accounts.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->get('q', ''));
        $typeFilter = (string) $request->get('type', '');

        $query = Account::query()->orderBy('code');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('sub_type', 'like', "%{$search}%");
            });
        }

        if ($typeFilter !== '' && in_array($typeFilter, ['asset', 'liability', 'equity', 'revenue', 'expense'], true)) {
            $query->where('type', $typeFilter);
        }

        if ($request->boolean('print') || $request->get('print') == '1' || $request->has('print')) {
            $accounts = (clone $query)->get();
            $grouped = $accounts->groupBy('type');

            $categories = [
                'asset' => [
                    'title' => 'Assets',
                    'code_range' => '1000 - 1999',
                    'normal' => 'Dr',
                    'description' => 'Cash, Bank, Customer Receivables, and Physical Assets',
                ],
                'liability' => [
                    'title' => 'Liabilities',
                    'code_range' => '2000 - 2999',
                    'normal' => 'Cr',
                    'description' => 'Vendor Payables, Driver Liabilities, and Accrued Dues',
                ],
                'equity' => [
                    'title' => 'Equity',
                    'code_range' => '3000 - 3999',
                    'normal' => 'Cr',
                    'description' => "Owner's Capital, Partner Drawings, and Retained Earnings",
                ],
                'revenue' => [
                    'title' => 'Revenue',
                    'code_range' => '4000 - 4999',
                    'normal' => 'Cr',
                    'description' => 'Freight Revenue, Loading Charges, and Operating Income',
                ],
                'expense' => [
                    'title' => 'Expenses',
                    'code_range' => '5000 - 5999',
                    'normal' => 'Dr',
                    'description' => 'Direct Freight Costs, Vehicle Maintenance, and Admin Expenses',
                ],
            ];

            $stats = [
                'total_accounts' => Account::count(),
                'total_assets' => (float) Account::where('type', 'asset')->sum('current_balance'),
                'total_liabilities' => (float) Account::where('type', 'liability')->sum('current_balance'),
                'total_equity' => (float) Account::where('type', 'equity')->sum('current_balance'),
                'total_revenue' => (float) Account::where('type', 'revenue')->sum('current_balance'),
                'total_expense' => (float) Account::where('type', 'expense')->sum('current_balance'),
                'count_assets' => Account::where('type', 'asset')->count(),
                'count_liabilities' => Account::where('type', 'liability')->count(),
                'count_equity' => Account::where('type', 'equity')->count(),
                'count_revenue' => Account::where('type', 'revenue')->count(),
                'count_expense' => Account::where('type', 'expense')->count(),
            ];

            return view('print.accounts', compact('accounts', 'grouped', 'categories', 'stats'));
        }

        $accounts = $query->paginate(100)->withQueryString();

        $hierarchyAccounts = Account::query()
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sq) use ($search): void {
                    $sq->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('sub_type', 'like', "%{$search}%");
                });
            })
            ->when($typeFilter !== '' && in_array($typeFilter, ['asset', 'liability', 'equity', 'revenue', 'expense'], true), function ($q) use ($typeFilter): void {
                $q->where('type', $typeFilter);
            })
            ->orderBy('code')
            ->get();

        $subTypeLabels = [
            'cash' => 'Cash in Hand & Petty Cash',
            'bank' => 'Bank Accounts & Mobile Wallets',
            'customer' => 'Accounts Receivable (Customers / Parties)',
            'staff' => 'Staff Advances & Floats',
            'vendor' => 'Accounts Payable (Transporters & Vendors)',
            'capital' => "Capital & Owner's Equity",
            'direct_income' => 'Operating Freight Revenue',
            'direct_cost' => 'Direct Transport & Freight Costs',
            'operating_expense' => 'Operating & Administrative Expenses',
        ];

        $hierarchy = [
            'asset' => [
                'code_range' => '1000 - 1999',
                'title' => 'Assets',
                'description' => 'Cash, bank balances, customer receivables, and physical assets',
                'color' => 'emerald',
                'icon' => 'ri-wallet-3-line',
                'accounts' => $hierarchyAccounts->where('type', 'asset')->values(),
                'total_balance' => (float) $hierarchyAccounts->where('type', 'asset')->sum('current_balance'),
            ],
            'liability' => [
                'code_range' => '2000 - 2999',
                'title' => 'Liabilities',
                'description' => 'Vendor payables, driver expenses, and accrued liabilities',
                'color' => 'rose',
                'icon' => 'ri-hand-coin-line',
                'accounts' => $hierarchyAccounts->where('type', 'liability')->values(),
                'total_balance' => (float) $hierarchyAccounts->where('type', 'liability')->sum('current_balance'),
            ],
            'equity' => [
                'code_range' => '3000 - 3999',
                'title' => 'Equity',
                'description' => "Owner's capital, partner drawings, and retained earnings",
                'color' => 'purple',
                'icon' => 'ri-pie-chart-line',
                'accounts' => $hierarchyAccounts->where('type', 'equity')->values(),
                'total_balance' => (float) $hierarchyAccounts->where('type', 'equity')->sum('current_balance'),
            ],
            'revenue' => [
                'code_range' => '4000 - 4999',
                'title' => 'Revenue',
                'description' => 'Freight revenue, loading charges, and delivery commissions',
                'color' => 'blue',
                'icon' => 'ri-arrow-up-circle-line',
                'accounts' => $hierarchyAccounts->where('type', 'revenue')->values(),
                'total_balance' => (float) $hierarchyAccounts->where('type', 'revenue')->sum('current_balance'),
            ],
            'expense' => [
                'code_range' => '5000 - 5999',
                'title' => 'Expenses',
                'description' => 'Direct freight costs, vehicle maintenance, staff salaries, rent',
                'color' => 'amber',
                'icon' => 'ri-arrow-down-circle-line',
                'accounts' => $hierarchyAccounts->where('type', 'expense')->values(),
                'total_balance' => (float) $hierarchyAccounts->where('type', 'expense')->sum('current_balance'),
            ],
        ];

        $counts = [
            'total' => Account::count(),
            'asset' => Account::where('type', 'asset')->count(),
            'liability' => Account::where('type', 'liability')->count(),
            'equity' => Account::where('type', 'equity')->count(),
            'revenue' => Account::where('type', 'revenue')->count(),
            'expense' => Account::where('type', 'expense')->count(),
        ];

        return view('accounts.index', compact('accounts', 'hierarchy', 'subTypeLabels', 'counts', 'search', 'typeFilter'));
    }

    /**
     * Store a new account in Chart of Accounts.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:accounts,code'],
            'name' => ['required', 'string', 'max:150'],
            'ntn' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'type' => ['required', Rule::in(['asset', 'liability', 'equity', 'revenue', 'expense'])],
            'sub_type' => ['required', 'string', 'max:50'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_balance_type' => ['required', Rule::in(['debit', 'credit'])],
            'opening_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $openingBalance = (float) ($validated['opening_balance'] ?? 0.0);

        Account::create([
            'code' => trim($validated['code']),
            'name' => trim($validated['name']),
            'ntn' => ! empty($validated['ntn']) ? trim($validated['ntn']) : null,
            'email' => ! empty($validated['email']) ? trim($validated['email']) : null,
            'phone' => ! empty($validated['phone']) ? trim($validated['phone']) : null,
            'address' => ! empty($validated['address']) ? trim($validated['address']) : null,
            'type' => $validated['type'],
            'sub_type' => trim($validated['sub_type']),
            'opening_balance' => $openingBalance,
            'opening_balance_type' => $validated['opening_balance_type'],
            'opening_date' => $validated['opening_date'] ?? now()->toDateString(),
            'current_balance' => $openingBalance,
            'is_system' => false,
            'is_active' => true,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('accounts.index')->with('success', 'Account created successfully in Chart of Accounts.');
    }

    /**
     * Update an existing account.
     */
    public function update(Request $request, Account $account): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'ntn' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'sub_type' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $account->update([
            'name' => trim($validated['name']),
            'ntn' => ! empty($validated['ntn']) ? trim($validated['ntn']) : null,
            'email' => ! empty($validated['email']) ? trim($validated['email']) : null,
            'phone' => ! empty($validated['phone']) ? trim($validated['phone']) : null,
            'address' => ! empty($validated['address']) ? trim($validated['address']) : null,
            'sub_type' => trim($validated['sub_type']),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('accounts.index')->with('success', 'Account updated successfully.');
    }

    /**
     * Toggle active status.
     */
    public function toggleStatus(Account $account): RedirectResponse
    {
        if ($account->is_system) {
            return back()->with('error', 'System foundational accounts cannot be deactivated.');
        }

        $account->is_active = ! $account->is_active;
        $account->save();

        $statusText = $account->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Account {$account->code} has been {$statusText}.");
    }
}

