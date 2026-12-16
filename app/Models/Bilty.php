<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\AccountingService;
use App\Services\CodeGeneratorService;
use Database\Factories\BiltyFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Class Bilty
 *
 * @property int $id
 * @property string $code
 * @property int $truck_arrival_id
 * @property int|null $party_id
 * @property string $manual_bilty_no
 * @property string $receiver_name
 * @property string|null $receiver_phone
 * @property string|null $receiver_address
 * @property string|null $sender_name
 * @property string $item_name
 * @property string|null $weight
 * @property int $booked_packages
 * @property int $received_packages
 * @property int $shortage_packages
 * @property-read int $excess_packages
 * @property float $freight_amount
 * @property float $labour_amount
 * @property float $other_charges
 * @property float $net_amount
 * @property float $paid_amount
 * @property float $balance_amount
 * @property string $payment_type
 * @property string $delivery_status
 * @property string $payment_status
 * @property int $print_count
 * @property ?\Carbon\Carbon $printed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TruckArrival $truckArrival
 * @property-read Party|null $party
 * @property-read Collection<int, DeliveryAssignment> $deliveryAssignments
 * @property-read Collection<int, Payment> $payments
 */
class Bilty extends Model
{
    /** @use HasFactory<BiltyFactory> */
    use HasFactory;
    use SoftDeletes;

    public static function assertBillableIds(array $ids): void
    {
        $ids = array_unique($ids);
        if (!$ids || static::whereKey($ids)->count() !== count($ids)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'bilty_ids' => 'Select bilties from finalized vouchers only.',
            ]);
        }
    }

    public function scopeNonDraft(Builder $query): Builder
    {
        return $query->whereHas('truckArrival', fn (Builder $arrival) => $arrival->nonDraft());
    }

    /**
     * @var string
     */
    protected $table = 'bilties';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'truck_arrival_id',
        'party_id',
        'delivery_staff_id',
        'manual_bilty_no',
        'receiver_name',
        'receiver_phone',
        'receiver_address',
        'sender_name',
        'item_name',
        'weight',
        'booked_packages',
        'received_packages',
        'shortage_packages',
        'freight_amount',
        'labour_amount',
        'other_charges',
        'net_amount',
        'paid_amount',
        'balance_amount',
        'payment_type',
        'is_pp',
        'delivery_status',
        'payment_status',
        'print_count',
        'printed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'booked_packages' => 'integer',
            'received_packages' => 'integer',
            'shortage_packages' => 'integer',
            'freight_amount' => 'decimal:2',
            'labour_amount' => 'decimal:2',
            'other_charges' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance_amount' => 'decimal:2',
            'is_pp' => 'boolean',
            'print_count' => 'integer',
            'printed_at' => 'datetime',
        ];
    }

    /**
     * Use document code for route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /**
     * Auto-assign code and initialize calculations upon creation.
     */
    protected static function booted(): void
    {
        // Draft rows exist for autosave only. Apply this to relations, route binding,
        // totals, exports and bulk actions, including when viewing the trash.
        static::addGlobalScope('excludeDrafts', static function (Builder $query): void {
            $query->whereDoesntHave('truckArrival', static fn (Builder $arrival) =>
                $arrival->withTrashed()->where('status', 'draft')
            );
        });

        static::creating(function (Bilty $bilty): void {
            if (empty($bilty->code)) {
                $bilty->code = app(CodeGeneratorService::class)->generate('BL', 'bilties');
            }

            // Calculate shortage
            $bilty->shortage_packages = max(0, (int) $bilty->booked_packages - (int) $bilty->received_packages);

            // Calculate net amount if not explicitly provided
            if ((float) $bilty->net_amount <= 0) {
                $bilty->net_amount = (float) $bilty->freight_amount
                    + (float) $bilty->labour_amount
                    + (float) $bilty->other_charges;
            }

            // Initialize payment and balance
            if ($bilty->is_pp) {
                // Origin freight was paid at origin (Lahore).
                // Destination charges (Labour + Service) are payable by customer at Gujranwala counter.
                $localDue = (float) $bilty->labour_amount + (float) $bilty->other_charges;
                $bilty->net_amount = $localDue;
                $bilty->paid_amount = 0.0;
                $bilty->balance_amount = $localDue;
                $bilty->payment_status = ($localDue > 0) ? 'unpaid' : 'paid';
                if ($bilty->payment_type === 'paid') {
                    $bilty->payment_type = 'to_pay';
                }
            } elseif ($bilty->payment_type === 'paid') {
                $bilty->paid_amount = (float) $bilty->net_amount;
                $bilty->balance_amount = 0.0;
                $bilty->payment_status = 'paid';
            } else {
                if ((float) $bilty->paid_amount <= 0) {
                    $bilty->paid_amount = 0.0;
                    $bilty->balance_amount = (float) $bilty->net_amount;
                    $bilty->payment_status = 'unpaid';
                } else {
                    $bilty->balance_amount = max(0.0, (float) $bilty->net_amount - (float) $bilty->paid_amount);
                    $bilty->payment_status = $bilty->balance_amount <= 0 ? 'paid' : 'partial';
                }
            }
        });

        static::saved(function (Bilty $bilty): void {
            if ($bilty->party_id !== null && $bilty->truckArrival?->status !== 'draft') {
                $party = Party::find($bilty->party_id);
                $party?->recalculateBalance();
            }
        });

        static::deleted(function (Bilty $bilty): void {
            if ($bilty->party_id !== null && $bilty->truckArrival?->status !== 'draft') {
                $party = Party::find($bilty->party_id);
                $party?->recalculateBalance();
            }
        });
    }

    /**
     * Arrival manifest that brought this bilty.
     *
     * @return BelongsTo<TruckArrival, $this>
     */
    public function truckArrival(): BelongsTo
    {
        return $this->belongsTo(TruckArrival::class);
    }

    /**
     * Delivery boy assigned to this bilty directly from ledger.
     *
     * @return BelongsTo<DeliveryStaff, $this>
     */
    public function deliveryStaff(): BelongsTo
    {
        return $this->belongsTo(DeliveryStaff::class, 'delivery_staff_id');
    }

    /**
     * Sibling bilties sharing the exact same manual bilty number in other truck arrivals.
     *
     * @return HasMany<Bilty, $this>
     */
    public function siblingBilties(): HasMany
    {
        return $this->hasMany(self::class, 'manual_bilty_no', 'manual_bilty_no')
            ->where('id', '!=', $this->id ?? 0)
            ->where('truck_arrival_id', '!=', $this->truck_arrival_id ?? 0);
    }

    /**
     * Genuine sibling bilties sharing the exact same manual bilty number in OTHER truck arrivals.
     * Excludes this consignment and any consignment in the same truck arrival.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Bilty>
     */
    public function otherSiblings(): \Illuminate\Database\Eloquent\Collection
    {
        $relation = $this->relationLoaded('siblingBilties')
            ? $this->getRelationValue('siblingBilties')
            : $this->siblingBilties()->with('truckArrival.truck')->get();

        $thisArrivalId = (int) ($this->truck_arrival_id ?? 0);
        $thisChallan = (string) ($this->truckArrival?->challan_no ?? '');

        return $relation->filter(function (Bilty $s) use ($thisArrivalId, $thisChallan) {
            // Cannot be the bilty itself
            if ((int) $s->id === (int) $this->id) {
                return false;
            }

            $siblingArrivalId = (int) ($s->truck_arrival_id ?? 0);
            $siblingChallan = (string) ($s->truckArrival?->challan_no ?? '');

            // Sibling cannot belong to the same truck arrival
            if ($thisArrivalId > 0 && $siblingArrivalId === $thisArrivalId) {
                return false;
            }

            // Sibling cannot have the exact same challan number
            if ($thisChallan !== '' && $siblingChallan !== '' && strcasecmp($thisChallan, $siblingChallan) === 0) {
                return false;
            }

            return true;
        })->unique('truck_arrival_id')->values();
    }

    /**
     * Filtered sibling bilties excluding this consignment and any consignment in the same truck arrival.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Bilty>
     */
    public function getOtherSiblingsAttribute(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->otherSiblings();
    }

    /**
     * Corporate party receiving this consignment (if applicable).
     *
     * @return BelongsTo<Party, $this>
     */
    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    /**
     * Delivery assignments dispatching this bilty to staff.
     *
     * @return HasMany<DeliveryAssignment, $this>
     */
    public function deliveryAssignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class);
    }

    /**
     * Installment payments made against this bilty.
     *
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Collective / Bulk payments covering this bilty.
     *
     * @return BelongsToMany<Payment, $this>
     */
    public function collectivePayments(): BelongsToMany
    {
        return $this->belongsToMany(Payment::class, 'bilty_payment')
            ->withPivot('allocated_amount')
            ->withTimestamps();
    }

    /**
     * Record an installment payment against this bilty and update balance.
     */
    public function recordPayment(
        float $amount,
        string $method = 'cash',
        ?int $staffId = null,
        ?int $receivedByUserId = null,
        ?string $notes = null,
        ?string $transactionRef = null,
        ?string $paymentDate = null,
        float $discountAmount = 0.0
    ): Payment {
        if ($this->truckArrival?->status === 'draft') {
            throw new InvalidArgumentException('Finalize the voucher before receiving payment.');
        }
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }
        $discountAmount = max(0.0, $discountAmount);

        if (($amount + $discountAmount) > (float) $this->balance_amount) {
            throw new InvalidArgumentException(
                sprintf('Payment + Discount (Rs %0.2f) cannot exceed current balance (Rs %0.2f).', $amount + $discountAmount, (float) $this->balance_amount)
            );
        }

        $code = app(CodeGeneratorService::class)->generate('PY', 'payments');

        $payment = $this->payments()->create([
            'code' => $code,
            'party_id' => $this->party_id,
            'delivery_staff_id' => $staffId,
            'received_by_user_id' => $receivedByUserId,
            'amount' => $amount,
            'discount_amount' => $discountAmount,
            'payment_date' => $paymentDate ?? Carbon::now()->toDateString(),
            'payment_method' => $method,
            'transaction_ref' => $transactionRef,
            'notes' => $notes,
        ]);

        if (\Illuminate\Support\Facades\Schema::hasTable('bilty_payment')) {
            $payment->bilties()->syncWithoutDetaching([$this->id => ['allocated_amount' => $amount]]);
        }

        $this->recalculateFinancials();

        if ((float) $this->balance_amount <= 0.0 && $this->delivery_status !== 'delivered') {
            $this->delivery_status = 'delivered';
            $this->saveQuietly();
        }

        // If party is linked, recalculate party balance as well
        if ($this->party_id !== null && $this->party) {
            $this->party->recalculateBalance();
        }

        $userId = $receivedByUserId ?? \Illuminate\Support\Facades\Auth::id() ?? \App\Models\User::value('id');
        app(AccountingService::class)->recordCustomerPayment($payment, $userId ? (int) $userId : null);

        return $payment;
    }

    /**
     * Check if bilty has been fully paid.
     */
    public function isFullyPaid(): bool
    {
        return $this->payment_status === 'paid' || (float) $this->balance_amount <= 0.0;
    }

    /**
     * Check if bilty has received package shortage.
     */
    public function isShortage(): bool
    {
        return (int) $this->shortage_packages > 0;
    }

    /**
     * Recalculate paid amount, balance, and payment status from payments.
     */
    public function recalculateFinancials(): void
    {
        $directPaid = (float) $this->payments()->sum('amount');
        $directDiscount = (float) $this->payments()->sum('discount_amount');
        $directPaymentIds = $this->payments()->pluck('id')->all();
        $collectivePaid = \Illuminate\Support\Facades\Schema::hasTable('bilty_payment')
            ? (float) $this->collectivePayments()
                ->when(! empty($directPaymentIds), fn ($q) => $q->whereNotIn('payments.id', $directPaymentIds))
                ->sum('bilty_payment.allocated_amount')
            : 0.0;
        $totalPaid = $directPaid + $collectivePaid;
        $totalSettled = $totalPaid + $directDiscount;

        // If marked initially as paid at origin, preserve full payment
        if ($this->is_pp) {
            $this->paid_amount = $totalPaid;
            $this->balance_amount = max(0.0, (float) $this->net_amount - $totalSettled);
            if ($this->balance_amount <= 0.0) {
                $this->payment_status = 'paid';
            } elseif ($this->paid_amount > 0.0 || $directDiscount > 0.0) {
                $this->payment_status = 'partial';
            } else {
                $this->payment_status = 'unpaid';
            }
        } elseif ($this->payment_type === 'paid') {
            $this->paid_amount = (float) $this->net_amount;
            $this->balance_amount = 0.0;
            $this->payment_status = 'paid';
        } else {
            $this->paid_amount = $totalPaid;
            $this->balance_amount = max(0.0, (float) $this->net_amount - $totalSettled);

            if ($this->paid_amount <= 0.0 && $directDiscount <= 0.0) {
                $this->payment_status = 'unpaid';
            } elseif ($this->balance_amount <= 0.0) {
                $this->payment_status = 'paid';
            } else {
                $this->payment_status = 'partial';
            }
        }

        $this->save();
    }

    /**
     * Calculate excess packages when received count exceeds booked count.
     */
    public function getExcessPackagesAttribute(): int
    {
        return max(0, (int) $this->received_packages - (int) $this->booked_packages);
    }

    public function isPrinted(): bool
    {
        return (int) $this->print_count > 0;
    }

    public function recordPrint(): void
    {
        $this->increment('print_count');
        $this->updateQuietly(['printed_at' => now()]);
    }
}
