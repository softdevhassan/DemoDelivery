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
        // 1. Employees table for permanent company staff (Managers, Clerks, Social media, Accountants)
        if (!Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('name', 150);
                $table->string('designation', 100);
                $table->string('phone', 50)->nullable();
                $table->string('cnic', 30)->nullable();
                $table->date('joining_date')->nullable();
                $table->decimal('basic_salary', 12, 2)->default(0.00);
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['is_active', 'designation']);
            });
        }

        // 2. Salary Payments table
        if (!Schema::hasTable('salary_payments')) {
            Schema::create('salary_payments', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 30)->unique();
                $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
                $table->string('month_year', 7); // e.g. 2026-11
                $table->decimal('basic_salary', 12, 2);
                $table->decimal('allowances', 12, 2)->default(0.00);
                $table->decimal('deductions', 12, 2)->default(0.00);
                $table->decimal('net_salary', 12, 2);
                $table->date('payment_date');
                $table->foreignId('payment_account_id')->constrained('accounts')->restrictOnDelete(); // 1010 Cash or 1020 Bank
                $table->string('payment_method', 50)->default('Cash');
                $table->string('reference_no', 100)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['employee_id', 'month_year']);
                $table->index('payment_date');
            });
        }

        // 3. Ensure 5035 Permanent Staff Salaries Expense account exists
        $now = Carbon::now()->toDateString();
        DB::table('accounts')->updateOrInsert(
            ['code' => '5035'],
            [
                'name' => 'Permanent Staff Salaries Expense',
                'type' => 'expense',
                'sub_type' => 'operating_expense',
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => $now,
                'current_balance' => 0.00,
                'is_system' => true,
                'is_active' => true,
                'notes' => 'Monthly payroll and salaries for permanent company employees.',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('salary_payments');
        Schema::dropIfExists('employees');
    }
};

