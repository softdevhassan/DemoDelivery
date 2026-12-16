<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $settings = [
            'brand_name' => 'Demo Delivery Logistics',
            'company_name' => 'Demo Delivery Logistics',
            'ceo_name' => 'Demo Administrator',
            'co_owner_name' => 'Demo Operations',
            'sender_city' => 'Lahore',
            'receiver_city' => 'Gujranwala',
            'city' => 'Gujranwala',
            'office_address' => 'Demo Logistics Hub, Main Commercial Road',
            'lahore_address' => 'Badami Bagh / Bund Road Cargo Hub, Lahore',
            'local_phone' => '0300-0000000, 0311-0000000, 0322-0000000',
            'phone' => '0300-0000000, 0311-0000000, 0322-0000000',
            'contact_numbers' => '03000000000, 03110000000, 03220000000',
            'phone_1' => '0300-0000000',
            'phone_2' => '0311-0000000',
            'phone_3' => '0322-0000000',
            'lahore_phone' => '0300-0000000, 0322-0000000',
        ];

        foreach ($settings as $key => $val) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $val, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        Cache::forget('app_settings');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No destructive rollback needed
    }
};

