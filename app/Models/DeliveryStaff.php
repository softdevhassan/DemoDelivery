<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\CodeGeneratorService;
use Database\Factories\DeliveryStaffFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class DeliveryStaff
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $phone
 * @property string|null $cnic
 * @property string|null $vehicle_type
 * @property string|null $vehicle_reg_no
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, DeliveryAssignment> $assignments
 * @property-read Collection<int, Payment> $payments
 */
class DeliveryStaff extends Model
{
    /** @use HasFactory<DeliveryStaffFactory> */
    use HasFactory;

    /**
     * @var string
     */
    protected $table = 'delivery_staff';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'account_id',
        'name',
        'phone',
        'cnic',
        'ntn',
        'email',
        'address',
        'vehicle_type',
        'vehicle_reg_no',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Associated Float/Advance Asset Account in Chart of Accounts.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Account, $this>
     */
    public function account(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Account::class);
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
        static::creating(function (DeliveryStaff $staff): void {
            if (empty($staff->code)) {
                $staff->code = app(CodeGeneratorService::class)->generate('DS', 'delivery_staff');
            }
        });
    }

    /**
     * Assignments that include this delivery staff.
     *
     * @return BelongsToMany<DeliveryAssignment, $this>
     */
    public function assignments(): BelongsToMany
    {
        return $this->belongsToMany(
            DeliveryAssignment::class,
            'delivery_assignment_staff',
            'delivery_staff_id',
            'delivery_assignment_id'
        )->withTimestamps();
    }

    /**
     * Cash/payments collected by this delivery staff.
     *
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
