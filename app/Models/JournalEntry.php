<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\CodeGeneratorService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Class JournalEntry
 *
 * @property int $id
 * @property string $code
 * @property Carbon $entry_date
 * @property string|null $reference_type
 * @property int|null $reference_id
 * @property string|null $reference_code
 * @property string $description
 * @property int|null $created_by_user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, JournalEntryLine> $lines
 * @property-read User|null $creator
 */
class JournalEntry extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'journal_entries';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'entry_date',
        'reference_type',
        'reference_id',
        'reference_code',
        'description',
        'created_by_user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    protected static function booted(): void
    {
        static::creating(function (JournalEntry $entry): void {
            if (empty($entry->code)) {
                $entry->code = app(CodeGeneratorService::class)->generate(
                    'JE',
                    'journal_entries',
                    'code',
                    $entry->entry_date
                );
            }
        });
    }

    /**
     * @return HasMany<JournalEntryLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function getTotalDebitAttribute(): float
    {
        return (float) $this->lines->sum('debit');
    }

    public function getTotalCreditAttribute(): float
    {
        return (float) $this->lines->sum('credit');
    }

    public function isBalanced(): bool
    {
        return round($this->total_debit, 2) === round($this->total_credit, 2);
    }
}
