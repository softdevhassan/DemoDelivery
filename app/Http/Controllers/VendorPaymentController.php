<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\VendorPaymentRequest;
use App\Models\Account;
use App\Models\TruckArrival;
use App\Models\Vendor;
use App\Models\VendorPayment;
use App\Services\AccountingService;
use App\Services\CodeGeneratorService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VendorPaymentController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Display a listing of vendor freight payout settlements.
     */
    public function index(Request $request): View
    {
        $query = VendorPayment::query()
            ->with(['vendor', 'paymentAccount', 'creator', 'truckArrival'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id');

        if ($request->filled('vendor_id')) {
            $query->where('vendor_id', $request->vendor_id);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        $fromDate = $request->input('from_date') ?? $request->input('date_from');
        $toDate = $request->input('to_date') ?? $request->input('date_to');

        if ($fromDate) {
            $query->whereDate('payment_date', '>=', $fromDate);
        }
        if ($toDate) {
            $query->whereDate('payment_date', '<=', $toDate);
        }

        $summaryQuery = clone $query;
        $totalPaid = (float) $summaryQuery->sum('amount');

        $payments = $query->paginate(100)->withQueryString();

        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();
        $paymentAccounts = Account::where('is_active', true)
            ->whereIn('sub_type', ['cash', 'bank'])
            ->orderBy('code')
            ->get();

        $prefillVendorId = $request->query('vendor_id');
        $prefillArrivalId = $request->query('arrival_id');
        $prefillAmount = $request->query('amount');

        $recentArrivals = TruckArrival::nonDraft()->select('id', 'code', 'challan_no', 'vendor_id')
            ->latest('id')
            ->take(50)
            ->get();

        return view('vendors.payments', [
            'payments' => $payments,
            'vendors' => $vendors,
            'paymentAccounts' => $paymentAccounts,
            'totalPaid' => $totalPaid,
            'filters' => $request->only(['vendor_id', 'payment_method', 'from_date', 'to_date', 'date_from', 'date_to']),
            'prefillVendorId' => $prefillVendorId,
            'prefillArrivalId' => $prefillArrivalId,
            'prefillAmount' => $prefillAmount,
            'recentArrivals' => $recentArrivals,
        ]);
    }

    /**
     * Get unpaid / partially paid inward truck arrivals for a vendor.
     */
    public function getUnpaidVouchers(int|Vendor $vendor): \Illuminate\Http\JsonResponse
    {
        $vendorId = $vendor instanceof Vendor ? $vendor->id : (int) $vendor;

        $vouchers = TruckArrival::nonDraft()->where('vendor_id', $vendorId)
            ->with(['truck', 'vendorPayments'])
            ->orderBy('arrival_date')
            ->orderBy('id')
            ->get()
            ->filter(fn(TruckArrival $a) => $a->remaining_balance > 0.00)
            ->map(function (TruckArrival $a) {
                return [
                    'id' => $a->id,
                    'code' => $a->code,
                    'challan_no' => $a->challan_no ?: $a->code,
                    'arrival_date' => $a->arrival_date ? $a->arrival_date->format('d M Y') : '—',
                    'truck_no' => $a->truck_no ?? ($a->truck?->truck_no ?? '—'),
                    'net_payable' => (float) $a->net_payable_amount,
                    'total_paid' => (float) $a->total_paid_to_vendor,
                    'remaining_balance' => (float) $a->remaining_balance,
                    'status' => $a->payment_status,
                ];
            })
            ->values();

        return response()->json([
            'status' => true,
            'vouchers' => $vouchers,
        ]);
    }

    /**
     * Record a new vendor payout settlement with multi-voucher FIFO allocation.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vendor_id' => ['required', 'integer', 'exists:vendors,id'],
            'truck_arrival_id' => ['nullable', 'integer', 'exists:truck_arrivals,id'],
            'selected_arrival_ids' => ['nullable', 'array'],
            'selected_arrival_ids.*' => ['integer', 'exists:truck_arrivals,id'],
            'payment_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:50'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $createdPayments = DB::transaction(function () use ($validated, $request): array {
            $vendor = Vendor::findOrFail($validated['vendor_id']);
            $paymentDate = Carbon::parse($validated['payment_date']);
            $totalAmount = (float) $validated['amount'];
            $paymentAccountId = (int) $validated['payment_account_id'];
            $paymentMethod = $validated['payment_method'];
            $referenceNo = $validated['reference_no'] ?? null;
            $notes = $validated['notes'] ?? null;
            $userId = Auth::id() ?? 1;

            // Collect selected voucher IDs
            $selectedIds = $request->input('selected_arrival_ids', []);
            if (empty($selectedIds) && !empty($validated['truck_arrival_id'])) {
                $selectedIds = [(int) $validated['truck_arrival_id']];
            }

            $payments = [];

            if (!empty($selectedIds)) {
                $arrivals = TruckArrival::nonDraft()->where('vendor_id', $vendor->id)->whereIn('id', $selectedIds)
                    ->with('vendorPayments')
                    ->orderBy('arrival_date')
                    ->orderBy('id')
                    ->get();

                if ($arrivals->count() !== count(array_unique($selectedIds))) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'selected_arrival_ids' => 'Select only finalized vouchers for this vendor.',
                    ]);
                }

                $remainingToAllocate = $totalAmount;

                foreach ($arrivals as $arrival) {
                    if ($remainingToAllocate <= 0.00) {
                        break;
                    }

                    $voucherDue = (float) $arrival->remaining_balance;
                    if ($voucherDue <= 0.00) {
                        continue;
                    }

                    $allocAmount = min($remainingToAllocate, $voucherDue);
                    $allocAmount = round($allocAmount, 2);

                    if ($allocAmount > 0.00) {
                        $code = $this->codeGenerator->generate('VP', 'vendor_payments', 'code', $paymentDate);

                        $vp = VendorPayment::create([
                            'code' => $code,
                            'vendor_id' => $vendor->id,
                            'truck_arrival_id' => $arrival->id,
                            'payment_account_id' => $paymentAccountId,
                            'amount' => $allocAmount,
                            'payment_date' => $paymentDate->toDateString(),
                            'payment_method' => $paymentMethod,
                            'reference_no' => $referenceNo,
                            'notes' => $notes ? "{$notes} (Allocated to Voucher #{$arrival->challan_no})" : "Settlement for Inward Voucher #{$arrival->challan_no}",
                            'created_by_user_id' => $userId,
                        ]);

                        $this->accountingService->recordVendorPayment($vp, (int) $userId);
                        $arrival->refresh();
                        $arrival->syncPaymentStatus();

                        $payments[] = $vp;
                        $remainingToAllocate = round($remainingToAllocate - $allocAmount, 2);
                    }
                }

                // If any excess amount remains after clearing selected vouchers
                if ($remainingToAllocate > 0.00) {
                    $code = $this->codeGenerator->generate('VP', 'vendor_payments', 'code', $paymentDate);
                    $vp = VendorPayment::create([
                        'code' => $code,
                        'vendor_id' => $vendor->id,
                        'truck_arrival_id' => null,
                        'payment_account_id' => $paymentAccountId,
                        'amount' => $remainingToAllocate,
                        'payment_date' => $paymentDate->toDateString(),
                        'payment_method' => $paymentMethod,
                        'reference_no' => $referenceNo,
                        'notes' => $notes ? "{$notes} (Excess advance / unallocated balance)" : 'General vendor advance / unallocated freight payment',
                        'created_by_user_id' => $userId,
                    ]);

                    $this->accountingService->recordVendorPayment($vp, (int) $userId);
                    $payments[] = $vp;
                }
            } else {
                // No voucher selected: unlinked general vendor payout
                $code = $this->codeGenerator->generate('VP', 'vendor_payments', 'code', $paymentDate);
                $vp = VendorPayment::create([
                    'code' => $code,
                    'vendor_id' => $vendor->id,
                    'truck_arrival_id' => null,
                    'payment_account_id' => $paymentAccountId,
                    'amount' => $totalAmount,
                    'payment_date' => $paymentDate->toDateString(),
                    'payment_method' => $paymentMethod,
                    'reference_no' => $referenceNo,
                    'notes' => $notes,
                    'created_by_user_id' => $userId,
                ]);

                $this->accountingService->recordVendorPayment($vp, (int) $userId);
                $payments[] = $vp;
            }

            $vendor->recalculateBalance();

            return $payments;
        });

        $count = count($createdPayments);
        $msg = "Vendor payout of Rs. " . number_format((float) $validated['amount'], 2) . " recorded successfully ({$count} allocation line" . ($count > 1 ? 's' : '') . ").";

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Print vendor payment receipt slip.
     */
    public function print(VendorPayment $vendorPayment): View
    {
        $vendorPayment->load(['vendor.account', 'paymentAccount', 'creator']);

        return view('print.vendor-payment', [
            'payment' => $vendorPayment,
        ]);
    }
}

