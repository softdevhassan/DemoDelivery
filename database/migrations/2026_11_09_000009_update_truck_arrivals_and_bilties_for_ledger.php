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
            if (!Schema::hasColumn('truck_arrivals', 'goods_rent')) {
                $table->decimal('goods_rent', 12, 2)->default(0.00)->after('origin_total');
            }
            if (!Schema::hasColumn('truck_arrivals', 'paid_bilties_total')) {
                $table->decimal('paid_bilties_total', 12, 2)->default(0.00)->after('goods_rent');
            }
            if (!Schema::hasColumn('truck_arrivals', 'subtotal_balance')) {
                $table->decimal('subtotal_balance', 12, 2)->default(0.00)->after('paid_bilties_total');
            }
            if (!Schema::hasColumn('truck_arrivals', 'commission_type')) {
                $table->string('commission_type', 20)->default('deduct')->after('commission_amount');
            }
        });

        Schema::table('bilties', function (Blueprint $table): void {
            if (!Schema::hasColumn('bilties', 'is_pp')) {
                $table->boolean('is_pp')->default(false)->after('payment_type');
            }
            if (!Schema::hasColumn('bilties', 'delivery_staff_id')) {
                $table->foreignId('delivery_staff_id')->nullable()->after('party_id')->constrained('delivery_staff')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bilties', function (Blueprint $table): void {
            if (Schema::hasColumn('bilties', 'delivery_staff_id')) {
                $table->dropForeign(['delivery_staff_id']);
                $table->dropColumn('delivery_staff_id');
            }
            if (Schema::hasColumn('bilties', 'is_pp')) {
                $table->dropColumn('is_pp');
            }
        });

        Schema::table('truck_arrivals', function (Blueprint $table): void {
            $cols = ['goods_rent', 'paid_bilties_total', 'subtotal_balance', 'commission_type'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('truck_arrivals', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

