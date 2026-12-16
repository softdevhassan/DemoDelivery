<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SmartAlertRule extends Model
{
    protected $fillable = ['key', 'name', 'description', 'is_enabled', 'threshold_amount', 'settings'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'threshold_amount' => 'decimal:2', 'settings' => 'array'];
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(SmartAlert::class);
    }
}
