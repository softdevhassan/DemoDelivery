<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\CodeGeneratorService;
use Database\Factories\DeliveryAssignmentFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Class DeliveryAssignment
 *
 * @property int $id
 * @property string $code
 * @property int $bilty_id
 * @property Carbon|null $dispatched_at
 * @property Carbon|null $completed_at
 * @property string $status
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Bilty $bilty
 * @property-read Collection<int, DeliveryStaff> $staff
 */
class DeliveryAssignment extends Model
{
    /** @use HasFactory<DeliveryAssignmentFactory> */
    use HasFactory;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'bilty_id',
        'dispatched_at',
        'completed_at',
        'status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dispatched_at' => 'datetime',
            'completed_at' => 'datetime',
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
        static::creating(function (DeliveryAssignment $assignment): void {
            if (empty($assignment->code)) {
                $assignment->code = app(CodeGeneratorService::class)->generate(
                    'DA',
                    'delivery_assignments'
                );
            }
        });
    }

    /**
     * Bilty being dispatched.
     *
     * @return BelongsTo<Bilty, $this>
     */
    public function bilty(): BelongsTo
    {
        return $this->belongsTo(Bilty::class);
    }

    /**
     * Delivery staff members assigned to this consignment.
     *
     * @return BelongsToMany<DeliveryStaff, $this>
     */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(
            DeliveryStaff::class,
            'delivery_assignment_staff',
            'delivery_assignment_id',
            'delivery_staff_id'
        )->withTimestamps();
    }
}
