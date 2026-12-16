<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Additive fields on truck_arrivals
        Schema::table('truck_arrivals', function (Blueprint $table): void {
            if (!Schema::hasColumn('truck_arrivals', 'case_type')) {
                $table->string('case_type', 30)->default('vendor_truck')->after('vendor_id');
            }
            if (!Schema::hasColumn('truck_arrivals', 'commission_rate')) {
                $table->decimal('commission_rate', 5, 2)->default(6.00)->after('case_type');
            }
            if (!Schema::hasColumn('truck_arrivals', 'commission_amount')) {
                $table->decimal('commission_amount', 12, 2)->default(0.00)->after('commission_rate');
            }
            if (!Schema::hasColumn('truck_arrivals', 'origin_total')) {
                $table->decimal('origin_total', 12, 2)->default(0.00)->after('commission_amount');
            }
            if (!Schema::hasColumn('truck_arrivals', 'local_addition_total')) {
                $table->decimal('local_addition_total', 12, 2)->default(0.00)->after('origin_total');
            }
            if (!Schema::hasColumn('truck_arrivals', 'net_vendor_payable')) {
                $table->decimal('net_vendor_payable', 12, 2)->default(0.00)->after('local_addition_total');
            }
        });

        // 2. Make bilties receiver_name & item_name nullable for fast gate intake
        Schema::table('bilties', function (Blueprint $table): void {
            $table->string('receiver_name', 150)->nullable()->default('Walk-in Customer')->change();
            $table->string('item_name', 200)->nullable()->default('General Goods')->change();
            $table->integer('booked_packages')->default(1)->change();
            $table->integer('received_packages')->default(1)->change();
        });

        // 3. Create vendor_payments table
        if (!Schema::hasTable('vendor_payments')) {
            Schema::create('vendor_payments', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 30)->unique();
                $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
                $table->foreignId('truck_arrival_id')->nullable()->constrained('truck_arrivals')->nullOnDelete();
                $table->foreignId('payment_account_id')->constrained('accounts')->restrictOnDelete();
                $table->decimal('amount', 12, 2);
                $table->date('payment_date');
                $table->string('payment_method', 50)->default('Cash');
                $table->string('reference_no', 100)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['vendor_id', 'payment_date']);
            });
        }

        // 4. Create business expenses table
        if (!Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 30)->unique();
                $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
                $table->foreignId('payment_account_id')->constrained('accounts')->restrictOnDelete();
                $table->decimal('amount', 12, 2);
                $table->date('expense_date');
                $table->string('category', 100);
                $table->string('paid_to', 150)->nullable();
                $table->text('notes')->nullable();
                $table->string('receipt_path', 255)->nullable();
                $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['category', 'expense_date']);
                $table->index('account_id');
            });
        }

        // 5. Ensure System Account: 1100-WALKIN and specific expense accounts exist
        $now = Carbon::now()->toDateString();

        DB::table('accounts')->updateOrInsert(
            ['code' => '1100-WALKIN'],
            [
                'name' => 'Walk-in Cash Customers',
                'type' => 'asset',
                'sub_type' => 'customer',
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => $now,
                'current_balance' => 0.00,
                'is_system' => true,
                'is_active' => true,
                'notes' => 'Clearing and receivable account for walk-in cash customers without registered accounts.',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]
        );

        // Additional operating expense accounts if missing
        $expenseAccounts = [
            ['code' => '5060', 'name' => 'Tea & Refreshments Expense', 'sub_type' => 'operating_expense'],
            ['code' => '5070', 'name' => 'Generator Fuel & Oil Expense', 'sub_type' => 'operating_expense'],
            ['code' => '5080', 'name' => 'Vehicle Maintenance & Repairs', 'sub_type' => 'operating_expense'],
            ['code' => '5095', 'name' => 'Staff Daily Labour / Loader Expense', 'sub_type' => 'operating_expense'],
        ];

        foreach ($expenseAccounts as $acc) {
            DB::table('accounts')->updateOrInsert(
                ['code' => $acc['code']],
                [
                    'name' => $acc['name'],
                    'type' => 'expense',
                    'sub_type' => $acc['sub_type'],
                    'opening_balance' => 0.00,
                    'opening_balance_type' => 'debit',
                    'opening_date' => $now,
                    'current_balance' => 0.00,
                    'is_system' => true,
                    'is_active' => true,
                    'notes' => 'Operating business expense account.',
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('vendor_payments');

        Schema::table('truck_arrivals', function (Blueprint $table): void {
            $table->dropColumn([
                'case_type',
                'commission_rate',
                'commission_amount',
                'origin_total',
                'local_addition_total',
                'net_vendor_payable',
            ]);
        });
    }
};

