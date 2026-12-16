<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Bilty;
use App\Models\DeliveryStaff;
use App\Models\Expense;
use App\Models\JournalEntryLine;
use App\Models\Party;
use App\Models\Payment;
use App\Models\SalaryPayment;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\VendorPayment;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the operational logistics dashboard.
     */
    public function index(): View
    {
        $today = Carbon::today();

        // 1. Top Metric Cards Requested by Client
        $cashCounterAccount = Account::where('code', '1010')->first();

        // Inflow: Cash Collected Today
        if ($cashCounterAccount) {
            $todayCashCollected = (float) JournalEntryLine::where('account_id', $cashCounterAccount->id)
                ->whereHas('journalEntry', fn($q) => $q->whereDate('entry_date', $today)->whereNotIn('reference_type', ['transfer', 'account_transfer']))
                ->sum('debit');
        } else {
            $todayPayments = (float) Payment::whereDate('payment_date', $today)
                ->orWhere(fn($q) => $q->whereNull('payment_date')->whereDate('created_at', $today))
                ->sum('amount');

            $todayPaidBilties = (float) Bilty::nonDraft()->whereDate('created_at', $today)
                ->where('payment_type', 'paid')
                ->whereDoesntHave('payments')
                ->sum('paid_amount');

            $todayCashCollected = round($todayPayments + $todayPaidBilties, 2);
        }

        // Outflow: Daily Expense / Cash Disbursements & Transfers Today from Cash Counter
        if ($cashCounterAccount) {
            $todayExpense = (float) JournalEntryLine::where('account_id', $cashCounterAccount->id)
                ->whereHas('journalEntry', fn($q) => $q->whereDate('entry_date', $today))
                ->sum('credit');
        } else {
            $todayGeneralExpense = (float) Expense::whereDate('expense_date', $today)->sum('amount');
            $todayVendorPayouts = (float) VendorPayment::whereDate('payment_date', $today)->sum('amount');
            $todaySalaryExpense = (float) SalaryPayment::whereDate('payment_date', $today)->sum('net_salary');

            $todayExpense = round($todayGeneralExpense + $todayVendorPayouts + $todaySalaryExpense, 2);
        }

        $todayCashCollected = round($todayCashCollected, 2);
        $todayExpense = round($todayExpense, 2);

        $previousCashBalance = 0.0;
        if ($cashCounterAccount) {
            $baseOpening = (float) ($cashCounterAccount->opening_balance ?? 0.0);
            if ($cashCounterAccount->isDebitNormal() && $cashCounterAccount->opening_balance_type === 'credit') {
                $baseOpening = -$baseOpening;
            }

            $priorLines = JournalEntryLine::query()
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
                ->where('journal_entry_lines.account_id', $cashCounterAccount->id)
                ->whereDate('journal_entries.entry_date', '<', $today)
                ->selectRaw('SUM(journal_entry_lines.debit) as prior_debit, SUM(journal_entry_lines.credit) as prior_credit')
                ->first();

            $previousCashBalance = round($baseOpening + ((float) ($priorLines->prior_debit ?? 0) - (float) ($priorLines->prior_credit ?? 0)), 2);
        }

        // Cash in Hand: Previous Cash Balance + Cash Collected Today - Daily Expense Today
        $cashInHand = round($previousCashBalance + $todayCashCollected - $todayExpense, 2);
        $cashAccountBalance = $cashCounterAccount ? (float) ($cashCounterAccount->current_balance ?? 0.0) : 0.0;

        $totalCredit = (float) Bilty::nonDraft()->where('balance_amount', '>', 0)->sum('balance_amount');

        // Additional stats
        $todayTrucksCount = TruckArrival::nonDraft()->whereDate('arrival_date', $today)->count();
        $todayBiltyCount = Bilty::nonDraft()->whereDate('created_at', $today)->count();
        $pendingDeliveriesCount = Bilty::nonDraft()->whereIn('delivery_status', ['in_warehouse', 'assigned', 'out_for_delivery'])->count();
        $totalOutstandingCredit = $totalCredit;
        $todayDeliveredCount = Bilty::nonDraft()->where('delivery_status', 'delivered')->whereDate('updated_at', $today)->count();
        $totalPackagesInWarehouse = (int) Bilty::nonDraft()->where('delivery_status', 'in_warehouse')->sum('received_packages');

        // 2. Chart 1: 14-Day Freight Volume & Consignment Count
        $daysLabels = [];
        $freightData = [];
        $biltyCountData = [];

        for ($i = 13; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dateStr = $date->toDateString();
            $daysLabels[] = $date->format('d M');

            // Daily freight: sum of net_amount of bilties created on that date
            $dailyFreight = (float) Bilty::nonDraft()->whereDate('created_at', $dateStr)->sum('net_amount');
            $dailyCount = Bilty::nonDraft()->whereDate('created_at', $dateStr)->count();

            $freightData[] = round($dailyFreight, 2);
            $biltyCountData[] = $dailyCount;
        }

        // 3. Chart 2: Delivery Status Distribution
        $statuses = [
            'in_warehouse' => 'In Warehouse',
            'assigned' => 'Assigned',
            'out_for_delivery' => 'Out for Delivery',
            'delivered' => 'Delivered',
            'returned' => 'Returned',
        ];
        $statusLabels = array_values($statuses);
        $statusCounts = [];
        foreach (array_keys($statuses) as $st) {
            $statusCounts[] = Bilty::nonDraft()->where('delivery_status', $st)->count();
        }

        // 4. Chart 3: Payment Mode Breakdown
        $paymentTypeLabels = ['To Pay (COD)', 'Paid (Lahore)', 'Monthly Credit'];
        $paymentTypeTotals = [
            round((float) Bilty::nonDraft()->where('payment_type', 'to_pay')->sum('net_amount'), 2),
            round((float) Bilty::nonDraft()->where('payment_type', 'paid')->sum('net_amount'), 2),
            round((float) Bilty::nonDraft()->where('payment_type', 'monthly_credit')->sum('net_amount'), 2),
        ];

        // 5. Recent Inward Manifests
        $recentArrivals = TruckArrival::nonDraft()->with('truck')
            ->orderBy('arrival_date', 'desc')
            ->orderBy('id', 'desc')
            ->take(6)
            ->get();

        // 6. Top Credit Parties with Outstanding Balances
        $topCreditParties = Party::where('is_monthly_credit', true)
            ->where('balance', '>', 0)
            ->orderBy('balance', 'desc')
            ->take(6)
            ->get();

        return view('dashboard', compact(
            'previousCashBalance',
            'cashInHand',
            'cashAccountBalance',
            'totalCredit',
            'todayCashCollected',
            'todayExpense',
            'todayTrucksCount',
            'todayBiltyCount',
            'pendingDeliveriesCount',
            'totalOutstandingCredit',
            'todayDeliveredCount',
            'totalPackagesInWarehouse',
            'daysLabels',
            'freightData',
            'biltyCountData',
            'statusLabels',
            'statusCounts',
            'paymentTypeLabels',
            'paymentTypeTotals',
            'recentArrivals',
            'topCreditParties'
        ));
    }
}
