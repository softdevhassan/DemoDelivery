<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class EssentialDataSeeder extends Seeder
{
    /**
     * Seed essential foundational data: default system administrator & default settings.
     */
    public function run(): void
    {
        // 1. Default Administrator (Production-Ready)
        User::firstOrCreate(
            ['email' => 'admin@demodelivery.test'],
            [
                'name' => 'System Admin',
                'username' => 'admin',
                'phone' => '03000000000',
                'role' => 'Admin',
                'status' => 'Active',
                'password' => Hash::make('admin123'),
                'email_verified_at' => now(),
            ]
        );

        User::firstOrCreate(
            ['email' => 'demo.manager@demodelivery.test'],
            [
                'name' => 'System Admin',
                'username' => 'admin_legacy',
                'phone' => '03110000000',
                'role' => 'Admin',
                'status' => 'Active',
                'password' => Hash::make('admin123'),
                'email_verified_at' => now(),
            ]
        );

        // 2. Default Company & Operational Settings
        $this->call(SettingSeeder::class);

        // 3. Foundational Chart of Accounts & Payment Methods
        $this->call(ChartOfAccountsSeeder::class);
    }
}
