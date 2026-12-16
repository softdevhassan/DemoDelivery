<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\CodeGeneratorService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $designation
 * @property string|null $phone
 * @property string|null $cnic
 * @property Carbon|null $joining_date
 * @property float $basic_salary
 * @property bool $is_active
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, SalaryPayment> $salaryPayments
 */
class Employee extends Model
{
    use HasFactory;

    protected $table = 'employees';

    protected $fillable = [
        'code',
        'name',
        'designation',
        'phone',
        'cnic',
        'joining_date',
        'basic_salary',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'joining_date' => 'date',
        'basic_salary' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Employee $employee): void {
            if (empty($employee->code)) {
                $employee->code = app(CodeGeneratorService::class)->generate(
                    'EMP',
                    'employees',
                    'code'
                );
            }
        });
    }

    public function salaryPayments(): HasMany
    {
        return $this->hasMany(SalaryPayment::class, 'employee_id');
    }
}

