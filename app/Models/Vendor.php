<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\CodeGeneratorService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class Vendor
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $city
 * @property string|null $phone
 * @property string|null $address
 * @property int|null $account_id
 * @property float $opening_balance
 * @property float $balance
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Account|null $account
 * @property-read Collection<int, TruckArrival> $truckArrivals
 */
class Vendor extends Model
{
    use HasFactory;

    protected $table = 'vendors';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'ntn',
        'email',
        'city',
        'phone',
        'address',
        'account_id',
        'opening_balance',
        'opening_balance_type',
        'opening_date',
        'balance',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'opening_date' => 'date',
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    protected static function booted(): void
    {
        static::creating(function (Vendor $vendor): void {
            if (empty($vendor->code)) {
                $vendor->code = app(CodeGeneratorService::class)->generate(
                    'VN',
                    'vendors',
                    'code'
                );
            }
            if ((float) ($vendor->opening_balance ?? 0) <= 0 && (float) ($vendor->balance ?? 0) > 0) {
                $vendor->opening_balance = (float) $vendor->balance;
                if (empty($vendor->opening_balance_type)) {
                    $vendor->opening_balance_type = 'credit';
                }
            }
        });
    }

    /**
     * Associated Payable account in Chart of Accounts.
     *
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Truck arrivals from this vendor / transporter.
     *
     * @return HasMany<TruckArrival, $this>
     */
    public function truckArrivals(): HasMany
    {
        return $this->hasMany(TruckArrival::class);
    }

    /**
     * Payout settlements made to this vendor.
     *
     * @return HasMany<VendorPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(VendorPayment::class);
    }

    /**
     * Recalculate and synchronize outstanding payable balance for this vendor.
     * Sums remaining unpaid balance of all vouchers (truck arrivals),
     * plus opening credit balance, minus any unallocated general payouts.
     */
    public function recalculateBalance(): float
    {
        $vouchersRemaining = (float) $this->truckArrivals()->nonDraft()
            ->get()
            ->sum(fn(TruckArrival $a) => (float) $a->remaining_balance);

        $openingPayable = (float) ($this->opening_balance > 0 ? $this->opening_balance : 0.00);
        if ($this->opening_balance_type === 'debit') {
            $openingPayable = -$openingPayable;
        }

        $directPayments = (float) $this->payments()
            ->whereNull('truck_arrival_id')
            ->sum('amount');

        $netPayable = max(0.00, round($openingPayable + $vouchersRemaining - $directPayments, 2));

        $this->balance = $netPayable;
        $this->saveQuietly();

        if ($this->account_id && $this->account) {
            $this->account->updateQuietly(['current_balance' => $netPayable]);
        }

        return $netPayable;
    }
}

