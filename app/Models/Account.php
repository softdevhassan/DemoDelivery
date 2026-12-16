<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class Account
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $type (asset, liability, equity, revenue, expense)
 * @property string $sub_type (cash, bank, customer, vendor, staff, direct_cost, operating_expense, capital)
 * @property float $opening_balance
 * @property string $opening_balance_type (debit, credit)
 * @property Carbon|null $opening_date
 * @property float $current_balance
 * @property bool $is_system
 * @property bool $is_active
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, JournalEntryLine> $journalLines
 */
class Account extends Model
{
    use HasFactory;

    protected $table = 'accounts';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'ntn',
        'email',
        'phone',
        'address',
        'type',
        'sub_type',
        'opening_balance',
        'opening_balance_type',
        'opening_date',
        'current_balance',
        'is_system',
        'is_active',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'opening_date' => 'date',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Use code for route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /**
     * Lines in journal entries for this account.
     *
     * @return HasMany<JournalEntryLine, $this>
     */
    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    public function party(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Party::class);
    }

    public function vendor(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Vendor::class);
    }

    public function deliveryStaff(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(DeliveryStaff::class);
    }

    public function getNormalBalanceAttribute(): string
    {
        return $this->isDebitNormal() ? 'debit' : 'credit';
    }

    /**
     * Check if account is debit-normal (Assets, Expenses).
     */
    public function isDebitNormal(): bool
    {
        return in_array($this->type, ['asset', 'expense'], true);
    }

    /**
     * Check if account is credit-normal (Liabilities, Equity, Revenue).
     */
    public function isCreditNormal(): bool
    {
        return in_array($this->type, ['liability', 'equity', 'revenue'], true);
    }
}
