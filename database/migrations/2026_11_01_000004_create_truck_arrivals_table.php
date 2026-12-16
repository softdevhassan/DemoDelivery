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
        Schema::create('truck_arrivals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->foreignId('truck_id')->constrained('trucks')->cascadeOnDelete();
            $table->date('arrival_date')->index();
            $table->string('origin_station', 100)->default('Lahore');
            $table->string('driver_name', 100)->nullable();
            $table->string('driver_phone', 50)->nullable();
            $table->string('challan_no', 100)->nullable()->index();
            $table->integer('declared_bilty_count')->default(0);
            $table->integer('actual_bilty_count')->default(0);
            $table->decimal('declared_voucher_amount', 12, 2)->default(0);
            $table->decimal('total_freight_amount', 12, 2)->default(0);
            $table->string('status', 30)->default('draft')->index(); // draft, finalized, in_dispatch, completed
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('truck_arrivals');
    }
};
