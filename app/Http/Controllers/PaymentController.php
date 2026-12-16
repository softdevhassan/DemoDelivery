<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRequest;
use App\Models\Bilty;
use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    /**
     * Display the cashier daily collection ledger with filtering and summary metrics.
     */
    public function index(Request $request): View
    {
        $query = Payment::with([
            'bilty.truckArrival',
            'bilties.truckArrival',
            'party',
            'deliveryStaff',
            'receivedByUser',
        ]);

        // Date filter
        $fromDate = $request->input('from_date') ?? $request->input('date_from');
        $toDate = $request->input('to_date') ?? $request->input('date_to');

        if ($fromDate || $toDate) {
            if ($fromDate) {
                $query->whereDate('payment_date', '>=', $fromDate);
            }
            if ($toDate) {
                $query->whereDate('payment_date', '<=', $toDate);
            }
        } elseif ($request->filled('date')) {
            $query->whereDate('payment_date', $request->input('date'));
        }

        // Cashier / User filter
        if ($request->filled('cashier_id')) {
            $query->where('received_by_user_id', $request->input('cashier_id'));
        }

        // Delivery Boy filter
        if ($request->filled('delivery_staff_id')) {
            $query->where('delivery_staff_id', $request->input('delivery_staff_id'));
        }

        // Payment Method filter
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->input('payment_method'));
        }

        // Search by bilty manual number, code, party name, or transaction ref
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('transaction_ref', 'like', "%{$search}%")
                    ->orWhereHas('bilty', function ($bq) use ($search): void {
                        $bq->where('manual_bilty_no', 'like', "%{$search}%")
                            ->orWhere('receiver_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('bilties', function ($bq) use ($search): void {
                        $bq->where('manual_bilty_no', 'like', "%{$search}%")
                            ->orWhere('receiver_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('party', function ($pq) use ($search): void {
                        $pq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Calculate summary metrics on the filtered dataset
        $summaryQuery = clone $query;
        $totalCollected = (float) $summaryQuery->sum('amount');
        $cashTotal = (float) (clone $query)->where('payment_method', 'cash')->sum('amount');
        $bankTotal = (float) (clone $query)->where('payment_method', 'bank_transfer')->sum('amount');
        $chequeTotal = (float) (clone $query)->where('payment_method', 'cheque')->sum('amount');

        $payments = $query->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate((int) $request->input('per_page', 100))
            ->withQueryString();

        $deliveryStaff = DeliveryStaff::where('is_active', true)->orderBy('name')->get();
        $cashiers = User::orderBy('name')->get();

        return view('payments.index', [
            'payments' => $payments,
            'summary' => [
                'total_collected' => $totalCollected,
                'cash_total' => $cashTotal,
                'bank_total' => $bankTotal,
                'cheque_total' => $chequeTotal,
                'count' => $payments->total(),
            ],
            'deliveryStaff' => $deliveryStaff,
            'cashiers' => $cashiers,
            'filters' => $request->only(['date', 'from_date', 'to_date', 'date_from', 'date_to', 'cashier_id', 'delivery_staff_id', 'payment_method', 'search']),
        ]);
    }

    /**
     * Store a new installment payment against a bilty consignment.
     */
    public function store(PaymentRequest $request, Bilty $bilty): RedirectResponse|JsonResponse
    {
        $userId = Auth::id();
        $validated = $request->validated();

        $payment = $this->paymentService->recordBiltyPayment(
            bilty: $bilty,
            data: $validated,
            userId: $userId
        );

        $freshBilty = $bilty->fresh(['payments', 'party']);

        $message = sprintf(
            'Installment payment of Rs %s successfully recorded for Bilty #%s (%s). New Balance: Rs %s.',
            number_format((float) $payment->amount, 2),
            $freshBilty->manual_bilty_no,
            $freshBilty->code,
            number_format((float) $freshBilty->balance_amount, 2)
        );

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => [
                    'payment' => [
                        'id' => $payment->id,
                        'code' => $payment->code,
                        'amount' => (float) $payment->amount,
                        'payment_date' => $payment->payment_date->format('Y-m-d'),
                        'payment_method' => $payment->payment_method,
                        'transaction_ref' => $payment->transaction_ref,
                        'notes' => $payment->notes,
                    ],
                    'bilty' => [
                        'code' => $freshBilty->code,
                        'net_amount' => (float) $freshBilty->net_amount,
                        'paid_amount' => (float) $freshBilty->paid_amount,
                        'balance_amount' => (float) $freshBilty->balance_amount,
                        'payment_status' => $freshBilty->payment_status,
                    ],
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * View all historical installment payments for a specific bilty.
     */
    public function history(Request $request, Bilty $bilty): JsonResponse|View
    {
        $payments = $this->paymentService->getPaymentHistory($bilty);

        if ($request->expectsJson() || $request->wantsJson()) {
            $bilty->loadMissing('truckArrival');

            /** @var \Illuminate\Support\Collection<int, array<string, mixed>> $paymentList */
            $paymentList = $payments->map(fn (Payment $p): array => [
                'id' => $p->id,
                'code' => $p->code,
                'amount' => (float) $p->amount,
                'payment_date' => $p->payment_date ? $p->payment_date->format('d-M-Y') : '—',
                'payment_method' => ucfirst(str_replace('_', ' ', $p->payment_method ?? 'cash')),
                'delivery_boy' => $p->deliveryStaff?->name ?? 'Office / Cashier',
                'cashier' => $p->receivedByUser?->name ?? 'System',
                'transaction_ref' => $p->transaction_ref ?? '—',
                'notes' => $p->notes ?? '',
            ])->values();

            if ((float) $bilty->paid_amount > 0) {
                $recordedSum = (float) $payments->sum('amount');
                if ($payments->isEmpty() || $recordedSum < (float) $bilty->paid_amount) {
                    $initialPaid = max(0.0, round((float) $bilty->paid_amount - $recordedSum, 2));
                    if ($initialPaid > 0) {
                        $paymentList->prepend([
                            'id' => 'intake-' . $bilty->id,
                            'code' => 'VOUCHER-INTAKE',
                            'amount' => $initialPaid,
                            'payment_date' => $bilty->created_at ? $bilty->created_at->format('d-M-Y') : now()->format('d-M-Y'),
                            'payment_method' => 'Paid at Origin / Voucher Intake',
                            'delivery_boy' => 'Origin Hub',
                            'cashier' => 'System / Booking Cashier',
                            'transaction_ref' => 'Voucher #' . ($bilty->truckArrival?->challan_no ?? $bilty->truckArrival?->code ?? '—'),
                            'notes' => 'Cleared during voucher consignment arrival intake.',
                        ]);
                    }
                }
            }

            return response()->json([
                'status' => true,
                'data' => [
                    'bilty' => [
                        'code' => $bilty->code,
                        'manual_bilty_no' => $bilty->manual_bilty_no,
                        'receiver_name' => $bilty->receiver_name,
                        'net_amount' => (float) $bilty->net_amount,
                        'paid_amount' => (float) $bilty->paid_amount,
                        'balance_amount' => (float) $bilty->balance_amount,
                        'payment_status' => $bilty->payment_status,
                    ],
                    'payments' => $paymentList->all(),
                ],
            ]);
        }

        return view('payments.history-partial', [
            'bilty' => $bilty,
            'payments' => $payments,
        ]);
    }

    /**
     * Store bulk/settlement payment directly against a monthly corporate party.
     */
    public function storePartyPayment(Request $request, Party $party): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'in:cash,bank_transfer,cheque'],
            'payment_date' => ['nullable', 'date'],
            'transaction_ref' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $userId = Auth::id();
        $payment = $this->paymentService->recordPartyPayment($party, $validated, $userId);

        $message = sprintf(
            'Party settlement payment of Rs %s successfully credited to %s (%s). Current Balance: Rs %s.',
            number_format((float) $payment->amount, 2),
            $party->name,
            $party->code,
            number_format((float) $party->fresh()->balance, 2)
        );

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => [
                    'payment' => $payment,
                    'party' => $party->fresh(),
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Show form to create an independent or collective payment for multiple bilties.
     */
    public function create(Request $request): View
    {
        $parties = Party::orderBy('name')->get();
        $deliveryStaff = DeliveryStaff::where('is_active', true)->orderBy('name')->get();

        $selectedPartyId = $request->input('party_id');
        $biltyQuery = Bilty::with(['truckArrival', 'party'])
            ->where('balance_amount', '>', 0)
            ->orderBy('id', 'desc');

        if ($selectedPartyId) {
            $biltyQuery->where('party_id', $selectedPartyId);
        }

        $unpaidBilties = $biltyQuery->take(150)->get();

        return view('payments.create', [
            'parties' => $parties,
            'unpaidBilties' => $unpaidBilties,
            'deliveryStaff' => $deliveryStaff,
            'selectedPartyId' => $selectedPartyId,
            'preselectedBiltyIds' => (array) $request->input('bilty_ids', []),
        ]);
    }

    /**
     * Store an independent or collective payment across selected bilties.
     */
    public function storeIndependent(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'bilty_ids' => ['required', 'array', 'min:1'],
            'bilty_ids.*' => ['required', 'integer', 'exists:bilties,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'in:cash,bank_transfer,cheque'],
            'payment_date' => ['nullable', 'date'],
            'delivery_staff_id' => ['nullable', 'integer', 'exists:delivery_staff,id'],
            'transaction_ref' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        // Do not redistribute a mixed selection's payment onto the posted rows.
        Bilty::assertBillableIds($validated['bilty_ids']);
        $bilties = Bilty::whereIn('id', $validated['bilty_ids'])
            ->where('balance_amount', '>', 0)
            ->orderBy('id', 'asc')
            ->get();

        if ($bilties->isEmpty()) {
            return back()->with('error', 'Selected bilties are already fully settled.');
        }

        $totalBalance = (float) $bilties->sum('balance_amount');
        if ((float) $validated['amount'] > $totalBalance) {
            $err = sprintf(
                'Payment amount (Rs %s) cannot exceed the total outstanding balance of selected bilties (Rs %s).',
                number_format((float) $validated['amount'], 2),
                number_format($totalBalance, 2)
            );
            if ($request->wantsJson()) {
                return response()->json(['status' => false, 'message' => $err], 422);
            }
            return back()->withInput()->with('error', $err);
        }

        $payment = $this->paymentService->recordCollectivePayment(
            bilties: $bilties,
            data: $validated,
            userId: Auth::id()
        );

        $msg = sprintf(
            'Payment %s of Rs %s successfully recorded across %d bilties.',
            $payment->code,
            number_format((float) $payment->amount, 2),
            $bilties->count()
        );

        if ($request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => $msg,
                'data' => [
                    'code' => $payment->code,
                    'amount' => (float) $payment->amount,
                ],
            ]);
        }

        return redirect()->route('payments.show', $payment->code)->with('success', $msg);
    }

    /**
     * View detailed breakdown of a payment receipt showing all covered bilties and vouchers.
     */
    public function show(string $code): View
    {
        $payment = Payment::with([
            'bilty.truckArrival',
            'bilties.truckArrival',
            'party',
            'deliveryStaff',
            'receivedByUser',
        ])->where('code', $code)->firstOrFail();

        return view('payments.show', compact('payment'));
    }

    /**
     * Print payment receipt (A4 Slip).
     */
    public function printReceipt(string $code): View
    {
        $payment = Payment::with([
            'bilty.truckArrival',
            'bilties.truckArrival',
            'party',
            'deliveryStaff',
            'receivedByUser',
        ])->where('code', $code)->firstOrFail();

        return view('print.payment-receipt', compact('payment'));
    }
}
