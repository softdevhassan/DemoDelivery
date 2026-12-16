<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exports\BiltyRegisterExport;
use App\Models\Bilty;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Truck;
use App\Models\TruckArrival;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    /**
     * Operations Overview & Analytics Dashboard.
     */
    public function index(Request $request): View
    {
        $today = Carbon::today();

        // 1. Metric Cards
        $todayTrucksCount = TruckArrival::nonDraft()->whereDate('arrival_date', $today)->count();
        $todayBiltyCount = Bilty::nonDraft()->whereDate('created_at', $today)->count();
        $pendingDeliveriesCount = Bilty::nonDraft()->whereIn('delivery_status', ['in_warehouse', 'assigned', 'out_for_delivery'])->count();
        $todayCashCollected = (float) Payment::whereDate('payment_date', $today)->sum('amount');
        $totalOutstandingCredit = (float) Party::where('is_monthly_credit', true)->sum('balance');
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

        return view('reports.index', compact(
            'todayTrucksCount',
            'todayBiltyCount',
            'pendingDeliveriesCount',
            'todayCashCollected',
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

    /**
     * Comprehensive Bilty Register with advanced multi-filtering.
     */
    public function biltyRegister(Request $request): View
    {
        $isTrash = $request->boolean('trash');

        $query = $isTrash
            ? Bilty::onlyTrashed()
                ->with([
                    'truckArrival' => static fn ($q) => $q->withTrashed()->with('truck'),
                    'party',
                    'deliveryAssignments' => static fn ($q) => $q->withTrashed()->with('staff'),
                ])
                ->orderBy('deleted_at', 'desc')
            : Bilty::query()
                ->with([
                    'truckArrival.truck',
                    'party',
                    'deliveryAssignments.staff',
                ])
                ->orderBy('id', 'desc');

        \App\Services\BiltyRegisterFilters::apply($query, $request);

        // Summary metrics on filtered query before pagination
        $summaryQuery = clone $query;
        $totalCount = $summaryQuery->count();
        $totalBookedPackages = (int) $summaryQuery->sum('booked_packages');
        $totalReceivedPackages = (int) $summaryQuery->sum('received_packages');
        $totalShortages = (int) $summaryQuery->sum('shortage_packages');
        $totalFreightAmount = (float) $summaryQuery->sum('freight_amount');
        $totalNetAmount = (float) $summaryQuery->sum('net_amount');
        $totalPaidAmount = (float) $summaryQuery->sum('paid_amount');
        $totalBalanceAmount = (float) $summaryQuery->sum('balance_amount');

        $bilties = $query->paginate((int) $request->input('per_page', 100))->appends($request->all());

        $trashCount = Bilty::onlyTrashed()->count();

        // Filter dropdown options
        $trucks = Truck::where('is_active', true)->orderBy('truck_no')->get();
        $parties = Party::orderBy('name')->get();
        $deliveryStaff = DeliveryStaff::where('is_active', true)->orderBy('name')->get();

        return view('bilties.index', compact(
            'bilties',
            'trucks',
            'parties',
            'deliveryStaff',
            'totalCount',
            'totalBookedPackages',
            'totalReceivedPackages',
            'totalShortages',
            'totalFreightAmount',
            'totalNetAmount',
            'totalPaidAmount',
            'totalBalanceAmount',
            'isTrash',
            'trashCount'
        ));
    }

    /**
     * Download filtered Bilty Register in Excel format.
     */
    public function exportBiltyRegister(Request $request): BinaryFileResponse
    {
        $filename = 'Bilty_Register_' . Carbon::now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new BiltyRegisterExport($request->all()), $filename);
    }

    /**
     * Delivery Staff Daily Reconciliation & Cash Surrender report.
     */
    public function deliveryReconciliation(Request $request): View
    {
        $selectedDate = $request->input('date')
            ? Carbon::parse((string) $request->input('date'))->toDateString()
            : Carbon::today()->toDateString();

        $selectedStaffId = $request->filled('staff_id') && $request->input('staff_id') !== 'all'
            ? (int) $request->input('staff_id')
            : null;

        $staffQuery = DeliveryStaff::query()->where('is_active', true);
        if ($selectedStaffId) {
            $staffQuery->where('id', $selectedStaffId);
        }
        $staffMembers = $staffQuery->orderBy('name')->get();

        $reconciliationData = [];
        $totalOverallAssigned = 0;
        $totalOverallDelivered = 0;
        $totalOverallExpectedCash = 0.0;
        $totalOverallCashCollected = 0.0;

        foreach ($staffMembers as $staff) {
            // Find assignments involving this staff member
            $assignmentIds = DB::table('delivery_assignment_staff')
                ->where('delivery_staff_id', $staff->id)
                ->pluck('delivery_assignment_id');

            $assignedBilties = Bilty::whereIn('id', function ($sub) use ($assignmentIds): void {
                $sub->select('bilty_id')
                    ->from('delivery_assignments')
                    ->whereIn('id', $assignmentIds);
            })
            ->with(['truckArrival.truck', 'party', 'payments'])
            ->get();

            $totalAssignedCount = $assignedBilties->count();
            $deliveredCount = $assignedBilties->where('delivery_status', 'delivered')->count();
            $pendingCount = $assignedBilties->whereIn('delivery_status', ['assigned', 'out_for_delivery', 'in_warehouse'])->count();
            $returnedCount = $assignedBilties->where('delivery_status', 'returned')->count();

            $packagesHandedOver = (int) $assignedBilties->sum('received_packages');
            $packagesDelivered = (int) $assignedBilties->where('delivery_status', 'delivered')->sum('received_packages');

            // Expected COD cash to collect
            $expectedCash = (float) $assignedBilties
                ->where('payment_type', 'to_pay')
                ->sum('net_amount');

            // Actual cash payments collected by this staff member on selected date
            $actualCashCollected = (float) Payment::where('delivery_staff_id', $staff->id)
                ->whereDate('payment_date', $selectedDate)
                ->sum('amount');

            $variance = $expectedCash - $actualCashCollected;

            $totalOverallAssigned += $totalAssignedCount;
            $totalOverallDelivered += $deliveredCount;
            $totalOverallExpectedCash += $expectedCash;
            $totalOverallCashCollected += $actualCashCollected;

            $reconciliationData[] = [
                'staff' => $staff,
                'total_assigned' => $totalAssignedCount,
                'delivered' => $deliveredCount,
                'pending' => $pendingCount,
                'returned' => $returnedCount,
                'packages_handed' => $packagesHandedOver,
                'packages_delivered' => $packagesDelivered,
                'expected_cash' => $expectedCash,
                'cash_collected' => $actualCashCollected,
                'variance' => $variance,
                'bilties' => $assignedBilties,
            ];
        }

        $allStaffOptions = DeliveryStaff::where('is_active', true)->orderBy('name')->get();

        return view('reports.delivery-reconciliation', compact(
            'reconciliationData',
            'allStaffOptions',
            'selectedDate',
            'selectedStaffId',
            'totalOverallAssigned',
            'totalOverallDelivered',
            'totalOverallExpectedCash',
            'totalOverallCashCollected'
        ));
    }

    /**
     * Monthly Party Outstanding Receivables & Aging Report.
     */
    public function partyAging(Request $request): View
    {
        $parties = Party::where('is_monthly_credit', true)
            ->with(['bilties' => function ($q): void {
                $q->where('payment_type', 'monthly_credit')
                  ->where('balance_amount', '>', 0);
            }, 'payments' => function ($q): void {
                $q->orderBy('payment_date', 'desc');
            }])
            ->get();

        $today = Carbon::today();
        $agingRows = [];

        $totalOutstandingSum = 0.0;
        $totalCurrentSum = 0.0;
        $total30Sum = 0.0;
        $total60Sum = 0.0;
        $total90PlusSum = 0.0;

        foreach ($parties as $party) {
            $currentBucket = 0.0;   // 0 - 30 days
            $bucket31to60 = 0.0;   // 31 - 60 days
            $bucket61to90 = 0.0;   // 61 - 90 days
            $bucket90Plus = 0.0;   // > 90 days

            foreach ($party->bilties as $bilty) {
                $dueAmount = (float) $bilty->balance_amount;
                if ($dueAmount <= 0) {
                    continue;
                }

                $ageDays = $bilty->created_at ? $today->diffInDays($bilty->created_at) : 0;

                if ($ageDays <= 30) {
                    $currentBucket += $dueAmount;
                } elseif ($ageDays <= 60) {
                    $bucket31to60 += $dueAmount;
                } elseif ($ageDays <= 90) {
                    $bucket61to90 += $dueAmount;
                } else {
                    $bucket90Plus += $dueAmount;
                }
            }

            $totalPartyBalance = (float) $party->balance;
            if ($totalPartyBalance <= 0 && count($party->bilties) === 0) {
                // If party has zero balance, skip unless requested
                continue;
            }

            $lastPayment = $party->payments->first();

            $totalOutstandingSum += $totalPartyBalance;
            $totalCurrentSum += $currentBucket;
            $total30Sum += $bucket31to60;
            $total60Sum += $bucket61to90;
            $total90PlusSum += $bucket90Plus;

            $agingRows[] = [
                'party' => $party,
                'total_balance' => $totalPartyBalance,
                'current' => $currentBucket,
                'bucket_31_60' => $bucket31to60,
                'bucket_61_90' => $bucket61to90,
                'bucket_90_plus' => $bucket90Plus,
                'unpaid_bilties_count' => $party->bilties->count(),
                'last_payment_date' => $lastPayment ? Carbon::parse($lastPayment->payment_date)->format('d-M-Y') : 'None',
                'last_payment_amount' => $lastPayment ? (float) $lastPayment->amount : 0.0,
            ];
        }

        // Sort descending by total balance
        usort($agingRows, static fn (array $a, array $b): int => $b['total_balance'] <=> $a['total_balance']);

        return view('reports.party-aging', compact(
            'agingRows',
            'totalOutstandingSum',
            'totalCurrentSum',
            'total30Sum',
            'total60Sum',
            'total90PlusSum'
        ));
    }
}
