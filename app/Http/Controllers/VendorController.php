<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Services\AccountingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService
    ) {}

    /**
     * Display list of transporters / vendors.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->get('q', ''));

        // Synchronize live payable balances across active vendors with their voucher statuses
        Vendor::where('is_active', true)->each(function (Vendor $v): void {
            $v->recalculateBalance();
        });

        $query = \App\Services\DirectoryQuery::vendors($request)->with('account');

        if ($request->filled('city')) {
            $query->where('city', $request->input('city'));
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }
        if ($request->input('balance_filter') === 'payable') {
            $query->where('balance', '>', 0);
        } elseif ($request->input('balance_filter') === 'settled') {
            $query->where('balance', '<=', 0);
        }

        $vendors = $query->paginate(100)->withQueryString();
        $cities = Vendor::whereNotNull('city')->where('city', '!=', '')->distinct()->orderBy('city')->pluck('city');

        $stats = [
            'total' => Vendor::count(),
            'active' => Vendor::where('is_active', true)->count(),
            'total_payable' => (float) Vendor::where('is_active', true)->sum('balance'),
        ];

        return view('vendors.index', compact('vendors', 'stats', 'search', 'cities'));
    }

    /**
     * Store a new vendor and create linked payable account in COA.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'ntn' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_balance_type' => ['nullable', 'in:debit,credit'],
            'opening_date' => ['nullable', 'date'],
        ]);

        $openingBalance = (float) ($validated['opening_balance'] ?? 0.0);

        $vendor = Vendor::create([
            'name' => trim($validated['name']),
            'ntn' => ! empty($validated['ntn']) ? trim($validated['ntn']) : null,
            'email' => ! empty($validated['email']) ? trim($validated['email']) : null,
            'city' => ! empty($validated['city']) ? trim($validated['city']) : null,
            'phone' => ! empty($validated['phone']) ? trim($validated['phone']) : null,
            'address' => ! empty($validated['address']) ? trim($validated['address']) : null,
            'opening_balance' => $openingBalance,
            'opening_balance_type' => $validated['opening_balance_type'] ?? 'credit',
            'opening_date' => $validated['opening_date'] ?? now()->toDateString(),
            'balance' => $openingBalance,
            'is_active' => true,
        ]);

        // Auto-create & link account in Chart of Accounts
        $this->accountingService->ensureAccountForVendor($vendor);

        return redirect()->route('vendors.index')->with('success', "Vendor {$vendor->name} added successfully.");
    }

    /**
     * Update vendor details.
     */
    public function update(Request $request, Vendor $vendor): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'ntn' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $vendor->update([
            'name' => trim($validated['name']),
            'ntn' => ! empty($validated['ntn']) ? trim($validated['ntn']) : null,
            'email' => ! empty($validated['email']) ? trim($validated['email']) : null,
            'city' => ! empty($validated['city']) ? trim($validated['city']) : null,
            'phone' => ! empty($validated['phone']) ? trim($validated['phone']) : null,
            'address' => ! empty($validated['address']) ? trim($validated['address']) : null,
        ]);

        $this->accountingService->ensureAccountForVendor($vendor);

        return redirect()->route('vendors.index')->with('success', "Vendor {$vendor->name} updated successfully.");
    }

    /**
     * View vendor ledger.
     */
    public function show(Vendor $vendor): RedirectResponse
    {
        $account = $this->accountingService->ensureAccountForVendor($vendor);

        return redirect()->route('reports.ledger', ['account_id' => $account->id]);
    }

    /**
     * Toggle active status.
     */
    public function toggleStatus(Vendor $vendor): RedirectResponse
    {
        $vendor->is_active = ! $vendor->is_active;
        $vendor->save();

        if ($vendor->account) {
            $vendor->account->is_active = $vendor->is_active;
            $vendor->account->save();
        }

        $statusText = $vendor->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Vendor {$vendor->name} has been {$statusText}.");
    }
}
