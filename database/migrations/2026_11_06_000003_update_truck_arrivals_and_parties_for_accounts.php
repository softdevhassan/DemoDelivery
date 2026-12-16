<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('truck_arrivals', function (Blueprint $table): void {
            $table->foreignId('vendor_id')->nullable()->after('id')->constrained('vendors')->nullOnDelete();
            $table->string('truck_no', 50)->nullable()->after('vendor_id');
            $table->unsignedBigInteger('truck_id')->nullable()->change();
            $table->decimal('driver_paid_amount', 15, 2)->default(0.00)->after('total_freight_amount');
            $table->foreignId('payment_method_id')->nullable()->after('driver_paid_amount')->constrained('payment_methods')->nullOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->after('payment_method_id')->constrained('journal_entries')->nullOnDelete();
        });

        Schema::table('parties', function (Blueprint $table): void {
            $table->foreignId('account_id')->nullable()->after('id')->constrained('accounts')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('parties', function (Blueprint $table): void {
            $table->dropForeign(['account_id']);
            $table->dropColumn('account_id');
        });

        Schema::table('truck_arrivals', function (Blueprint $table): void {
            $table->dropForeign(['journal_entry_id']);
            $table->dropForeign(['payment_method_id']);
            $table->dropForeign(['vendor_id']);
            $table->dropColumn([
                'journal_entry_id',
                'payment_method_id',
                'driver_paid_amount',
                'truck_no',
                'vendor_id',
            ]);
        });
    }
};

