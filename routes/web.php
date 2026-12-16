<?php

declare(strict_types=1);

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountTransferController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BiltyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryAssignmentController;
use App\Http\Controllers\DeliveryStaffController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\PartyController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalaryController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TruckArrivalController;
use App\Http\Controllers\TruckController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\VendorPaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — Demo Delivery Logistics & Accounting Management System
|--------------------------------------------------------------------------
*/

// Authentication Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/auth/login', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/login', [AuthController::class, 'showLogin']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Root Route — redirect to dashboard or login
Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Protected Application Routes
Route::middleware('auth')->group(function (): void {
    // Operations Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Universal Ctrl+K Search
    Route::get('/search', [SearchController::class, 'search'])->name('search');

    // User Profile & Appearance Settings
    Route::get('/profile', function (\Illuminate\Http\Request $request) {
        $isDesktopMode = \App\Services\SettingService::isDesktopMode();
        $localIp = (string) (getenv('ASAD_LOCAL_IP') ?: gethostbyname(gethostname()));
        if (empty($localIp) || $localIp === '127.0.0.1' || ! filter_var($localIp, FILTER_VALIDATE_IP)) {
            $localIp = (string) ($request->server('SERVER_ADDR') ?? '192.168.0.100');
        }
        $port = (string) (getenv('ASAD_PHP_PORT') ?: $request->server('SERVER_PORT') ?: $request->getPort() ?: '8000');
        if (($port === '80' || $port === '443' || empty($port)) && getenv('ASAD_PHP_PORT')) {
            $port = (string) getenv('ASAD_PHP_PORT');
        }
        $localNetworkUrl = "http://{$localIp}:{$port}";
        $networkUrl = $localNetworkUrl;
        $qrSvg = $isDesktopMode ? \App\Services\QrCodeService::generateSvg($localNetworkUrl, 220) : '';

        return view('profile', compact('isDesktopMode', 'localIp', 'localNetworkUrl', 'networkUrl', 'qrSvg'));
    })->name('profile');

    // System Users Management (/users)
    Route::post('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::resource('users', UserController::class);

    // Database Backups Management (/backups)
    Route::middleware('permission:settings_backups')->prefix('backups')->name('backups.')->group(function (): void {
        Route::get('/', [BackupController::class, 'index'])->name('index');
        Route::post('/create', [BackupController::class, 'createBackup'])->name('create');
        Route::get('/download/{filename}', [BackupController::class, 'download'])->name('download');
        Route::delete('/{filename}', [BackupController::class, 'destroy'])->name('destroy');
        Route::post('/upload', [BackupController::class, 'upload'])->name('upload');
        Route::post('/restore/{filename}', [BackupController::class, 'restore'])->name('restore');
        Route::post('/upload-and-restore', [BackupController::class, 'uploadAndRestore'])->name('upload-and-restore');
    });

    // Master CRUD 1: Trucks Fleet (/trucks)
    Route::middleware('permission:trucks')->group(function (): void {
        Route::post('/trucks/{truck}/toggle-status', [TruckController::class, 'toggleStatus'])->name('trucks.toggle-status');
        Route::resource('trucks', TruckController::class)->parameters(['trucks' => 'truck'])->except(['show']);
        Route::get('/trucks/{truck}', fn () => abort(404));
    });

    // Master CRUD: Delivery Staff (/delivery-staff)
    Route::middleware('permission:delivery_staff')->group(function (): void {
        Route::post('/delivery-staff/{delivery_staff}/toggle-status', [DeliveryStaffController::class, 'toggleStatus'])->name('delivery-staff.toggle-status');
        Route::resource('delivery-staff', DeliveryStaffController::class)->parameters(['delivery-staff' => 'delivery_staff'])->except(['show']);
        Route::get('/delivery-staff/{delivery_staff}', fn () => abort(404));
    });

    // Master CRUD 3: Parties & Accounts (/parties)
    Route::middleware('permission:parties')->group(function (): void {
        Route::post('/parties/{party}/toggle-status', [PartyController::class, 'toggleStatus'])->name('parties.toggle-status');
        Route::resource('parties', PartyController::class)->parameters(['parties' => 'party']);
    });

    // Master CRUD 4: Transporters / Vendors (/vendors)
    Route::middleware('permission:vendors')->group(function (): void {
        Route::get('/vendors/payments', [VendorPaymentController::class, 'index'])->name('vendors.payments.index');
        Route::get('/vendors/{vendor}/unpaid-vouchers', [VendorPaymentController::class, 'getUnpaidVouchers'])->name('vendors.unpaid-vouchers');
        Route::post('/vendors/payments', [VendorPaymentController::class, 'store'])->name('vendors.payments.store');
        Route::get('/vendors/payments/{vendor_payment}/print', [VendorPaymentController::class, 'print'])->name('vendors.payments.print');
        Route::post('/vendors/{vendor}/toggle-status', [VendorController::class, 'toggleStatus'])->name('vendors.toggle-status');
        Route::resource('vendors', VendorController::class)->parameters(['vendors' => 'vendor']);
    });

    // Operating Business Expenses (/expenses)
    Route::middleware('permission:expenses')->prefix('expenses')->name('expenses.')->group(function (): void {
        Route::get('/print', [ExpenseController::class, 'printStatement'])->name('print');
        Route::get('/', [ExpenseController::class, 'index'])->name('index');
        Route::post('/', [ExpenseController::class, 'store'])->name('store');
        Route::delete('/{expense}', [ExpenseController::class, 'destroy'])->name('destroy');
    });

    // Staff Salaries & Payroll Module (/salaries)
    Route::middleware('permission:salaries')->prefix('salaries')->name('salaries.')->group(function (): void {
        Route::get('/', [SalaryController::class, 'index'])->name('index');
        Route::post('/payments', [SalaryController::class, 'storeSalary'])->name('payments.store');
        Route::post('/employees', [SalaryController::class, 'storeEmployee'])->name('employees.store');
        Route::put('/employees/{employee}', [SalaryController::class, 'updateEmployee'])->name('employees.update');
        Route::post('/employees/{employee}/toggle-status', [SalaryController::class, 'toggleEmployeeStatus'])->name('employees.toggle-status');
        Route::get('/payments/{salary_payment}/print', [SalaryController::class, 'printSlip'])->name('payments.print');
    });

    // Accounting Module: Chart of Accounts (/accounts)
    Route::middleware('permission:accounts')->prefix('accounts')->name('accounts.')->group(function (): void {
        Route::get('/', [AccountController::class, 'index'])->name('index');
        Route::post('/', [AccountController::class, 'store'])->name('store');
        Route::put('/{account}', [AccountController::class, 'update'])->name('update');
        Route::post('/{account}/toggle-status', [AccountController::class, 'toggleStatus'])->name('toggle-status');
    });

    // Accounting Module: Payment Methods (/payment-methods)
    Route::middleware('permission:accounts')->prefix('payment-methods')->name('payment-methods.')->group(function (): void {
        Route::get('/', [PaymentMethodController::class, 'index'])->name('index');
        Route::post('/', [PaymentMethodController::class, 'store'])->name('store');
        Route::put('/{payment_method}', [PaymentMethodController::class, 'update'])->name('update');
        Route::post('/{payment_method}/toggle-status', [PaymentMethodController::class, 'toggleStatus'])->name('toggle-status');
    });

    // Accounting Module: Fund Transfers (/transfers)
    Route::middleware('permission:transfers')->prefix('transfers')->name('transfers.')->group(function (): void {
        Route::get('/', [AccountTransferController::class, 'index'])->name('index');
        Route::get('/create', [AccountTransferController::class, 'create'])->name('create');
        Route::post('/', [AccountTransferController::class, 'store'])->name('store');
    });

    // Financial Reporting Suite (/reports)
    Route::middleware('permission:financial_reports')->group(function (): void {
        Route::get('/reports/ledger', [FinancialReportController::class, 'ledger'])->name('reports.ledger');
        Route::get('/reports/trial-balance', [FinancialReportController::class, 'trialBalance'])->name('reports.trial-balance');
        Route::get('/reports/profit-loss', [FinancialReportController::class, 'profitLoss'])->name('reports.profit-loss');
    });

    // Truck Vouchers Operations (/vouchers & aliases)
    Route::middleware('permission:challans')->group(function (): void {
        Route::prefix('vouchers')->name('truck-arrivals.')->group(function (): void {
            Route::get('/', [TruckArrivalController::class, 'index'])->name('index');
            Route::get('/create', [TruckArrivalController::class, 'create'])->name('create');
            Route::post('/', [TruckArrivalController::class, 'store'])->name('store');
            Route::post('/autosave', [TruckArrivalController::class, 'autosave'])->name('autosave');
            Route::get('/draft/{code}', [TruckArrivalController::class, 'resumeDraft'])->name('draft');
            Route::get('/{code}', [TruckArrivalController::class, 'show'])->name('show');
            Route::get('/{code}/allocate', [TruckArrivalController::class, 'showAllocate'])->name('allocate');
            Route::post('/{code}/allocate', [TruckArrivalController::class, 'saveAllocate'])->name('save-allocate');
            Route::get('/{code}/edit', [TruckArrivalController::class, 'edit'])->name('edit');
            Route::put('/{code}', [TruckArrivalController::class, 'update'])->name('update');
            Route::delete('/{code}', [TruckArrivalController::class, 'destroy'])->name('destroy');
            Route::post('/{code}/restore', [TruckArrivalController::class, 'restore'])->name('restore');
        });

        // Direct /truck-arrivals aliases for full backward compatibility
        Route::prefix('truck-arrivals')->group(function (): void {
            Route::get('/', [TruckArrivalController::class, 'index']);
            Route::get('/create', [TruckArrivalController::class, 'create']);
            Route::post('/', [TruckArrivalController::class, 'store']);
            Route::post('/autosave', [TruckArrivalController::class, 'autosave']);
            Route::get('/draft/{code}', [TruckArrivalController::class, 'resumeDraft']);
            Route::get('/{code}', [TruckArrivalController::class, 'show']);
            Route::post('/{code}/bulk-assign-staff', [TruckArrivalController::class, 'bulkAssignStaff'])->name('truck-arrivals.bulk-assign-staff');
            Route::get('/{code}/edit', [TruckArrivalController::class, 'edit']);
            Route::put('/{code}', [TruckArrivalController::class, 'update']);
            Route::delete('/{code}', [TruckArrivalController::class, 'destroy']);
            Route::post('/{code}/restore', [TruckArrivalController::class, 'restore']);
        });

        // Direct /challans aliases for convenience & direct routing
        Route::prefix('challans')->name('challans.')->group(function (): void {
            Route::get('/', [TruckArrivalController::class, 'index'])->name('index');
            Route::get('/create', [TruckArrivalController::class, 'create'])->name('create');
            Route::get('/{code}', [TruckArrivalController::class, 'show'])->name('show');
            Route::get('/{code}/allocate', [TruckArrivalController::class, 'showAllocate'])->name('allocate');
            Route::post('/{code}/allocate', [TruckArrivalController::class, 'saveAllocate'])->name('save-allocate');
            Route::get('/{code}/edit', [TruckArrivalController::class, 'edit'])->name('edit');
            Route::put('/{code}', [TruckArrivalController::class, 'update'])->name('update');
        });
    });

    // Cashier Payments (/payments)
    Route::middleware('permission:payments')->prefix('payments')->name('payments.')->group(function (): void {
        Route::get('/', [PaymentController::class, 'index'])->name('index');
        Route::get('/create', [PaymentController::class, 'create'])->name('create');
        Route::post('/', [PaymentController::class, 'storeIndependent'])->name('store-independent');
        Route::get('/{code}', [PaymentController::class, 'show'])->name('show');
        Route::get('/{code}/print', [PaymentController::class, 'printReceipt'])->name('print');
        Route::post('/bilties/{bilty}', [PaymentController::class, 'store'])->name('store');
        Route::get('/bilties/{bilty}/history', [PaymentController::class, 'history'])->name('history');
        Route::post('/parties/{party}', [PaymentController::class, 'storePartyPayment'])->name('party');
    });

    // Delivery Assignments (/delivery-assignments)
    Route::middleware('permission:delivery_staff')->prefix('delivery-assignments')->name('delivery-assignments.')->group(function (): void {
        Route::post('/bilties/{bilty}', [DeliveryAssignmentController::class, 'store'])->name('store');
        Route::post('/bulk', [DeliveryAssignmentController::class, 'bulkAssign'])->name('bulk');
    });

    // Bilties Operations (/bilties)
    Route::middleware('permission:bilties')->prefix('bilties')->name('bilties.')->group(function (): void {
        Route::get('/', [ReportController::class, 'biltyRegister'])->name('index');
        Route::get('/export', [ReportController::class, 'exportBiltyRegister'])->name('export');
        Route::post('/bulk-status', [BiltyController::class, 'bulkStatus'])->name('bulk-status');
        Route::post('/bulk-restore', [BiltyController::class, 'bulkRestore'])->name('bulk-restore');
        Route::post('/combined-payment', [BiltyController::class, 'bulkPayment'])->name('combined-payment');
        Route::get('/{bilty}', [BiltyController::class, 'show'])->name('show');
        Route::get('/{bilty}/edit', [BiltyController::class, 'edit'])->name('edit');
        Route::put('/{bilty}', [BiltyController::class, 'update'])->name('update');
        Route::delete('/{bilty}', [BiltyController::class, 'destroy'])->name('destroy');
        Route::post('/{code}/restore', [BiltyController::class, 'restore'])->name('restore');
        Route::post('/{bilty}/status', [BiltyController::class, 'updateStatus'])->name('status');
        Route::post('/{bilty}/deliver', [BiltyController::class, 'markDelivered'])->name('deliver');
        Route::post('/{bilty}/return', [BiltyController::class, 'markReturned'])->name('return');
        Route::post('/{bilty}/payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::get('/{bilty}/payments', [PaymentController::class, 'history'])->name('payments.history');
        Route::post('/{bilty}/assign', [DeliveryAssignmentController::class, 'store'])->name('assign');
        Route::post('/{code}/mark-printed', [PrintController::class, 'recordBiltyPrint'])->name('mark-printed');
    });

    // Backward-Compatible Bilty Register Aliases (/reports)
    Route::middleware('permission:bilties')->prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/bilty-register', [ReportController::class, 'biltyRegister'])->name('bilty-register');
        Route::get('/bilty-register/export', [ReportController::class, 'exportBiltyRegister'])->name('bilty-register.export');
        Route::get('/export-bilty-register', [ReportController::class, 'exportBiltyRegister'])->name('export-bilty-register');
    });

    // Settings (/settings)
    Route::middleware('permission:settings_backups')->group(function (): void {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/select-folder', [SettingController::class, 'selectFolder'])->name('settings.select-folder');
        Route::get('/settings/whatsapp-templates', [SettingController::class, 'whatsappTemplates'])->name('settings.whatsapp-templates');
        Route::post('/settings/whatsapp-templates', [SettingController::class, 'updateWhatsappTemplates'])->name('settings.whatsapp-templates.update');
        Route::get('/smart-alerts', [\App\Http\Controllers\SmartAlertController::class, 'index'])->name('smart-alerts.index');
        Route::post('/smart-alerts/rules/{rule}', [\App\Http\Controllers\SmartAlertController::class, 'updateRule'])->name('smart-alerts.rules.update');
        Route::post('/smart-alerts/read-all', [\App\Http\Controllers\SmartAlertController::class, 'markAllRead'])->name('smart-alerts.read-all');
        Route::get('/smart-alerts/{alert}/read', [\App\Http\Controllers\SmartAlertController::class, 'markRead'])->name('smart-alerts.read');
    });

    // Dual-Mode Printing Engine (/print)
    Route::prefix('print')->name('print.')->group(function (): void {
        Route::get('/bilty/a4/{code}', [PrintController::class, 'a4Bilty'])->name('bilty.a4');
        Route::get('/bilty/single/{code}', [PrintController::class, 'printSingleBilty'])->name('bilty.single');
        Route::get('/voucher/bilties/a4/{code}', [PrintController::class, 'a4VoucherBilties'])->name('voucher.bilties.a4');
        Route::get('/bilties/a4', [PrintController::class, 'a4BulkBilties'])->name('bilties.a4');
        Route::get('/bilty/thermal/{code}', [PrintController::class, 'thermalBilty'])->name('bilty.thermal');
        Route::get('/truck-arrival/a4/{code}', [PrintController::class, 'a4Manifest'])->name('truck-arrival.a4');
        Route::get('/truck-arrival/driver/{code}', [PrintController::class, 'a4DriverChallan'])->name('truck-arrival.driver');
        Route::get('/manifest/a4/{code}', [PrintController::class, 'a4Manifest'])->name('manifest.a4');
        Route::get('/delivery-run-sheet/{code}', [PrintController::class, 'a4RunSheet'])->name('delivery-run-sheet');
        Route::get('/run-sheet/a4/{code}', [PrintController::class, 'a4RunSheet'])->name('run-sheet.a4');
        Route::get('/party-ledger/a4/{code}', [PrintController::class, 'a4PartyLedger'])->name('party-ledger.a4');
        Route::get('/vendor-ledger/a4/{code}', [PrintController::class, 'a4VendorLedger'])->name('vendor-ledger.a4');
        Route::get('/reports/bilty-register', [PrintController::class, 'biltyRegister'])->name('reports.bilty-register');
        Route::get('/bilties', [PrintController::class, 'biltyRegister'])->name('bilties');
        Route::get('/reports/truck-arrivals', [PrintController::class, 'truckArrivals'])->name('reports.truck-arrivals');
        Route::get('/truck-arrivals', [PrintController::class, 'truckArrivals'])->name('truck-arrivals');
        Route::get('/reports/payments', [PrintController::class, 'payments'])->name('reports.payments');
        Route::get('/payments', [PrintController::class, 'payments'])->name('payments');
        Route::get('/reports/vendors', [PrintController::class, 'vendors'])->name('reports.vendors');
        Route::get('/reports/parties', [PrintController::class, 'parties'])->name('reports.parties');
        Route::get('/parties', [PrintController::class, 'parties'])->name('parties');
        Route::get('/reports/trucks', [PrintController::class, 'trucks'])->name('reports.trucks');
        Route::get('/trucks', [PrintController::class, 'trucks'])->name('trucks');
        Route::get('/reports/delivery-staff', [PrintController::class, 'deliveryStaff'])->name('reports.delivery-staff');
        Route::get('/delivery-staff', [PrintController::class, 'deliveryStaff'])->name('delivery-staff');
        Route::get('/combined-bill', [PrintController::class, 'combinedBill'])->name('combined-bill');
    });
});
