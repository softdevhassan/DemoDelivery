<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Bilty;
use App\Exports\BiltyRegisterExport;
use App\Exports\ReportRowsExport;
use App\Services\DirectoryQuery;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Truck;
use App\Models\TruckArrival;
use App\Models\Vendor;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PrintController extends Controller
{
    /**
     * Render the single bilty transit receipt (falls back from legacy thermal receipt).
     */
    public function thermalBilty(string $code): View
    {
        return $this->printSingleBilty($code);
    }

    /**
     * Render single bilty on A4 sheet (Transit Receipt layout).
     */
    public function printSingleBilty(string $code): View
    {
        return $this->a4Bilty($code);
    }

    /**
     * Render bilty on A4 sheet (Transit Receipt layout).
     */
    public function a4Bilty(string $code): View
    {
        $bilty = Bilty::where('code', $code)
            ->with([
                'truckArrival.truck',
                'truckArrival.vendor',
                'party',
                'payments',
                'deliveryStaff',
                'deliveryAssignments.staff',
            ])
            ->firstOrFail();

        $isReprint = (int) $bilty->print_count > 0;
        $bilty->recordPrint();

        if ($bilty->party_id && $bilty->party) {
            $party = $bilty->party;
            // Previous ledger balance before this bilty's balance
            $previousBalance = max(0.0, (float) ($party->current_balance ?? $party->balance ?? 0.0) - (float) $bilty->balance_amount);
            $totalBalanceDue = round((float) $bilty->balance_amount + $previousBalance, 2);
        } else {
            $previousBalance = 0.00;
            $totalBalanceDue = (float) $bilty->balance_amount;
        }

        return view('print.a4-single-bilty', [
            'bilty' => $bilty,
            'isReprint' => $isReprint,
            'previousBalance' => $previousBalance,
            'totalBalanceDue' => $totalBalanceDue,
        ]);
    }

    /**
     * Record a print event for a bilty via AJAX endpoint.
     */
    public function recordBiltyPrint(string $code): JsonResponse
    {
        $bilty = Bilty::where('code', $code)->firstOrFail();
        $bilty->recordPrint();
        $bilty->refresh();

        return response()->json([
            'success' => true,
            'print_count' => (int) $bilty->print_count,
            'printed_at' => $bilty->printed_at?->format('d M Y, h:i A'),
        ]);
    }

    /**
     * Render all bilties belonging to a voucher on A4 sheets (strictly 4 bilties per page).
     */
    public function a4VoucherBilties(string $code): View
    {
        $arrival = TruckArrival::nonDraft()->where('code', $code)
            ->with([
                'truck',
                'vendor',
                'bilties.party',
                'bilties.truckArrival',
            ])
            ->firstOrFail();

        return view('print.a4-bilties', ['bilties' => $arrival->bilties, 'isSingle' => false]);
    }

    /**
     * Render multiple selected bilties on A4 sheets (strictly 4 bilties per page).
     */
    public function a4BulkBilties(Request $request): View
    {
        $codes = $request->input('codes');
        if (is_string($codes)) {
            $codes = explode(',', $codes);
        }
        $codes = is_array($codes) ? array_filter($codes) : [];

        $bilties = Bilty::whereIn('code', $codes)
            ->with([
                'truckArrival.truck',
                'truckArrival.vendor',
                'party',
            ])
            ->orderBy('id', 'asc')
            ->get();

        return view('print.a4-bilties', ['bilties' => $bilties, 'isSingle' => false]);
    }

    /**
     * Render the A4 Inward Truck Cargo Manifest for warehouse archives.
     */
    public function a4Manifest(string $code): View
    {
        $arrival = TruckArrival::nonDraft()->where('code', $code)
            ->with([
                'truck',
                'bilties.party',
                'bilties.payments',
                'bilties.deliveryAssignments.staff',
            ])
            ->firstOrFail();

        return view('print.a4-manifest', compact('arrival'));
    }

    /**
     * Render the A4 Driver Challan (driver-facing handover without confidential vendor margins).
     */
    public function a4DriverChallan(string $code): View
    {
        $manifest = TruckArrival::nonDraft()->where(function ($query) use ($code): void {
            $query->where('code', $code)
                ->orWhere('id', is_numeric($code) ? (int) $code : 0)
                ->orWhere('challan_no', $code);
        })
            ->with([
                'truck',
                'vendor',
                'vendorPayments',
                'bilties.party',
            ])
            ->firstOrFail();

        $settings = SettingService::all();

        return view('print.a4-driver-challan', compact('manifest', 'settings'));
    }

    /**
     * Render the A4 Delivery Run Sheet / Gate Pass for delivery staff.
     */
    public function a4RunSheet(string $code): View
    {
        $staff = null;
        $arrival = null;
        $bilties = collect();
        $sheetCode = $code;

        if (str_starts_with($code, 'DS')) {
            $staff = DeliveryStaff::where('code', $code)->firstOrFail();
            $assignmentIds = DB::table('delivery_assignment_staff')
                ->where('delivery_staff_id', $staff->id)
                ->pluck('delivery_assignment_id');

            $biltyIds = DeliveryAssignment::whereIn('id', $assignmentIds)->pluck('bilty_id');

            $bilties = Bilty::whereIn('id', $biltyIds)
                ->with(['truckArrival.truck', 'party'])
                ->orderBy('id', 'desc')
                ->get();
        } elseif (str_starts_with($code, 'TA')) {
            $arrival = TruckArrival::nonDraft()->where('code', $code)
                ->with(['truck', 'bilties.party'])
                ->firstOrFail();

            $bilties = $arrival->bilties;
        } elseif (str_starts_with($code, 'DA')) {
            $assignment = DeliveryAssignment::where('code', $code)
                ->with(['bilty.truckArrival.truck', 'bilty.party', 'staff'])
                ->firstOrFail();

            $staff = $assignment->staff->first();
            $bilties = collect([$assignment->bilty]);
        } else {
            // Fallback: try by staff code, then arrival
            $staff = DeliveryStaff::where('code', $code)->first();
            if ($staff) {
                $assignmentIds = DB::table('delivery_assignment_staff')
                    ->where('delivery_staff_id', $staff->id)
                    ->pluck('delivery_assignment_id');
                $biltyIds = DeliveryAssignment::whereIn('id', $assignmentIds)->pluck('bilty_id');
                $bilties = Bilty::whereIn('id', $biltyIds)->with(['truckArrival.truck', 'party'])->get();
            } else {
                $arrival = TruckArrival::nonDraft()->where('code', $code)->with(['truck', 'bilties.party'])->firstOrFail();
                $bilties = $arrival->bilties;
            }
        }

        return view('print.a4-run-sheet', compact('staff', 'arrival', 'bilties', 'sheetCode'));
    }

    /**
     * Render the A4 Monthly Party Account Statement & Ledger.
     */
    public function a4PartyLedger(Request $request, string $code): View
    {
        $party = Party::where('code', $code)->firstOrFail();

        $fromInput = $request->query('start_date') ?? $request->query('from_date') ?? $request->query('date_from');
        $startDate = $fromInput
            ? Carbon::parse((string) $fromInput)->startOfDay()
            : Carbon::now()->startOfMonth()->startOfDay();

        $toInput = $request->query('end_date') ?? $request->query('to_date') ?? $request->query('date_to');
        $endDate = $toInput
            ? Carbon::parse((string) $toInput)->endOfDay()
            : Carbon::now()->endOfDay();

        // 1. Fetch monthly credit bilties in date range
        $bilties = $party->bilties()
            ->where('payment_type', 'monthly_credit')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        // 2. Fetch payments received in date range
        $payments = $party->payments()
            ->whereBetween('payment_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get();

        // 3. Assemble and sort transactions chronologically
        $items = [];

        foreach ($bilties as $bilty) {
            $items[] = [
                'raw_date' => $bilty->created_at?->timestamp ?? 0,
                'date' => $bilty->created_at ? $bilty->created_at->format('d-M-Y') : now()->format('d-M-Y'),
                'ref' => '#' . $bilty->manual_bilty_no . ' (' . $bilty->code . ')',
                'description' => 'Freight: ' . $bilty->item_name . ' (' . $bilty->received_packages . ' pkgs ex Lahore)',
                'packages' => (int) $bilty->received_packages,
                'debit' => (float) $bilty->net_amount,
                'credit' => 0.0,
            ];
        }

        foreach ($payments as $payment) {
            $items[] = [
                'raw_date' => $payment->payment_date ? Carbon::parse($payment->payment_date)->timestamp : 0,
                'date' => $payment->payment_date ? Carbon::parse($payment->payment_date)->format('d-M-Y') : now()->format('d-M-Y'),
                'ref' => $payment->code,
                'description' => 'Payment Recv: ' . ucfirst(str_replace('_', ' ', $payment->payment_method)) . ($payment->transaction_ref ? ' [' . $payment->transaction_ref . ']' : ''),
                'packages' => 0,
                'debit' => 0.0,
                'credit' => (float) $payment->amount,
            ];
        }

        usort($items, static fn (array $a, array $b): int => $a['raw_date'] <=> $b['raw_date']);

        $transactions = $items;

        return view('print.a4-party-ledger', [
            'party' => $party,
            'transactions' => $transactions,
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
        ]);
    }

    /**
     * Render A4 Vendor / Transporter Ledger Statement.
     */
    public function a4VendorLedger(Request $request, string $code): View
    {
        $vendor = Vendor::where('code', $code)->firstOrFail();

        $fromDate = $request->query('from_date') ?? $request->query('start_date') ?? $request->query('date_from');
        $toDate = $request->query('to_date') ?? $request->query('end_date') ?? $request->query('date_to');

        $arrivalsQuery = $vendor->truckArrivals()->nonDraft()
            ->with('truck')
            ->orderBy('arrival_date', 'asc')
            ->orderBy('id', 'asc');

        $paymentsQuery = $vendor->payments()
            ->with('truckArrival')
            ->orderBy('payment_date', 'asc')
            ->orderBy('id', 'asc');

        if ($fromDate) {
            $from = Carbon::parse((string) $fromDate)->toDateString();
            $arrivalsQuery->whereDate('arrival_date', '>=', $from);
            $paymentsQuery->whereDate('payment_date', '>=', $from);
        }

        if ($toDate) {
            $to = Carbon::parse((string) $toDate)->toDateString();
            $arrivalsQuery->whereDate('arrival_date', '<=', $to);
            $paymentsQuery->whereDate('payment_date', '<=', $to);
        }

        $truckArrivals = $arrivalsQuery->get();
        $vendorPayments = $paymentsQuery->get();

        return view('print.a4-vendor-ledger', [
            'vendor' => $vendor,
            'truckArrivals' => $truckArrivals,
            'vendorPayments' => $vendorPayments,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }

    /**
     * Render filtered printable Bilty Register report.
     */
    public function biltyRegister(Request $request): View|BinaryFileResponse
    {
        if ($request->boolean('export')) {
            return Excel::download(new BiltyRegisterExport($request->query()), 'Bilty_Register_'.now()->format('Ymd_His').'.xlsx');
        }

        $query = Bilty::query()
            ->with(['truckArrival.truck', 'party', 'deliveryAssignments.staff'])
            ->orderBy('id', 'desc');

        \App\Services\BiltyRegisterFilters::apply($query, $request);
        $bilties = $query->get();

        return view('print.reports.bilty-register', compact('bilties'));
    }

    /**
     * Render printable Delivery Reconciliation report.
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

        $staffReport = [];
        $totalDispatchedCount = 0;
        $totalDeliveredCount = 0;
        $totalDispatchedAmount = 0.0;
        $totalCollectedAmount = 0.0;

        foreach ($staffMembers as $staff) {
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
            $dispatchedAmount = (float) $assignedBilties->sum('net_amount');

            $actualCashCollected = (float) \App\Models\Payment::where('delivery_staff_id', $staff->id)
                ->whereDate('payment_date', $selectedDate)
                ->sum('amount');

            $totalDispatchedCount += $totalAssignedCount;
            $totalDeliveredCount += $deliveredCount;
            $totalDispatchedAmount += $dispatchedAmount;
            $totalCollectedAmount += $actualCashCollected;

            $staffReport[] = [
                'staff' => $staff,
                'dispatched_amount' => $dispatchedAmount,
                'collected_amount' => $actualCashCollected,
                'bilties' => $assignedBilties,
            ];
        }

        return view('print.reports.delivery-reconciliation', compact(
            'selectedDate',
            'staffReport',
            'totalDispatchedCount',
            'totalDeliveredCount',
            'totalDispatchedAmount',
            'totalCollectedAmount'
        ));
    }

    /**
     * Render the Combined / Consolidated Party Monthly Bill.
     */
    public function combinedBill(Request $request): View
    {
        $rawIds = $request->input('ids') ?? $request->input('bilty_ids');
        $biltyIds = is_array($rawIds) ? $rawIds : array_filter(explode(',', (string) $rawIds));

        $bilties = Bilty::whereIn('id', $biltyIds)
            ->with(['truckArrival.truck', 'party', 'payments'])
            ->get();

        if ($bilties->isEmpty()) {
            abort(404, 'No valid bilties selected for combined billing.');
        }

        $partyIds = $bilties->pluck('party_id')->filter()->unique();
        $isSingleParty = ($partyIds->count() === 1 && $bilties->first()->party_id !== null);
        $party = $isSingleParty ? $bilties->first()->party : null;

        return view('print.combined-bill', [
            'bilties' => $bilties,
            'party' => $party,
            'isSingleParty' => $isSingleParty,
            'company' => SettingService::all(),
            'generatedAt' => Carbon::now(),
        ]);
    }

    /**
     * Render printable Party Aging report.
     */
    public function partyAging(Request $request): View
    {
        $parties = Party::where('is_monthly_credit', true)
            ->with(['bilties' => function ($q): void {
                $q->where('payment_type', 'monthly_credit')
                  ->where('balance_amount', '>', 0);
            }])
            ->get();

        $today = Carbon::today();
        $agingRows = [];

        foreach ($parties as $party) {
            $current = 0.0;
            $overdue30 = 0.0;
            $overdue60 = 0.0;

            foreach ($party->bilties as $bilty) {
                $due = (float) $bilty->balance_amount;
                if ($due <= 0) continue;

                $age = $bilty->created_at ? $today->diffInDays($bilty->created_at) : 0;
                if ($age <= 30) {
                    $current += $due;
                } elseif ($age <= 60) {
                    $overdue30 += $due;
                } else {
                    $overdue60 += $due;
                }
            }

            $totalDue = (float) $party->balance;
            if ($totalDue <= 0 && count($party->bilties) === 0) continue;

            $agingRows[] = [
                'party' => $party,
                'current' => $current,
                'overdue_30' => $overdue30,
                'overdue_60' => $overdue60,
                'total_due' => $totalDue,
                'unpaid_bilties_count' => $party->bilties->count(),
            ];
        }

        return view('print.reports.party-aging', compact('agingRows'));
    }

    /**
     * Render printable Truck Inward Arrivals / Manifests Register.
     */
    public function truckArrivals(Request $request): View|BinaryFileResponse
    {
        $filters = $request->all();
        $filters['search'] ??= $request->query('q');
        $query = TruckArrival::nonDraft()->voucherFilters($filters)
            ->with(['truck', 'bilties', 'vendor'])->orderByDesc('arrival_date')->orderByDesc('id');

        if ($request->filled('truck_id')) {
            $query->where('truck_id', (int) $request->query('truck_id'));
        }
        if ($request->filled('truck_no')) {
            $tNo = $request->query('truck_no');
            $query->whereHas('truck', fn ($q) => $q->where('truck_no', 'like', "%{$tNo}%"));
        }
        $manifests = $query->get();
        if ($request->boolean('export')) {
            return $this->downloadReport('Vouchers', $manifests);
        }

        return view('print.reports.truck-arrivals', compact('manifests'));
    }

    /**
     * Render printable Cash Collection & Payments Register.
     */
    public function payments(Request $request): View|BinaryFileResponse
    {
        $query = Payment::query()->with(['bilty', 'party', 'deliveryStaff', 'receivedBy'])->orderBy('id', 'desc');

        if ($request->filled('from_date')) {
            $query->whereDate('payment_date', '>=', $request->query('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('payment_date', '<=', $request->query('to_date'));
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->query('payment_method'));
        }
        if ($request->filled('type')) {
            if ($request->query('type') === 'bilty') {
                $query->whereNotNull('bilty_id');
            } elseif ($request->query('type') === 'party') {
                $query->whereNotNull('party_id');
            }
        }

        $payments = $query->get();
        if ($request->boolean('export')) {
            return $this->downloadReport('Payments', $payments);
        }

        return view('print.reports.payments', compact('payments'));
    }

    /**
     * Render printable Corporate Parties Directory & Receivables Ledger.
     */
    public function parties(Request $request): View|BinaryFileResponse
    {
        if ($request->query('type') === 'vendor') {
            return $this->vendors($request);
        }

        $parties = DirectoryQuery::parties($request)->withCount('bilties')->latest()->get();
        if ($request->boolean('export')) {
            return $this->downloadReport('Parties', $parties);
        }

        return view('print.reports.parties', ['parties' => $parties, 'isVendor' => false]);
    }

    public function vendors(Request $request): View|BinaryFileResponse
    {
        abort_unless($request->user()->hasPermission('vendors'), 403);
        $vendors = DirectoryQuery::vendors($request)
            ->withCount(['truckArrivals' => fn ($query) => $query->nonDraft()])->get();
        if ($request->boolean('export')) {
            return $this->downloadReport('Vendors', $vendors);
        }

        return view('print.reports.parties', ['parties' => $vendors, 'isVendor' => true]);
    }

    private function downloadReport(string $name, \Illuminate\Support\Collection $records): BinaryFileResponse
    {
        return Excel::download(new ReportRowsExport($name, $records), $name.'_'.now()->format('Ymd_His').'.xlsx');
    }

    /**
     * Render printable Transport Fleet Master Register.
     */
    public function trucks(Request $request): View|BinaryFileResponse
    {
        $query = Truck::query()->withCount(['truckArrivals' => fn ($q) => $q->nonDraft()])->orderBy('truck_no', 'asc');

        if ($request->filled('search')) {
            $s = $request->query('search');
            $query->where(function ($q) use ($s) {
                $q->where('truck_no', 'like', "%{$s}%")
                    ->orWhere('driver_name', 'like', "%{$s}%")
                    ->orWhere('transporter_name', 'like', "%{$s}%");
            });
        }

        $trucks = $query->get();
        if ($request->boolean('export')) {
            return $this->downloadReport('Trucks', $trucks);
        }

        return view('print.reports.trucks', compact('trucks'));
    }

    /**
     * Render printable Delivery Staff Roster & Local Dispatch Ledger.
     */
    public function deliveryStaff(Request $request): View|BinaryFileResponse
    {
        $query = DeliveryStaff::query()->orderBy('name', 'asc');

        if ($request->filled('is_active')) {
            $query->where('is_active', (bool) $request->query('is_active'));
        }
        if ($request->filled('search')) {
            $s = $request->query('search');
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        $staff = $query->get();
        if ($request->boolean('export')) {
            return $this->downloadReport('Delivery_Staff', $staff);
        }

        return view('print.reports.delivery-staff', compact('staff'));
    }
}
