<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmartAlert extends Model
{
    protected $fillable = ['user_id', 'smart_alert_rule_id', 'fingerprint', 'title', 'message', 'severity', 'action_url', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(SmartAlertRule::class, 'smart_alert_rule_id');
    }
}
