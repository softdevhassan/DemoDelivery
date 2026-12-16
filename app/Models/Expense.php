<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property int $account_id
 * @property int $payment_account_id
 * @property float $amount
 * @property Carbon $expense_date
 * @property string $category
 * @property string|null $paid_to
 * @property string|null $notes
 * @property string|null $receipt_path
 * @property int|null $journal_entry_id
 * @property int|null $created_by_user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Account $expenseAccount
 * @property-read Account $paymentAccount
 * @property-read JournalEntry|null $journalEntry
 * @property-read User|null $creator
 */
class Expense extends Model
{
    use HasFactory;

    protected $table = 'expenses';

    protected $fillable = [
        'code',
        'account_id',
        'payment_account_id',
        'amount',
        'expense_date',
        'category',
        'paid_to',
        'notes',
        'receipt_path',
        'journal_entry_id',
        'created_by_user_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
    ];

    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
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

