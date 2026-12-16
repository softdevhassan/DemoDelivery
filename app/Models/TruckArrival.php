<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\CodeGeneratorService;
use Database\Factories\TruckArrivalFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Class TruckArrival
 *
 * @property int $id
 * @property string $code
 * @property int|null $vendor_id
 * @property string|null $truck_no
 * @property int|null $truck_id
 * @property Carbon $arrival_date
 * @property string $origin_station
 * @property string|null $driver_name
 * @property string|null $driver_phone
 * @property string|null $challan_no
 * @property string|null $voucher_no
 * @property int $declared_bilty_count
 * @property int $actual_bilty_count
 * @property float $declared_voucher_amount
 * @property float $total_freight_amount
 * @property float $driver_paid_amount
 * @property int|null $payment_method_id
 * @property int|null $journal_entry_id
 * @property string $status
 * @property string $case_type
 * @property float $commission_rate
 * @property float $commission_amount
 * @property float $origin_total
 * @property float $local_addition_total
 * @property float $net_vendor_payable
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Vendor|null $vendor
 * @property-read Truck|null $truck
 * @property-read PaymentMethod|null $paymentMethod
 * @property-read JournalEntry|null $journalEntry
 * @property-read Collection<int, Bilty> $bilties
 * @property-read Collection<int, VendorPayment> $vendorPayments
 */
class TruckArrival extends Model
{
    /** @use HasFactory<TruckArrivalFactory> */
    use HasFactory;
    use SoftDeletes;

    public function scopeVoucherFilters(Builder $query, array $filters): Builder
    {
        if (filled($filters['search'] ?? null)) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('challan_no', 'like', "%{$search}%")
                    ->orWhere('driver_name', 'like', "%{$search}%")
                    ->orWhere('driver_phone', 'like', "%{$search}%")
                    ->orWhereHas('vendor', fn ($vendor) => $vendor->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('truck', function ($tq) use ($search): void {
                        $tq->where('truck_no', 'like', "%{$search}%");
                    })
                    ->orWhereHas('bilties', function ($bq) use ($search): void {
                        $bq->where('manual_bilty_no', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%")
                            ->orWhere('receiver_name', 'like', "%{$search}%");
                    });
            });
        }

        if (filled($filters['vendor_id'] ?? null)) {
            $query->where('vendor_id', $filters['vendor_id']);
        }

        $statusFilter = $filters['status'] ?? null;
        if ($statusFilter === 'finalized') {
            $query->nonDraft();
        } elseif (in_array($statusFilter, ['paid', 'partial', 'unpaid'], true)) {
            $query->nonDraft();
            $paidExpr = '(COALESCE(driver_paid_amount, 0) + COALESCE((SELECT SUM(vp.amount) FROM vendor_payments vp WHERE vp.truck_arrival_id = truck_arrivals.id AND vp.deleted_at IS NULL), 0))';
            $payableExpr = 'COALESCE(net_vendor_payable, total_freight_amount, 0)';

            if ($statusFilter === 'paid') {
                $query->where(function ($q) use ($paidExpr, $payableExpr): void {
                    $q->where('status', 'paid')
                        ->orWhereRaw("({$payableExpr} > 0 AND {$paidExpr} >= ({$payableExpr} - 0.01))");
                });
            } elseif ($statusFilter === 'partial') {
                $query->where('status', '!=', 'paid')
                    ->whereRaw("({$paidExpr} > 0.01 AND {$paidExpr} < ({$payableExpr} - 0.01))");
            } else {
                $query->where('status', '!=', 'paid')
                    ->whereRaw("{$paidExpr} <= 0.01");
            }
        } elseif (filled($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        $fromDate = $filters['from_date'] ?? $filters['date_from'] ?? null;
        if ($fromDate) {
            $query->whereDate('arrival_date', '>=', $fromDate);
        }

        $toDate = $filters['to_date'] ?? $filters['date_to'] ?? null;
        if ($toDate) {
            $query->whereDate('arrival_date', '<=', $toDate);
        }

        return $query;
    }

    public function scopeNonDraft(Builder $query): Builder
    {
        return $query->where('status', '!=', 'draft');
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'vendor_id',
        'truck_no',
        'truck_id',
        'arrival_date',
        'origin_station',
        'driver_name',
        'driver_phone',
        'challan_no',
        'voucher_no',
        'declared_bilty_count',
        'actual_bilty_count',
        'declared_voucher_amount',
        'total_freight_amount',
        'driver_paid_amount',
        'payment_method_id',
        'journal_entry_id',
        'status',
        'case_type',
        'commission_rate',
        'commission_amount',
        'commission_type',
        'origin_total',
        'goods_rent',
        'paid_bilties_total',
        'subtotal_balance',
        'local_addition_total',
        'net_vendor_payable',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'arrival_date' => 'date',
            'declared_bilty_count' => 'integer',
            'actual_bilty_count' => 'integer',
            'declared_voucher_amount' => 'decimal:2',
            'total_freight_amount' => 'decimal:2',
            'driver_paid_amount' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'origin_total' => 'decimal:2',
            'goods_rent' => 'decimal:2',
            'paid_bilties_total' => 'decimal:2',
            'subtotal_balance' => 'decimal:2',
            'local_addition_total' => 'decimal:2',
            'net_vendor_payable' => 'decimal:2',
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
     * Auto-assign code if not provided upon creation.
     */
    protected static function booted(): void
    {
        static::creating(function (TruckArrival $arrival): void {
            if (empty($arrival->code)) {
                $arrival->code = app(CodeGeneratorService::class)->generate(
                    'TA',
                    'truck_arrivals',
                    'code',
                    $arrival->arrival_date
                );
            }
        });
    }

    /**
     * Truck that made this arrival.
    /**
     * Associated Vendor / Transporter company.
     *
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * @return BelongsTo<Truck, $this>
     */
    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }

    /**
     * Payment method used for driver on-spot payment (if any).
     *
     * @return BelongsTo<PaymentMethod, $this>
     */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    /**
     * Double-entry journal entry for this arrival voucher.
     *
     * @return BelongsTo<JournalEntry, $this>
     */
    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    /**
     * Polymorphic / Reference Journal Entries for this voucher.
     *
     * @return HasMany<JournalEntry, $this>
     */
    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class, 'reference_id')
            ->where('reference_type', 'truck_arrival');
    }

    /**
     * Bilties contained in this inward manifest.
     *
     * @return HasMany<Bilty, $this>
     */
    public function bilties(): HasMany
    {
        // The voucher editor, autosave and trash must retain access to draft rows.
        return $this->hasMany(Bilty::class)->withoutGlobalScope('excludeDrafts');
    }

    /**
     * Vendor payments linked to this truck arrival.
     *
     * @return HasMany<VendorPayment, $this>
     */
    public function vendorPayments(): HasMany
    {
        return $this->hasMany(\App\Models\VendorPayment::class, 'truck_arrival_id');
    }

    /**
     * Total amount paid to vendor/driver (spot cash paid + subsequent vendor payouts).
     */
    public function getTotalPaidToVendorAttribute(): float
    {
        $driverPaid = (float) ($this->attributes['driver_paid_amount'] ?? 0);
        $payments = $this->relationLoaded('vendorPayments')
            ? $this->vendorPayments
            : $this->vendorPayments()->get();

        $spotPaymentsTotal = (float) $payments->filter(function ($p) {
            return $p->reference_no === 'Spot Cash'
                || $p->reference_no === 'Spot Cash @ Gate'
                || str_contains(strtolower($p->notes ?? ''), 'spot cash')
                || str_contains(strtolower($p->notes ?? ''), 'spot driver payment');
        })->sum('amount');

        $subsequentPaymentsTotal = (float) $payments->reject(function ($p) {
            return $p->reference_no === 'Spot Cash'
                || $p->reference_no === 'Spot Cash @ Gate'
                || str_contains(strtolower($p->notes ?? ''), 'spot cash')
                || str_contains(strtolower($p->notes ?? ''), 'spot driver payment');
        })->sum('amount');

        $effectiveSpotPaid = max($spotPaymentsTotal, $driverPaid);

        return round($effectiveSpotPaid + $subsequentPaymentsTotal, 2);
    }

    /**
     * Net payable amount to vendor.
     */
    public function getNetPayableAmountAttribute(): float
    {
        $net = (float) ($this->attributes['net_vendor_payable'] ?? 0);
        if ($net > 0) {
            return round($net, 2);
        }

        return round((float) ($this->attributes['total_freight_amount'] ?? $this->attributes['declared_voucher_amount'] ?? 0), 2);
    }

    /**
     * Gross payable amount for this voucher (handles both Case 1 Own Fleet and Case 2 Vendor Truck).
     */
    public function getGrossPayableAttribute(): float
    {
        $isCase1 = ($this->case_type === 'own_truck')
            || ((float) ($this->goods_rent ?? 0) > 0)
            || ((float) ($this->paid_bilties_total ?? 0) > 0);

        $voucherTotal = (float) ($this->attributes['origin_total'] ?? 0);
        if ($voucherTotal <= 0) {
            $voucherTotal = (float) ($this->attributes['declared_voucher_amount'] ?? 0);
        }
        if ($voucherTotal <= 0) {
            $voucherTotal = (float) ($this->attributes['total_freight_amount'] ?? 0);
        }

        $commission = (float) ($this->attributes['commission_amount'] ?? 0);

        if ($isCase1) {
            $goodsRent = (float) ($this->attributes['goods_rent'] ?? 0);
            $paidBilties = (float) ($this->attributes['paid_bilties_total'] ?? 0);
            $subtotal = round($voucherTotal - $goodsRent - $paidBilties, 2);
            return max(0.00, round($subtotal + $commission, 2));
        }

        return max(0.00, round($voucherTotal - $commission, 2));
    }

    /**
     * Remaining unpaid balance for this voucher.
     */
    public function getRemainingBalanceAttribute(): float
    {
        $driverPaid = (float) ($this->attributes['driver_paid_amount'] ?? 0);
        $grossPayable = $this->gross_payable;

        // Get all vendor payments linked to this voucher
        $payments = $this->relationLoaded('vendorPayments')
            ? $this->vendorPayments
            : $this->vendorPayments()->get();

        $spotPaymentsTotal = (float) $payments->filter(function ($p) {
            return $p->reference_no === 'Spot Cash'
                || $p->reference_no === 'Spot Cash @ Gate'
                || str_contains(strtolower($p->notes ?? ''), 'spot cash')
                || str_contains(strtolower($p->notes ?? ''), 'spot driver payment');
        })->sum('amount');

        $subsequentPaymentsTotal = (float) $payments->reject(function ($p) {
            return $p->reference_no === 'Spot Cash'
                || $p->reference_no === 'Spot Cash @ Gate'
                || str_contains(strtolower($p->notes ?? ''), 'spot cash')
                || str_contains(strtolower($p->notes ?? ''), 'spot driver payment');
        })->sum('amount');

        $effectiveSpotPaid = max($spotPaymentsTotal, $driverPaid);

        if (array_key_exists('net_vendor_payable', $this->attributes) && $this->attributes['net_vendor_payable'] !== null) {
            $baselinePayable = (float) $this->attributes['net_vendor_payable'];
        } else {
            $baselinePayable = max(0.00, round($grossPayable - $effectiveSpotPaid, 2));
        }

        return max(0.00, round($baselinePayable - $subsequentPaymentsTotal, 2));
    }

    /**
     * Payment status accessor: paid, partial, or unpaid.
     */
    public function getPaymentStatusAttribute(): string
    {
        $rem = $this->remaining_balance;
        $totalPaid = $this->total_paid_to_vendor;
        $grossPayable = $this->gross_payable;

        if ($grossPayable <= 0.00 || $rem <= 0.00) {
            return 'paid';
        }

        if ($totalPaid <= 0.00) {
            return 'unpaid';
        }

        return 'partial';
    }

    /**
     * Synchronize the database status column with the payment status.
     */
    public function syncPaymentStatus(bool $save = true): string
    {
        $status = $this->payment_status;
        $this->status = $status;
        if ($save && $this->exists) {
            $this->saveQuietly();
        }

        return $status;
    }

    /**
     * Recalculate manifest totals from child bilties.
     */
    public function recalculateSummary(): void
    {
        $this->actual_bilty_count = $this->bilties()->count();
        $this->total_freight_amount = (float) $this->bilties()->sum('freight_amount');
        $this->save();
    }

    /**
     * Accessor for voucher_no alias.
     */
    public function getVoucherNoAttribute(): ?string
    {
        return $this->challan_no;
    }

    /**
     * Mutator for voucher_no alias.
     */
    public function setVoucherNoAttribute(?string $value): void
    {
        $this->attributes['challan_no'] = $value;
    }

    /**
     * Accessor for total_freight alias.
     */
    public function getTotalFreightAttribute(): float
    {
        return (float) ($this->attributes['declared_voucher_amount'] ?? $this->attributes['origin_total'] ?? $this->attributes['total_freight_amount'] ?? 0);
    }

    /**
     * Mutator for total_freight alias.
     */
    public function setTotalFreightAttribute($value): void
    {
        $this->attributes['declared_voucher_amount'] = (float) $value;
        $this->attributes['origin_total'] = (float) $value;
    }

    /**
     * Accessor for vendor_freight alias.
     */
    public function getVendorFreightAttribute(): float
    {
        return (float) ($this->attributes['net_vendor_payable'] ?? 0);
    }

    /**
     * Mutator for vendor_freight alias.
     */
    public function setVendorFreightAttribute($value): void
    {
        $this->attributes['net_vendor_payable'] = (float) $value;
    }
}
