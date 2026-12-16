<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\PartyRequest;
use App\Models\Party;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartyController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService
    ) {}
    /**
     * Display a listing of parties with search and account type filtering.
     */
    public function index(Request $request): View
    {
        $query = \App\Services\DirectoryQuery::parties($request);
        $parties = $query->latest()->paginate((int) $request->input('per_page', 100))->withQueryString();

        $stats = [
            'total' => Party::count(),
            'monthly_credit' => Party::where('is_monthly_credit', true)->count(),
            'cod' => Party::where('is_monthly_credit', false)->count(),
            'total_balance' => (float) Party::where('is_monthly_credit', true)->sum('balance'),
        ];

        return view('parties.index', compact('parties', 'stats'));
    }

    /**
     * Show the form for creating a new party.
     */
    public function create(): View
    {
        return view('parties.create');
    }

    /**
     * Store a newly created party in storage.
     */
    public function store(PartyRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if (!isset($data['is_active'])) {
            $data['is_active'] = true;
        }
        if (!isset($data['is_monthly_credit'])) {
            $data['is_monthly_credit'] = true;
        }
        if (!isset($data['balance'])) {
            $data['balance'] = 0.00;
        }

        $party = Party::create($data);

        // Auto-create & link Account in Chart of Accounts
        $this->accountingService->ensureAccountForParty($party);

        return redirect()->route('parties.index')
            ->with('success', "Party {$party->name} registered ({$party->code}).");
    }

    /**
     * Display the specified party ledger statement and consignment history.
     */
    public function show(Party $party, Request $request): View
    {
        // Load bilties with filtering support
        $biltiesQuery = $party->bilties()->with('truckArrival')->latest();

        $startDate = $request->input('start_date') ?? $request->input('from_date') ?? $request->input('date_from');
        if ($startDate) {
            $biltiesQuery->whereDate('created_at', '>=', $startDate);
        }
        $endDate = $request->input('end_date') ?? $request->input('to_date') ?? $request->input('date_to');
        if ($endDate) {
            $biltiesQuery->whereDate('created_at', '<=', $endDate);
        }

        $bilties = $biltiesQuery->paginate((int) $request->input('per_page', 100))->withQueryString();

        // Load payments
        $payments = $party->payments()->latest()->take(20)->get();

        // Calculate statement aggregates
        $totalDebit = (float) $party->bilties()->where('payment_type', 'monthly_credit')->sum('net_amount');
        $totalCredit = (float) $party->payments()->sum('amount');

        return view('parties.show', compact('party', 'bilties', 'payments', 'totalDebit', 'totalCredit'));
    }

    /**
     * Show the form for editing the specified party.
     */
    public function edit(Party $party): View
    {
        return view('parties.edit', compact('party'));
    }

    /**
     * Update the specified party in storage.
     */
    public function update(PartyRequest $request, Party $party): RedirectResponse
    {
        $party->update($request->validated());

        // Sync Account in Chart of Accounts
        $this->accountingService->ensureAccountForParty($party);

        return redirect()->route('parties.index')
            ->with('success', "Party {$party->name} updated.");
    }

    /**
     * Remove the specified party from storage.
     */
    public function destroy(Party $party): RedirectResponse
    {
        if ($party->bilties()->withoutGlobalScope('excludeDrafts')->exists() || $party->payments()->exists()) {
            return redirect()->route('parties.index')
                ->with('error', "Cannot delete party {$party->name} because active biltys or payment transactions exist. Deactivate instead.");
        }

        $name = $party->name;
        $party->delete();

        return redirect()->route('parties.index')
            ->with('success', "Party {$name} deleted.");
    }

    /**
     * Toggle active/inactive status.
     */
    public function toggleStatus(Party $party): RedirectResponse
    {
        $party->is_active = !$party->is_active;
        $party->save();

        $statusLabel = $party->is_active ? 'activated' : 'deactivated';

        return redirect()->back()
            ->with('success', "Party {$party->name} {$statusLabel}.");
    }
}
