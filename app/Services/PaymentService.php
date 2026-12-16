<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Bilty;
use App\Models\Party;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentService
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator,
        protected AccountingService $accountingService
    ) {}

    /**
     * Record an installment payment against a specific consignment/bilty.
     *
     * @param array{
     *     amount: float|int|string,
     *     payment_method: string,
     *     payment_date?: string|null,
     *     delivery_staff_id?: int|string|null,
     *     transaction_ref?: string|null,
     *     notes?: string|null
     * } $data
     * @param  int|null  $userId  Cashier / user receiving payment
     */
    public function recordBiltyPayment(Bilty $bilty, array $data, ?int $userId = null): Payment
    {
        $amount = (float) $data['amount'];
        $discountAmount = max(0.0, (float) ($data['discount_amount'] ?? 0));

        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        if ($bilty->truckArrival?->status === 'draft') {
            throw new InvalidArgumentException('Finalize the voucher before receiving payment.');
        }
        $currentBalance = (float) $bilty->balance_amount;
        if (($amount + $discountAmount) > $currentBalance) {
            throw new InvalidArgumentException(
                sprintf('Payment + Discount (Rs %0.2f) cannot exceed current balance (Rs %0.2f).', $amount + $discountAmount, $currentBalance)
            );
        }

        return DB::transaction(function () use ($bilty, $data, $amount, $discountAmount, $userId): Payment {
            $paymentDate = ! empty($data['payment_date'])
                ? Carbon::parse($data['payment_date'])->toDateString()
                : Carbon::now()->toDateString();

            $staffId = ! empty($data['delivery_staff_id']) ? (int) $data['delivery_staff_id'] : null;

            $payment = $bilty->recordPayment(
                amount: $amount,
                method: $data['payment_method'],
                staffId: $staffId,
                receivedByUserId: $userId,
                notes: $data['notes'] ?? null,
                transactionRef: $data['transaction_ref'] ?? null,
                paymentDate: $paymentDate,
                discountAmount: $discountAmount
            );

            if (\Illuminate\Support\Facades\Schema::hasTable('bilty_payment')) {
                $payment->bilties()->syncWithoutDetaching([$bilty->id => ['allocated_amount' => $amount]]);
            }

            $this->accountingService->recordCustomerPayment($payment, $userId ?? (int) (Auth::id() ?? 1));

            return $payment;
        });
    }

    /**
     * Record a collective / bulk payment across multiple bilties (full or partial).
     *
     * @param iterable<\App\Models\Bilty> $bilties
     * @param array{
     *     amount: float|int|string,
     *     payment_method: string,
     *     payment_date?: string|null,
     *     delivery_staff_id?: int|string|null,
     *     transaction_ref?: string|null,
     *     notes?: string|null
     * } $data
     */
    public function recordCollectivePayment(iterable $bilties, array $data, ?int $userId = null): Payment
    {
        $amount = (float) $data['amount'];
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        $biltiesCollection = collect($bilties);
        Bilty::assertBillableIds($biltiesCollection->pluck('id')->all());
        $totalBalance = (float) $biltiesCollection->sum('balance_amount');
        if ($amount > $totalBalance) {
            throw new InvalidArgumentException(sprintf(
                'Payment amount (Rs %s) cannot exceed total outstanding balance of selected bilties (Rs %s).',
                number_format($amount, 2),
                number_format($totalBalance, 2)
            ));
        }

        return DB::transaction(function () use ($bilties, $data, $amount, $userId): Payment {
            $code = app(CodeGeneratorService::class)->generate('PY', 'payments');
            $paymentDate = ! empty($data['payment_date'])
                ? Carbon::parse($data['payment_date'])->toDateString()
                : Carbon::now()->toDateString();

            $biltiesCollection = collect($bilties);
            $countBilties = $biltiesCollection->count();

            // Detect if all bilties share a common party
            $partyId = null;
            $uniquePartyIds = $biltiesCollection->pluck('party_id')->filter()->unique();
            if ($uniquePartyIds->count() === 1) {
                $partyId = $uniquePartyIds->first();
            }

            $primaryBiltyId = $countBilties === 1 ? $biltiesCollection->first()->id : null;
            $defaultNotes = $countBilties > 1 ? "Combined Bill Settlement ({$countBilties} bilties)" : null;

            $payment = Payment::create([
                'code' => $code,
                'bilty_id' => $primaryBiltyId,
                'party_id' => $partyId,
                'delivery_staff_id' => ! empty($data['delivery_staff_id']) ? (int) $data['delivery_staff_id'] : null,
                'received_by_user_id' => $userId,
                'amount' => $amount,
                'payment_date' => $paymentDate,
                'payment_method' => $data['payment_method'] ?? 'cash',
                'transaction_ref' => $data['transaction_ref'] ?? null,
                'notes' => $data['notes'] ?? $defaultNotes,
            ]);

            // Allocate amount across bilties (FIFO allocation)
            $remaining = $amount;
            foreach ($biltiesCollection as $bilty) {
                $balance = (float) $bilty->balance_amount;
                $allocated = ($remaining > 0 && $balance > 0) ? min($balance, $remaining) : 0.0;

                if (\Illuminate\Support\Facades\Schema::hasTable('bilty_payment')) {
                    $payment->bilties()->attach($bilty->id, ['allocated_amount' => $allocated]);
                }

                $remaining -= $allocated;

                $bilty->recalculateFinancials();
                $bilty->save();

                if ($bilty->party_id && $bilty->party) {
                    $bilty->party->recalculateBalance();
                }
            }

            $this->accountingService->recordCustomerPayment($payment, $userId ?? (int) (Auth::id() ?? 1));

            return $payment;
        });
    }

    /**
     * Record a bulk settlement payment directly against a monthly corporate party.
     *
     * @param array{
     *     amount: float|int|string,
     *     payment_method: string,
     *     payment_date?: string|null,
     *     transaction_ref?: string|null,
     *     notes?: string|null
     * } $data
     */
    public function recordPartyPayment(Party $party, array $data, ?int $userId = null): Payment
    {
        $amount = (float) $data['amount'];

        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        return DB::transaction(function () use ($party, $data, $amount, $userId): Payment {
            $paymentDate = ! empty($data['payment_date'])
                ? Carbon::parse($data['payment_date'])->toDateString()
                : Carbon::now()->toDateString();

            $code = $this->codeGenerator->generate('PY', 'payments', 'code', Carbon::parse($paymentDate));

            $payment = $party->payments()->create([
                'code' => $code,
                'bilty_id' => null,
                'delivery_staff_id' => null,
                'received_by_user_id' => $userId,
                'amount' => $amount,
                'payment_date' => $paymentDate,
                'payment_method' => $data['payment_method'],
                'transaction_ref' => $data['transaction_ref'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $party->recalculateBalance();

            $this->accountingService->recordCustomerPayment($payment, $userId ?? (int) (Auth::id() ?? 1));

            return $payment;
        });
    }

    /**
     * Retrieve daily cashier collection summary metrics.
     *
     * @param  string|null  $date  Y-m-d format, defaults to today
     * @return array{
     *     total_collected: float,
     *     cash_total: float,
     *     bank_total: float,
     *     cheque_total: float,
     *     payment_count: int
     * }
     */
    public function getDailySummary(?string $date = null): array
    {
        $targetDate = $date ?? Carbon::now()->toDateString();

        $payments = Payment::whereDate('payment_date', $targetDate)->get();

        $totalCollected = (float) $payments->sum('amount');
        $cashTotal = (float) $payments->where('payment_method', 'cash')->sum('amount');
        $bankTotal = (float) $payments->where('payment_method', 'bank_transfer')->sum('amount');
        $chequeTotal = (float) $payments->where('payment_method', 'cheque')->sum('amount');

        return [
            'total_collected' => $totalCollected,
            'cash_total' => $cashTotal,
            'bank_total' => $bankTotal,
            'cheque_total' => $chequeTotal,
            'payment_count' => $payments->count(),
        ];
    }

    /**
     * Retrieve all historical installment payments for a bilty.
     *
     * @return Collection<int, Payment>
     */
    public function getPaymentHistory(Bilty $bilty): Collection
    {
        return $bilty->payments()
            ->with(['deliveryStaff', 'receivedByUser'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();
    }
}
