<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\CodeGeneratorService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Class AccountTransfer
 *
 * @property int $id
 * @property string $code
 * @property Carbon $transfer_date
 * @property int $from_account_id
 * @property int $to_account_id
 * @property float $amount
 * @property string|null $reference_no
 * @property string|null $notes
 * @property int|null $journal_entry_id
 * @property int|null $created_by_user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Account $fromAccount
 * @property-read Account $toAccount
 * @property-read JournalEntry|null $journalEntry
 * @property-read User|null $creator
 */
class AccountTransfer extends Model
{
    use HasFactory;

    protected $table = 'account_transfers';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'transfer_date',
        'from_account_id',
        'to_account_id',
        'amount',
        'reference_no',
        'notes',
        'journal_entry_id',
        'created_by_user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transfer_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    protected static function booted(): void
    {
        static::creating(function (AccountTransfer $transfer): void {
            if (empty($transfer->code)) {
                $transfer->code = app(CodeGeneratorService::class)->generate(
                    'TR',
                    'account_transfers',
                    'code',
                    $transfer->transfer_date
                );
            }
        });
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'from_account_id');
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    /**
     * @return BelongsTo<JournalEntry, $this>
     */
    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}

