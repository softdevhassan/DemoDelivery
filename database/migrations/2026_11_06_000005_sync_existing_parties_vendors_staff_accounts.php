<?php

declare(strict_types=1);

use App\Models\DeliveryStaff;
use App\Models\Party;
use App\Models\Vendor;
use App\Services\AccountingService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $accounting = app(AccountingService::class);

        // Sync all existing parties
        foreach (Party::all() as $party) {
            $accounting->ensureAccountForParty($party);
        }

        // Sync all existing vendors
        foreach (Vendor::all() as $vendor) {
            $accounting->ensureAccountForVendor($vendor);
        }

        // Sync all existing delivery staff
        foreach (DeliveryStaff::all() as $staff) {
            $accounting->ensureAccountForStaff($staff);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op
    }
};

