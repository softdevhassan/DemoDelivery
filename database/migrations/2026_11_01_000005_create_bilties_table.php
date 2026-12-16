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
        Schema::create('bilties', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->foreignId('truck_arrival_id')->constrained('truck_arrivals')->cascadeOnDelete();
            $table->foreignId('party_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->string('manual_bilty_no', 50)->index();
            $table->string('receiver_name', 150)->index();
            $table->string('receiver_phone', 50)->nullable();
            $table->text('receiver_address')->nullable();
            $table->string('sender_name', 150)->nullable()->default('Lahore Hub');
            $table->string('item_name', 200);
            $table->string('weight', 50)->nullable();
            $table->integer('booked_packages')->default(0);
            $table->integer('received_packages')->default(0);
            $table->integer('shortage_packages')->default(0);
            $table->decimal('freight_amount', 12, 2)->default(0);
            $table->decimal('labour_amount', 12, 2)->default(0);
            $table->decimal('other_charges', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance_amount', 12, 2)->default(0);
            $table->string('payment_type', 30)->default('to_pay')->index(); // to_pay, paid, monthly_credit
            $table->string('delivery_status', 30)->default('in_warehouse')->index(); // in_warehouse, assigned, out_for_delivery, delivered, partial_delivered, returned
            $table->string('payment_status', 30)->default('unpaid')->index(); // unpaid, partial, paid
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bilties');
    }
};
