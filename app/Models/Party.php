<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\CodeGeneratorService;
use Database\Factories\PartyFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class Party
 *
 * @property int $id
 * @property int|null $account_id
 * @property string $code
 * @property string $name
 * @property string|null $phone
 * @property string|null $address
 * @property bool $is_monthly_credit
 * @property float|null $credit_limit
 * @property float $balance
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Account|null $account
 * @property-read Collection<int, Bilty> $bilties
 * @property-read Collection<int, Payment> $payments
 */
class Party extends Model
{
    /** @use HasFactory<PartyFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'account_id',
        'name',
        'ntn',
        'email',
        'phone',
        'address',
        'is_monthly_credit',
        'credit_limit',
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
            'is_monthly_credit' => 'boolean',
            'credit_limit' => 'decimal:2',
            'opening_balance' => 'decimal:2',
            'opening_date' => 'date',
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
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
        static::creating(function (Party $party): void {
            if (empty($party->code)) {
                $party->code = app(CodeGeneratorService::class)->generate('PR', 'parties');
            }
        });
    }

    /**
     * Associated customer receivable account in Chart of Accounts.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Account, $this>
     */
    public function account(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Bilties associated with this party.
     *
     * @return HasMany<Bilty, $this>
     */
    public function bilties(): HasMany
    {
        return $this->hasMany(Bilty::class);
    }

    /**
     * Payments recorded for this party.
     *
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Recalculate balance for this party based on ledger entries.
     */
    public function recalculateBalance(): float
    {
        // Credit bilties outstanding balance
        $biltyBalance = (float) $this->bilties()->nonDraft()
            ->where('payment_type', 'monthly_credit')
            ->sum('balance_amount');

        // Direct ledger bulk payments recorded directly against the party (without a bilty_id)
        $directPayments = (float) $this->payments()
            ->whereNull('bilty_id')
            ->sum('amount');

        $this->balance = max(0.0, $biltyBalance - $directPayments);
        $this->save();

        return (float) $this->balance;
    }
}
