<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('data:reset-transactions {--force : Force operation without prompt}', function () {
    $this->warn('Wiping all transactions while preserving master records (Users, Vendors, Parties, Delivery Staff, Accounts)...');

    \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS = 0;');

    $tables = [
        'bilty_payment',
        'delivery_assignment_staff',
        'delivery_assignments',
        'payments',
        'vendor_payments',
        'expenses',
        'salary_payments',
        'account_transfers',
        'fund_transfers',
        'journal_entry_lines',
        'journal_entries',
        'bilties',
        'truck_arrivals',
    ];

    foreach ($tables as $table) {
        if (\Illuminate\Support\Facades\Schema::hasTable($table)) {
            \Illuminate\Support\Facades\DB::table($table)->truncate();
            $this->line("Truncated: {$table}");
        }
    }

    // Reset master entity balances
    \Illuminate\Support\Facades\DB::table('parties')->update(['balance' => 0.00]);
    \Illuminate\Support\Facades\DB::table('vendors')->update(['balance' => 0.00]);
    \Illuminate\Support\Facades\DB::statement("UPDATE accounts SET current_balance = COALESCE(opening_balance, 0.00);");

    \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS = 1;');

    \Illuminate\Support\Facades\Artisan::call('optimize:clear');

    $this->info('Successfully wiped all transactions! Master records, accounts and settings are preserved with 0.00 balances.');
})->purpose('Wipe vouchers, bilties, payments and transactions while preserving master accounts');

Artisan::command('cash:sync-ledger', function () {
    $this->info('Synchronizing Customer Payments to Cash Account 1010...');
    $cashAccount = \App\Models\Account::where('code', '1010')->first();
    if ($cashAccount) {
        $count = \App\Models\JournalEntryLine::where('debit', '>', 0)
            ->whereHas('journalEntry', fn($q) => $q->where('reference_type', 'Customer Payment'))
            ->where('account_id', '!=', $cashAccount->id)
            ->update(['account_id' => $cashAccount->id]);
        $this->info("Updated {$count} customer payment debit lines to Account 1010.");
    }
})->purpose('Route all cash customer payments into Cash Account 1010');

Artisan::command('vendor:sync-spot-payments', function () {
    $this->info('Synchronizing Spot Driver Payments to Vendor Payments...');
    $codeGenerator = app(\App\Services\CodeGeneratorService::class);
    $cashAccount = \App\Models\Account::where('code', '1010')->first();

    $arrivals = \App\Models\TruckArrival::whereNotNull('vendor_id')
        ->where('driver_paid_amount', '>', 0)
        ->with(['vendorPayments', 'vendor'])
        ->get();

    $synced = 0;
    foreach ($arrivals as $arrival) {
        $hasSpotPayment = $arrival->vendorPayments->contains(function ($vp) use ($arrival) {
            return $vp->reference_no === 'Spot Cash'
                || $vp->reference_no === 'Spot Cash @ Gate'
                || str_contains(strtolower($vp->notes ?? ''), 'spot cash')
                || str_contains(strtolower($vp->notes ?? ''), 'spot driver payment')
                || (float) $vp->amount === (float) $arrival->driver_paid_amount;
        });

        if (! $hasSpotPayment) {
            $paymentAccountId = $arrival->payment_method_id
                ? (\App\Models\PaymentMethod::find($arrival->payment_method_id)?->account_id ?? $cashAccount?->id)
                : $cashAccount?->id;

            $code = $codeGenerator->generate('VP', 'vendor_payments', 'code', $arrival->arrival_date);
            \App\Models\VendorPayment::create([
                'code' => $code,
                'vendor_id' => $arrival->vendor_id,
                'truck_arrival_id' => $arrival->id,
                'payment_account_id' => $paymentAccountId,
                'amount' => $arrival->driver_paid_amount,
                'payment_date' => $arrival->arrival_date,
                'payment_method' => 'Cash',
                'reference_no' => 'Spot Cash @ Gate',
                'notes' => "Spot driver payment disbursed at arrival gate for voucher #{$arrival->challan_no}",
                'journal_entry_id' => $arrival->journal_entry_id,
                'created_by_user_id' => 1,
            ]);

            $arrival->vendor?->recalculateBalance();
            $arrival->syncPaymentStatus();
            $synced++;
            $this->line("Created VendorPayment {$code} for Voucher #{$arrival->challan_no} (Rs. {$arrival->driver_paid_amount})");
        }
    }

    $this->info("Completed! Synced {$synced} spot cash payments into Vendor Payouts.");
})->purpose('Generate VendorPayment records for spot cash paid vouchers');

Schedule::command('app:automated-backup')->everyTenMinutes();

