<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Account;
use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ChartOfAccountsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultAccounts = [
            // 1. Assets
            [
                'code' => '1010',
                'name' => 'Cash Counter / Cash in Hand',
                'type' => 'asset',
                'sub_type' => 'cash',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '1020',
                'name' => 'Meezan Bank - Main Account',
                'type' => 'asset',
                'sub_type' => 'bank',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '1030',
                'name' => 'EasyPaisa / Mobile Wallet',
                'type' => 'asset',
                'sub_type' => 'bank',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '1100',
                'name' => 'Accounts Receivable (Trade Debtors)',
                'type' => 'asset',
                'sub_type' => 'customer',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '1200',
                'name' => 'Delivery Staff Floats & Advances',
                'type' => 'asset',
                'sub_type' => 'staff',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],

            // 2. Liabilities
            [
                'code' => '2010',
                'name' => 'Accounts Payable - Vendors / Transporters',
                'type' => 'liability',
                'sub_type' => 'vendor',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'credit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '2020',
                'name' => 'Accrued Driver Liabilities',
                'type' => 'liability',
                'sub_type' => 'vendor',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'credit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '2030',
                'name' => 'Accrued Labour Charges Payable',
                'type' => 'liability',
                'sub_type' => 'vendor',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'credit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],

            // 3. Equity
            [
                'code' => '3010',
                'name' => "Owner's Capital",
                'type' => 'equity',
                'sub_type' => 'capital',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'credit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '3020',
                'name' => 'Retained Earnings',
                'type' => 'equity',
                'sub_type' => 'capital',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'credit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],

            // 4. Revenue
            [
                'code' => '4010',
                'name' => 'Bilty Freight Revenue',
                'type' => 'revenue',
                'sub_type' => 'direct_income',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'credit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '4020',
                'name' => 'Local Delivery Charges Income',
                'type' => 'revenue',
                'sub_type' => 'direct_income',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'credit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '4030',
                'name' => 'Labor & Handling Income',
                'type' => 'revenue',
                'sub_type' => 'direct_income',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'credit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '4040',
                'name' => 'Transporter Commission Income',
                'type' => 'revenue',
                'sub_type' => 'direct_income',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'credit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],

            // 5. Expenses
            [
                'code' => '5010',
                'name' => 'Transporter / Truck Freight Expense',
                'type' => 'expense',
                'sub_type' => 'direct_cost',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '5020',
                'name' => 'Driver En-Route Expenses',
                'type' => 'expense',
                'sub_type' => 'direct_cost',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '5030',
                'name' => 'Delivery Staff Wages & Commissions',
                'type' => 'expense',
                'sub_type' => 'operating_expense',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '5040',
                'name' => 'Warehouse Labor & Unloading Expenses',
                'type' => 'expense',
                'sub_type' => 'operating_expense',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '5050',
                'name' => 'Office Rent & Utilities',
                'type' => 'expense',
                'sub_type' => 'operating_expense',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '5055',
                'name' => 'Discount Allowed',
                'type' => 'expense',
                'sub_type' => 'operating_expense',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
            [
                'code' => '5090',
                'name' => 'General & Miscellaneous Expenses',
                'type' => 'expense',
                'sub_type' => 'operating_expense',
                'is_system' => true,
                'opening_balance' => 0.00,
                'opening_balance_type' => 'debit',
                'opening_date' => Carbon::now()->startOfYear()->toDateString(),
            ],
        ];

        foreach ($defaultAccounts as $data) {
            Account::firstOrCreate(
                ['code' => $data['code']],
                $data
            );
        }

        // Default Payment Methods
        $cashAcc = Account::where('code', '1010')->first();
        $bankAcc = Account::where('code', '1020')->first();
        $easyAcc = Account::where('code', '1030')->first();

        if ($cashAcc) {
            PaymentMethod::firstOrCreate(
                ['code' => 'PM-CASH'],
                [
                    'name' => 'Cash Counter',
                    'account_id' => $cashAcc->id,
                    'is_active' => true,
                ]
            );
        }

        if ($bankAcc) {
            PaymentMethod::firstOrCreate(
                ['code' => 'PM-BANK'],
                [
                    'name' => 'Meezan Bank',
                    'account_id' => $bankAcc->id,
                    'is_active' => true,
                ]
            );
        }

        if ($easyAcc) {
            PaymentMethod::firstOrCreate(
                ['code' => 'PM-EASYPAISA'],
                [
                    'name' => 'EasyPaisa / Wallet',
                    'account_id' => $easyAcc->id,
                    'is_active' => true,
                ]
            );
        }
    }
}

