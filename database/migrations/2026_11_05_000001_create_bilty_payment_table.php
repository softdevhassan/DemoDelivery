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
        if (! Schema::hasTable('bilty_payment')) {
            Schema::create('bilty_payment', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
                $table->foreignId('bilty_id')->constrained('bilties')->cascadeOnDelete();
                $table->decimal('allocated_amount', 12, 2)->default(0);
                $table->timestamps();

                $table->unique(['payment_id', 'bilty_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bilty_payment');
    }
};

