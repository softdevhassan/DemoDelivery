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
        // 1. Add extra contact & tax details to accounts table
        Schema::table('accounts', function (Blueprint $table): void {
            $table->string('ntn', 50)->nullable()->after('name');
            $table->string('email', 150)->nullable()->after('ntn');
            $table->string('phone', 50)->nullable()->after('email');
            $table->text('address')->nullable()->after('phone');
        });

        // 2. Add extra details to parties table
        Schema::table('parties', function (Blueprint $table): void {
            $table->string('ntn', 50)->nullable()->after('name');
            $table->string('email', 150)->nullable()->after('ntn');
            $table->decimal('opening_balance', 15, 2)->default(0.00)->after('balance');
            $table->enum('opening_balance_type', ['debit', 'credit'])->default('debit')->after('opening_balance');
            $table->date('opening_date')->nullable()->after('opening_balance_type');
        });

        // 3. Add extra details to vendors table
        Schema::table('vendors', function (Blueprint $table): void {
            $table->string('ntn', 50)->nullable()->after('name');
            $table->string('email', 150)->nullable()->after('ntn');
            $table->enum('opening_balance_type', ['debit', 'credit'])->default('credit')->after('opening_balance');
            $table->date('opening_date')->nullable()->after('opening_balance_type');
        });

        // 4. Add account_id and details to delivery_staff table
        Schema::table('delivery_staff', function (Blueprint $table): void {
            $table->foreignId('account_id')->nullable()->after('id')->constrained('accounts')->nullOnDelete();
            $table->string('ntn', 50)->nullable()->after('cnic');
            $table->string('email', 150)->nullable()->after('ntn');
            $table->text('address')->nullable()->after('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('delivery_staff', function (Blueprint $table): void {
            $table->dropForeign(['account_id']);
            $table->dropColumn(['account_id', 'ntn', 'email', 'address']);
        });

        Schema::table('vendors', function (Blueprint $table): void {
            $table->dropColumn(['ntn', 'email', 'opening_balance_type', 'opening_date']);
        });

        Schema::table('parties', function (Blueprint $table): void {
            $table->dropColumn(['ntn', 'email', 'opening_balance', 'opening_balance_type', 'opening_date']);
        });

        Schema::table('accounts', function (Blueprint $table): void {
            $table->dropColumn(['ntn', 'email', 'phone', 'address']);
        });
    }
};

