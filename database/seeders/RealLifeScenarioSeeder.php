<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Bilty;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryStaff;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Party;
use App\Models\Payment;
use App\Models\SalaryPayment;
use App\Services\SettingService;
use App\Models\TruckArrival;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPayment;
use App\Services\AccountingService;
use App\Services\CodeGeneratorService;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RealLifeScenarioSeeder extends Seeder
{
    /**
     * Seed comprehensive, realistic human scenario data for Demo Delivery Logistics Company Demo Logistics.
     */
    public function run(): void
    {
        $accountingService = app(AccountingService::class);
        $paymentService = app(PaymentService::class);

        // 1. Ensure Company Settings
        SettingService::set('company_name', 'Demo Delivery Logistics');
        SettingService::set('company_address', 'Demo Logistics Hub, Main Commercial Road');
        SettingService::set('company_phone', '03000000000, 03110000000, 03220000000');
        SettingService::set('company_city', 'Gujranwala');
        SettingService::set('ceo_name', 'Demo Administrator');
        SettingService::set('co_owner_name', 'Demo Operations');

        // 2. Ensure Admin User
        $admin = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'System Admin',
                'role' => 'Admin',
                'status' => 'Active',
                'phone' => '03206403229',
                'permissions' => array_keys(User::PERMISSION_MODULES),
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );

        // Ensure Chart of Accounts standard accounts
        $this->call(ChartOfAccountsSeeder::class);

        $cashAccount = Account::where('code', '1010')->first();
        $bankAccount = Account::where('code', '1020')->first();
        $walkinAccount = $accountingService->getWalkinAccount();
        $payableAccount = Account::where('code', '2010')->first();

        // 3. Realistic Transporter Vendors (Lahore origin partners)
        $vendor1 = Vendor::firstOrCreate(
            ['name' => 'Al-Madina Cargo Lahore'],
            [
                'code' => 'VN261101001',
                'city' => 'Lahore',
                'phone' => '03009876543',
                'ntn' => '4128930-1',
                'address' => 'Badami Bagh Goods Transport Market, Lahore',
                'balance' => 0,
                'is_active' => true,
            ]
        );
        $accountingService->ensureAccountForVendor($vendor1);

        $vendor2 = Vendor::firstOrCreate(
            ['name' => 'Shahbaz Goods Forwarding Lahore'],
            [
                'code' => 'VN261101002',
                'city' => 'Lahore',
                'phone' => '03217654321',
                'ntn' => '5291844-3',
                'address' => 'Band Road Cargo Terminal, Lahore',
                'balance' => 0,
                'is_active' => true,
            ]
        );
        $accountingService->ensureAccountForVendor($vendor2);

        // 4. Delivery Boys (Local loaders in Gujranwala)
        $staff1 = DeliveryStaff::firstOrCreate(
            ['phone' => '03021122334'],
            [
                'code' => 'DS261101001',
                'name' => 'Rashid Minhas',
                'cnic' => '34502-1234567-1',
                'vehicle_reg_no' => 'RIS-4421',
                'vehicle_type' => 'Rickshaw Loader',
                'is_active' => true,
            ]
        );
        $accountingService->ensureAccountForStaff($staff1);

        $staff2 = DeliveryStaff::firstOrCreate(
            ['phone' => '03335566778'],
            [
                'code' => 'DS261101002',
                'name' => 'Muhammad Akram',
                'cnic' => '34502-7654321-3',
                'vehicle_reg_no' => 'SKT-8902',
                'vehicle_type' => 'Qingqi Loader',
                'is_active' => true,
            ]
        );
        $accountingService->ensureAccountForStaff($staff2);

        $staff3 = DeliveryStaff::firstOrCreate(
            ['phone' => '03089988776'],
            [
                'code' => 'DS261101003',
                'name' => 'Imran Ali',
                'cnic' => '34502-9988776-5',
                'vehicle_reg_no' => 'SKT-1144',
                'vehicle_type' => 'Motorcycle Loader',
                'is_active' => true,
            ]
        );
        $accountingService->ensureAccountForStaff($staff3);

        // 5. Registered Parties (Local Trade Accounts in Gujranwala)
        $party1 = Party::firstOrCreate(
            ['name' => 'Al-Rehman Sanitary Store'],
            [
                'code' => 'PT261101001',
                'phone' => '03000000000',
                'ntn' => '3829101-2',
                'address' => 'Stadium Road near Civil Hospital, Gujranwala',
                'balance' => 0,
                'is_active' => true,
            ]
        );
        $accountingService->ensureAccountForParty($party1);

        $party2 = Party::firstOrCreate(
            ['name' => 'Bismillah Auto Parts'],
            [
                'code' => 'PT261101002',
                'phone' => '03219876543',
                'address' => 'Nishtar Road, Auto Market, Gujranwala',
                'balance' => 0,
                'is_active' => true,
            ]
        );
        $accountingService->ensureAccountForParty($party2);

        $party3 = Party::firstOrCreate(
            ['name' => 'Gujranwala Electronics Gujranwala'],
            [
                'code' => 'PT261101003',
                'phone' => '03344556677',
                'address' => 'College Road, Main Bazaar, Gujranwala',
                'balance' => 0,
                'is_active' => true,
            ]
        );
        $accountingService->ensureAccountForParty($party3);

        $party4 = Party::firstOrCreate(
            ['name' => 'Haji Sons Hardware & Paints'],
            [
                'code' => 'PT261101004',
                'phone' => '03056789012',
                'address' => 'Sambrial Road, Gujranwala',
                'balance' => 0,
                'is_active' => true,
            ]
        );
        $accountingService->ensureAccountForParty($party4);

        // 6. Permanent Staff (Office & Operations Employees)
        $emp1 = Employee::firstOrCreate(
            ['code' => 'EMP2611001'],
            [
                'name' => 'Demo Operations',
                'designation' => 'Co-Owner & General Manager',
                'phone' => '03396403229',
                'cnic' => '34502-1111111-1',
                'basic_salary' => 65000.00,
                'joining_date' => Carbon::now()->subMonths(12)->toDateString(),
                'is_active' => true,
            ]
        );

        $emp2 = Employee::firstOrCreate(
            ['code' => 'EMP2611002'],
            [
                'name' => 'Muhammad Bilal',
                'designation' => 'Senior Accountant',
                'phone' => '03004455661',
                'cnic' => '34502-2222222-2',
                'basic_salary' => 45000.00,
                'joining_date' => Carbon::now()->subMonths(6)->toDateString(),
                'is_active' => true,
            ]
        );

        $emp3 = Employee::firstOrCreate(
            ['code' => 'EMP2611003'],
            [
                'name' => 'Usman Tariq',
                'designation' => 'Gate & Manifest Clerk',
                'phone' => '03215566772',
                'cnic' => '34502-3333333-3',
                'basic_salary' => 32000.00,
                'joining_date' => Carbon::now()->subMonths(4)->toDateString(),
                'is_active' => true,
            ]
        );

        // 7. Operations: Truck Arrival Voucher 1 (Finalized with 4 Bilties)
        if (!TruckArrival::where('challan_no', 'LHR-8901')->exists()) {
            $voucher1 = TruckArrival::create([
                'code' => 'TA261105001',
                'challan_no' => 'LHR-8901',
                'case_type' => 'vendor_truck',
                'vendor_id' => $vendor1->id,
                'truck_no' => 'LES-8420',
                'driver_name' => 'Muhammad Aslam',
                'driver_phone' => '03014455667',
                'origin_station' => 'Badami Bagh, Lahore',
                'arrival_date' => Carbon::now()->subDay()->toDateString(),
                'total_freight_amount' => 45000.00,
                'commission_rate' => 6.00,
                'driver_paid_amount' => 20000.00,
                'declared_bilty_count' => 4,
                'actual_bilty_count' => 4,
                'status' => 'finalized',
            ]);

            // Voucher 1 Bilties
            $b1 = Bilty::create([
                'code' => 'BL261105001',
                'truck_arrival_id' => $voucher1->id,
                'party_id' => $party1->id,
                'manual_bilty_no' => '1001',
                'sender_name' => 'Master Sanitary Works, Badami Bagh Lahore',
                'receiver_name' => 'Al-Rehman Sanitary Store',
                'receiver_phone' => '03000000000',
                'item_name' => '15 Cartons Sanitary Ware (Taps & Fittings)',
                'weight' => '350 kg',
                'booked_packages' => 15,
                'received_packages' => 15,
                'freight_amount' => 4500.00,
                'labour_amount' => 200.00,
                'other_charges' => 300.00,
                'net_amount' => 5000.00,
                'paid_amount' => 0.00,
                'balance_amount' => 5000.00,
                'payment_type' => 'to_pay',
                'payment_status' => 'unpaid',
                'delivery_status' => 'in_warehouse',
            ]);

            $b2 = Bilty::create([
                'code' => 'BL261105002',
                'truck_arrival_id' => $voucher1->id,
                'party_id' => null, // Walk-in Customer
                'manual_bilty_no' => '1002',
                'sender_name' => 'Popular Pipes, Misri Shah Lahore',
                'receiver_name' => 'Tariq Mehmood Electrician',
                'receiver_phone' => '03029988771',
                'item_name' => '2 Bundles PVC Conduit Pipes',
                'weight' => '60 kg',
                'booked_packages' => 2,
                'received_packages' => 2,
                'freight_amount' => 1200.00,
                'labour_amount' => 50.00,
                'other_charges' => 0.00,
                'net_amount' => 1250.00,
                'paid_amount' => 0.00,
                'balance_amount' => 1250.00,
                'payment_type' => 'to_pay',
                'payment_status' => 'unpaid',
                'delivery_status' => 'delivered',
            ]);

            $b3 = Bilty::create([
                'code' => 'BL261105003',
                'truck_arrival_id' => $voucher1->id,
                'party_id' => $party2->id,
                'manual_bilty_no' => '1003',
                'sender_name' => 'Nadeem Autos, Badami Bagh Lahore',
                'receiver_name' => 'Bismillah Auto Parts',
                'receiver_phone' => '03219876543',
                'item_name' => '8 Cartons Motor Spare Parts & Bearings',
                'weight' => '240 kg',
                'booked_packages' => 8,
                'received_packages' => 8,
                'freight_amount' => 6800.00,
                'labour_amount' => 300.00,
                'other_charges' => 400.00,
                'net_amount' => 7500.00,
                'paid_amount' => 0.00,
                'balance_amount' => 7500.00,
                'payment_type' => 'to_pay',
                'payment_status' => 'unpaid',
                'delivery_status' => 'out_for_delivery',
            ]);

            $b4 = Bilty::create([
                'code' => 'BL261105004',
                'truck_arrival_id' => $voucher1->id,
                'party_id' => null, // Walk-in Customer
                'manual_bilty_no' => '1004',
                'sender_name' => 'Pak Agro Industry, Lahore',
                'receiver_name' => 'Chaudhry Akram Farmer',
                'receiver_phone' => '03451122334',
                'item_name' => '4 Bags Water Pump Castings',
                'weight' => '120 kg',
                'booked_packages' => 4,
                'received_packages' => 4,
                'freight_amount' => 2000.00,
                'labour_amount' => 100.00,
                'other_charges' => 0.00,
                'net_amount' => 2100.00,
                'paid_amount' => 0.00,
                'balance_amount' => 2100.00,
                'payment_type' => 'to_pay',
                'payment_status' => 'unpaid',
                'delivery_status' => 'in_warehouse',
            ]);

            // Assign B3 to Delivery Boy Rashid Minhas
            $da1 = DeliveryAssignment::create([
                'bilty_id' => $b3->id,
                'dispatched_at' => Carbon::now()->subHours(4),
                'status' => 'dispatched',
            ]);
            $da1->staff()->attach($staff1->id);

            // Post double-entry journal for Voucher 1
            $commissionAmount = round(45000.00 * (6.00 / 100), 2); // 2700
            $netPayable = 45000.00 - $commissionAmount - 20000.00; // 22300

            $entry = $accountingService->recordEntry(
                $voucher1->arrival_date->toDateString(),
                "Inward Voucher LHR-8901 from {$vendor1->name} (Truck: LES-8420)",
                [
                    ['account_id' => Account::where('code', '5010')->first()->id, 'debit' => 45000.00, 'credit' => 0.00, 'description' => 'Freight Expense (Origin LHR)'],
                    ['account_id' => $cashAccount->id, 'debit' => 0.00, 'credit' => 20000.00, 'description' => 'Advance Paid to Driver (Lahore)'],
                    ['account_id' => Account::where('code', '4020')->first()?->id ?? Account::where('code', '4010')->first()->id, 'debit' => 0.00, 'credit' => $commissionAmount, 'description' => 'Voucher Inward Commission (6%)'],
                    ['account_id' => $vendor1->account_id, 'debit' => 0.00, 'credit' => $netPayable, 'description' => 'Net Vendor Payable Balance'],
                ],
                'truck_arrival',
                $voucher1->id,
                $voucher1->code,
                $admin->id
            );
            $voucher1->journal_entry_id = $entry->id;
            $voucher1->save();
            $vendor1->increment('balance', $netPayable);

            // Instant Payment for Walk-in Bilty #1002 on counter
            $paymentService->recordBiltyPayment($b2, [
                'amount' => 1250.00,
                'payment_method' => 'cash',
                'payment_date' => Carbon::now()->subDay()->toDateString(),
                'notes' => 'Counter Cash collection for Walk-in consignment #1002',
            ], $admin->id);

            // Party Settlement Payment from Al-Rehman Sanitary Store for Bilty #1001
            $paymentService->recordBiltyPayment($b1, [
                'amount' => 5000.00,
                'payment_method' => 'cash',
                'payment_date' => Carbon::now()->subHours(2)->toDateString(),
                'notes' => 'Full payment received at counter against Bilty #1001',
            ], $admin->id);
        }

        // 8. Operations: Truck Arrival Voucher 2 (Finalized Today from Shahbaz Goods)
        if (!TruckArrival::where('challan_no', 'LHR-8942')->exists()) {
            $voucher2 = TruckArrival::create([
                'code' => 'TA261106001',
                'challan_no' => 'LHR-8942',
                'case_type' => 'vendor_truck',
                'vendor_id' => $vendor2->id,
                'truck_no' => 'LXZ-2219',
                'driver_name' => 'Shahid Khan',
                'driver_phone' => '03067788990',
                'origin_station' => 'Band Road, Lahore',
                'arrival_date' => Carbon::now()->toDateString(),
                'total_freight_amount' => 32000.00,
                'commission_rate' => 5.00,
                'driver_paid_amount' => 15000.00,
                'declared_bilty_count' => 2,
                'actual_bilty_count' => 2,
                'status' => 'finalized',
            ]);

            $b5 = Bilty::create([
                'code' => 'BL261106001',
                'truck_arrival_id' => $voucher2->id,
                'party_id' => $party3->id,
                'manual_bilty_no' => '1005',
                'sender_name' => 'Orient LED Electronics, Lahore',
                'receiver_name' => 'Gujranwala Electronics Gujranwala',
                'receiver_phone' => '03344556677',
                'item_name' => '6 Boxes 43" Smart LED TVs',
                'weight' => '180 kg',
                'booked_packages' => 6,
                'received_packages' => 6,
                'freight_amount' => 5400.00,
                'labour_amount' => 250.00,
                'other_charges' => 0.00,
                'net_amount' => 5650.00,
                'paid_amount' => 0.00,
                'balance_amount' => 5650.00,
                'payment_type' => 'to_pay',
                'payment_status' => 'unpaid',
                'delivery_status' => 'in_warehouse',
            ]);

            $b6 = Bilty::create([
                'code' => 'BL261106002',
                'truck_arrival_id' => $voucher2->id,
                'party_id' => $party4->id,
                'manual_bilty_no' => '1006',
                'sender_name' => 'Ittefaq Steel Mills Wire Division, Lahore',
                'receiver_name' => 'Haji Sons Hardware & Paints',
                'receiver_phone' => '03056789012',
                'item_name' => '10 Bundles Steel Binding Wire',
                'weight' => '300 kg',
                'booked_packages' => 10,
                'received_packages' => 10,
                'freight_amount' => 4000.00,
                'labour_amount' => 200.00,
                'other_charges' => 0.00,
                'net_amount' => 4200.00,
                'paid_amount' => 0.00,
                'balance_amount' => 4200.00,
                'payment_type' => 'to_pay',
                'payment_status' => 'unpaid',
                'delivery_status' => 'delivered',
            ]);

            // Assign B6 to Muhammad Akram & mark delivered
            $da2 = DeliveryAssignment::create([
                'bilty_id' => $b6->id,
                'dispatched_at' => Carbon::now()->subHours(2),
                'completed_at' => Carbon::now()->subMinutes(30),
                'status' => 'delivered',
            ]);
            $da2->staff()->attach($staff2->id);

            $paymentService->recordBiltyPayment($b6, [
                'amount' => 4200.00,
                'payment_method' => 'cash',
                'payment_date' => Carbon::now()->toDateString(),
                'delivery_staff_id' => $staff2->id,
                'notes' => 'Cash received by Delivery Boy Muhammad Akram and handed over to Cashier',
            ], $admin->id);

            // Post double-entry journal for Voucher 2
            $comm2 = round(32000.00 * (5.00 / 100), 2); // 1600
            $netPayable2 = 32000.00 - $comm2 - 15000.00; // 15400

            $entry2 = $accountingService->recordEntry(
                $voucher2->arrival_date->toDateString(),
                "Inward Voucher LHR-8942 from {$vendor2->name} (Truck: LXZ-2219)",
                [
                    ['account_id' => Account::where('code', '5010')->first()->id, 'debit' => 32000.00, 'credit' => 0.00, 'description' => 'Freight Expense (Origin LHR)'],
                    ['account_id' => $cashAccount->id, 'debit' => 0.00, 'credit' => 15000.00, 'description' => 'Advance Paid to Driver (Lahore)'],
                    ['account_id' => Account::where('code', '4020')->first()?->id ?? Account::where('code', '4010')->first()->id, 'debit' => 0.00, 'credit' => $comm2, 'description' => 'Voucher Inward Commission (5%)'],
                    ['account_id' => $vendor2->account_id, 'debit' => 0.00, 'credit' => $netPayable2, 'description' => 'Net Vendor Payable Balance'],
                ],
                'truck_arrival',
                $voucher2->id,
                $voucher2->code,
                $admin->id
            );
            $voucher2->journal_entry_id = $entry2->id;
            $voucher2->save();
            $vendor2->increment('balance', $netPayable2);
        }

        // 9. Operations: Truck Arrival Voucher 3 (Draft in Progress)
        if (!TruckArrival::where('challan_no', 'LHR-8960')->exists()) {
            TruckArrival::create([
                'code' => 'TA261106002',
                'challan_no' => 'LHR-8960',
                'case_type' => 'vendor_truck',
                'vendor_id' => $vendor1->id,
                'truck_no' => 'FSD-7711',
                'driver_name' => 'Ghulam Abbas',
                'driver_phone' => '03008899112',
                'origin_station' => 'Badami Bagh, Lahore',
                'arrival_date' => Carbon::now()->toDateString(),
                'total_freight_amount' => 28000.00,
                'commission_rate' => 6.00,
                'driver_paid_amount' => 10000.00,
                'declared_bilty_count' => 3,
                'actual_bilty_count' => 0,
                'status' => 'draft',
            ]);
        }

        // 10. Direct Daily Expenses (Office & Godown Operational Expenses)
        if (Expense::count() === 0) {
            $refreshmentAccount = Account::where('code', '5060')->first() ?? Account::where('type', 'expense')->first();
            $exp1 = Expense::create([
                'code' => 'EXP261106001',
                'expense_date' => Carbon::now()->subHours(6)->toDateString(),
                'category' => 'Tea & Refreshments Expense',
                'account_id' => $refreshmentAccount->id,
                'paid_to' => 'Chacha Bashir Hotel Gujranwala',
                'payment_account_id' => $cashAccount->id,
                'amount' => 950.00,
                'notes' => 'Daily tea & refreshments for godown loading staff & drivers',
                'created_by_user_id' => $admin->id,
            ]);
            $accountingService->recordExpense($exp1, $admin->id);

            $fuelAccount = Account::where('code', '5070')->first() ?? $refreshmentAccount;
            $exp2 = Expense::create([
                'code' => 'EXP261106002',
                'expense_date' => Carbon::now()->subHours(4)->toDateString(),
                'category' => 'Generator Fuel & Oil Expense',
                'account_id' => $fuelAccount->id,
                'paid_to' => 'PSO Filling Station Gujranwala',
                'payment_account_id' => $cashAccount->id,
                'amount' => 3500.00,
                'notes' => 'Terminal backup generator diesel 15 Litres',
                'created_by_user_id' => $admin->id,
            ]);
            $accountingService->recordExpense($exp2, $admin->id);

            $stationeryAccount = Account::where('code', '5030')->first() ?? $refreshmentAccount;
            $exp3 = Expense::create([
                'code' => 'EXP261106003',
                'expense_date' => Carbon::now()->subHours(2)->toDateString(),
                'category' => 'Printing & Stationery',
                'account_id' => $stationeryAccount->id,
                'paid_to' => 'Al-Farooq Paper Mart Gujranwala',
                'payment_account_id' => $cashAccount->id,
                'amount' => 1450.00,
                'notes' => 'A4 Paper reams & stationery for cash counter',
                'created_by_user_id' => $admin->id,
            ]);
            $accountingService->recordExpense($exp3, $admin->id);
        }

        // 11. Staff Payroll: Monthly Salary Voucher
        if (SalaryPayment::count() === 0) {
            $salarySlip = SalaryPayment::create([
                'code' => 'SAL2611001',
                'employee_id' => $emp2->id,
                'month_year' => Carbon::now()->format('Y-m'),
                'payment_date' => Carbon::now()->toDateString(),
                'basic_salary' => 45000.00,
                'allowances' => 2000.00,
                'deductions' => 1000.00,
                'net_salary' => 46000.00,
                'payment_account_id' => $cashAccount->id,
                'payment_method' => 'Cash',
                'notes' => 'Monthly salary for Senior Accountant with Rs. 2000 overtime bonus and Rs. 1000 advance adjustment.',
                'created_by_user_id' => $admin->id,
            ]);
            $accountingService->recordSalaryPayment($salarySlip, $admin->id);
        }

        // 12. Vendor Freight Settlement (Payout to Al-Madina Cargo)
        if (VendorPayment::count() === 0) {
            $vendorPay = VendorPayment::create([
                'code' => 'VP261106001',
                'vendor_id' => $vendor1->id,
                'payment_date' => Carbon::now()->toDateString(),
                'amount' => 15000.00,
                'payment_account_id' => $bankAccount->id,
                'payment_method' => 'bank_transfer',
                'reference_no' => 'TRX-MZB-99214',
                'notes' => 'Part payment against Lahore Truck Voucher LHR-8901',
                'created_by_user_id' => $admin->id,
            ]);
            $accountingService->recordVendorPayment($vendorPay, $admin->id);
        }
    }
}
