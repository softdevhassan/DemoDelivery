<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property int $vendor_id
 * @property int|null $truck_arrival_id
 * @property int $payment_account_id
 * @property float $amount
 * @property Carbon $payment_date
 * @property string $payment_method
 * @property string|null $reference_no
 * @property string|null $notes
 * @property int|null $journal_entry_id
 * @property int|null $created_by_user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Vendor $vendor
 * @property-read TruckArrival|null $truckArrival
 * @property-read Account $paymentAccount
 * @property-read JournalEntry|null $journalEntry
 * @property-read User|null $creator
 */
class VendorPayment extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'vendor_payments';

    protected $fillable = [
        'code',
        'vendor_id',
        'truck_arrival_id',
        'payment_account_id',
        'amount',
        'payment_date',
        'payment_method',
        'reference_no',
        'notes',
        'journal_entry_id',
        'created_by_user_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function truckArrival(): BelongsTo
    {
        return $this->belongsTo(TruckArrival::class, 'truck_arrival_id');
    }

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'payment_account_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}

