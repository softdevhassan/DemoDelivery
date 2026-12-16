<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SmartAlert;
use App\Models\SmartAlertRule;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;

class SmartAlertService
{
    public static function syncFor(User $user): void
    {
        if (! $user->isAdmin()) {
            return;
        }

        $rule = SmartAlertRule::firstOrCreate(
            ['key' => 'vendor_credit_limit'],
            [
                'name' => 'Vendor Credit Limit',
                'description' => 'Alert when an active vendor reaches or exceeds the configured payable limit.',
                'is_enabled' => true,
                'threshold_amount' => 100000,
            ]
        );

        if (! $rule->is_enabled || $rule->threshold_amount === null) {
            return;
        }

        $limit = (float) $rule->threshold_amount;
        Vendor::query()->where('is_active', true)->get()->each(function (Vendor $vendor) use ($user, $rule, $limit): void {
            $balance = (float) $vendor->balance;
            if ($balance < $limit) {
                return;
            }

            $fingerprint = "vendor-credit-limit:{$vendor->id}:" . number_format($balance, 2, '.', '');
            SmartAlert::firstOrCreate(
                ['user_id' => $user->id, 'fingerprint' => $fingerprint],
                [
                    'smart_alert_rule_id' => $rule->id,
                    'title' => 'Vendor credit limit reached',
                    'message' => "{$vendor->name} has an outstanding balance of Rs. " . number_format($balance, 2) . '.',
                    'severity' => 'warning',
                    'action_url' => route('vendors.show', $vendor),
                ]
            );
        });
    }

    public static function unreadFor(User $user, int $limit = 8)
    {
        self::syncFor($user);

        return SmartAlert::where('user_id', $user->id)->whereNull('read_at')->latest()->limit($limit)->get();
    }
}
