<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetTransactionsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:reset-transactions {--force : Skip confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Wipe all vouchers, bilties, payments, ledger entries, expenses, salaries, and vendors while keeping parties, delivery boys, trucks, accounts, and settings.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('This will permanently wipe all transactions, vouchers, bilties, ledger entries, and vendors. Continue?')) {
            $this->warn('Operation cancelled.');

            return self::SUCCESS;
        }

        Schema::disableForeignKeyConstraints();

        try {
            $tablesToWipe = [
                'bilty_payment',
                'payments',
                'delivery_assignment_staff',
                'delivery_assignments',
                'bilties',
                'vendor_payments',
                'truck_arrivals',
                'journal_entry_lines',
                'journal_entries',
                'expenses',
                'salary_payments',
                'account_transfers',
                'vendors',
            ];

            foreach ($tablesToWipe as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->truncate();
                    $this->line("Cleared: {$table}");
                }
            }

            if (Schema::hasTable('accounts')) {
                DB::table('accounts')->where('code', 'like', '2010-%')->delete();
                DB::table('accounts')->update([
                    'current_balance' => DB::raw('COALESCE(opening_balance, 0)'),
                ]);
                $this->line('Reset account balances to opening_balance (removed 2010-* vendor accounts).');
            }

            if (Schema::hasTable('parties')) {
                DB::table('parties')->update(['balance' => 0]);
                $this->line('Reset party balances to 0.00 (parties preserved).');
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->info('All transactional data and vendors cleared. Parties, delivery boys, accounts, trucks, and settings preserved.');

        return self::SUCCESS;
    }
}
