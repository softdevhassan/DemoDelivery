<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\CodeGeneratorService;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Class Payment
 *
 * @property int $id
 * @property string $code
 * @property int|null $bilty_id
 * @property int|null $party_id
 * @property int|null $delivery_staff_id
 * @property int|null $received_by_user_id
 * @property float $amount
 * @property float $discount_amount
 * @property Carbon $payment_date
 * @property string $payment_method
 * @property string|null $transaction_ref
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Bilty|null $bilty
 * @property-read Party|null $party
 * @property-read DeliveryStaff|null $deliveryStaff
 * @property-read User|null $receivedByUser
 */
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'bilty_id',
        'party_id',
        'delivery_staff_id',
        'received_by_user_id',
        'amount',
        'discount_amount',
        'payment_date',
        'payment_method',
        'transaction_ref',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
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
        static::creating(function (Payment $payment): void {
            if (empty($payment->code)) {
                $payment->code = app(CodeGeneratorService::class)->generate(
                    'PY',
                    'payments',
                    'code',
                    $payment->payment_date
                );
            }
        });
    }

    /**
     * Bilty this payment is applied towards (if direct consignment payment).
     *
     * @return BelongsTo<Bilty, $this>
     */
    public function bilty(): BelongsTo
    {
        return $this->belongsTo(Bilty::class);
    }

    /**
     * Party this payment is credited to (for monthly accounts).
     *
     * @return BelongsTo<Party, $this>
     */
    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    /**
     * Delivery staff member who collected the cash.
     *
     * @return BelongsTo<DeliveryStaff, $this>
     */
    public function deliveryStaff(): BelongsTo
    {
        return $this->belongsTo(DeliveryStaff::class);
    }

    /**
     * User/cashier who accepted the payment into system.
     *
     * @return BelongsTo<User, $this>
     */
    public function receivedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }

    /**
     * Consignments / Bilties covered by this payment (for collective / bulk payments).
     *
     * @return BelongsToMany<Bilty, $this>
     */
    public function bilties(): BelongsToMany
    {
        return $this->belongsToMany(Bilty::class, 'bilty_payment')
            ->withPivot('allocated_amount')
            ->withTimestamps();
    }

    /**
     * Alias for receivedByUser.
     *
     * @return BelongsTo<User, $this>
     */
    public function receivedBy(): BelongsTo
    {
        return $this->receivedByUser();
    }
}
