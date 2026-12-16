<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\CodeGeneratorService;
use Database\Factories\TruckFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class Truck
 *
 * @property int $id
 * @property string $code
 * @property string $truck_no
 * @property string|null $driver_name
 * @property string|null $driver_phone
 * @property string|null $transporter_name
 * @property string|null $notes
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, TruckArrival> $arrivals
 */
class Truck extends Model
{
    /** @use HasFactory<TruckFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'truck_no',
        'driver_name',
        'driver_phone',
        'transporter_name',
        'notes',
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
        static::creating(function (Truck $truck): void {
            if (empty($truck->code)) {
                $truck->code = app(CodeGeneratorService::class)->generate('TR', 'trucks');
            }
        });
    }

    /**
     * Arrivals associated with this truck.
     *
     * @return HasMany<TruckArrival, $this>
     */
    public function arrivals(): HasMany
    {
        return $this->hasMany(TruckArrival::class);
    }

    /**
     * Alias for arrivals.
     *
     * @return HasMany<TruckArrival, $this>
     */
    public function truckArrivals(): HasMany
    {
        return $this->arrivals();
    }
}
