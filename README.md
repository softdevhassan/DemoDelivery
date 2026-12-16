# DemoBooking — Goods Transport, Bilty & Accounting System

**Built by Hassan Ali (`@softdevhassan`)**

DemoBooking is a complete, industry-grade **Goods Transport, Bilty Delivery, and Double-Entry Accounting** web application built with Laravel. I created this repository as a clean, production-ready demo and starter template: when a transport or logistics client comes in for a demo, I show them this system live, and once we finalize requirements, we fork this codebase and customize it for their exact business workflow.

This is not a basic CRUD app. Every module—from truck arrival manifests and bilty dispatch to party credit ledgers, vendor payouts, and cash counter reconciliation—is backed by real double-entry accounting and clean service-layer architecture.

---

## Why I Built It This Way

In Pakistan's goods transport (adda / cargo) business, most software either handles only bilty printing or only basic accounts, leaving owners to reconcile cash counters, party credit (udhaar), and vendor/truck payments in Excel or registers.

DemoBooking solves that in one place:
- **Zero-mismatch cash & bank tracking:** Every payment, expense, vendor payout, salary, and fund transfer automatically posts balanced debit/credit lines to the General Ledger.
- **Built for daily adda operations:** Fast keyboard-friendly workflows, 100-row paginated registers with instant filters, QR-coded bilties, and universal print-ready receipts/ledgers.
- **Ready to fork & deploy:** Pre-configured for both local development (Laragon) and shared hosting (Hostinger) with root `.htaccess` / `index.php` routing (no `/public` in URLs).

---

## Core Business Logic & Modules

### 1. Operations & Bilty Management
- **Trucks & Truck Arrivals (`Truck`, `TruckArrival`):** Record incoming truck manifests with voucher numbers, truck details, arrival dates, and freight totals.
- **Bilty Register (`Bilty`, `BiltyRegisterFilters`):** Track individual consignments (bilties) linked to truck arrivals, parties, freight charges, payment status (paid, to-pay, credit), and delivery status.
- **Delivery Staff & Assignments (`DeliveryStaff`, `DeliveryAssignment`):** Assign bilties to delivery riders/staff and track completion.
- **QR Code Integration (`QrCodeService`):** Generate QR codes for bilties and vouchers for quick scanning and verification.

### 2. Double-Entry Accounting Engine (`AccountingService`)
Every financial action in the system flows through `AccountingService` and creates balanced `JournalEntry` + `JournalEntryLine` records:
- **Chart of Accounts (`Account`):** Tracks Cash Counter / Cash in Hand (`1010`), Bank Accounts, Party Receivables, Vendor Payables, Expense Accounts, and Income Accounts.
- **Fund Transfers (`AccountTransfer`):** Move cash between Cash Counter (`1010`) and Bank/Owner accounts. Both the Account Ledger and the Dashboard Cash in Hand card stay 100% in sync.
- **Dashboard Reconciliation (`DashboardController`):** Real-time `Cash in Hand` calculation (`Previous Balance + Today's Cash Collected - Today's Cash Outflows & Transfers`), plus 14-day freight volume & consignment intake charts.

### 3. Parties, Vendors & Payments
- **Parties / Customers (`Party`, `Payment`, `PaymentService`):** Manage customer profiles, credit limits, outstanding balances, and partial/full payment receipts.
- **Vendors & Payouts (`Vendor`, `VendorPayment`):** Track transport vendors/brokers and record payouts against Cash Counter or Bank accounts.
- **Payment Methods (`PaymentMethod`):** Flexible configuration for Cash, Bank Transfer, JazzCash/Easypaisa, etc.

### 4. Expenses, Payroll & Admin
- **Daily Expenses (`Expense`):** Record warehouse labour, loader, fuel, and office expenses directly from Cash Counter or Bank.
- **Employees & Salaries (`Employee`, `SalaryPayment`):** Manage staff records and monthly salary disbursements.
- **Smart Alerts (`SmartAlert`, `SmartAlertRule`, `SmartAlertService`):** Automated rule-based alerts for overdue deliveries, high credit balances, or operational anomalies.
- **Automated Backups (`BackupService`):** Scheduled and on-demand database/system backups.
- **Excel Exports:** Powered by `maatwebsite/excel` for clean register and ledger exports.

---

## Technical Stack & Engineering Standards

- **Backend:** PHP 8.3+, Laravel 13, MySQL 8
- **Frontend:** Blade Templates, Alpine.js 3, Tailwind CSS 4, Vite 8
- **UI & Visualization:** Chart.js 4, Remixicon, Lexend font, AOS
- **Testing & QA:** PHPUnit 12, Playwright
- **Package Management:** `composer` (PHP) & `pnpm` (Node/Frontend)

### Architecture Highlights
- **Service-Layer Pattern:** Controllers stay thin; business logic lives in `app/Services/` (`AccountingService`, `PaymentService`, `CodeGeneratorService`, `BackupService`, `DirectoryQuery`, `SettingService`, `SmartAlertService`, `QrCodeService`, `BiltyRegisterFilters`).
- **Document Numbering (`CodeGeneratorService`):** Human-readable, collision-safe document codes using the `AAYYMMDDNNN` format (e.g., `BL261003001`, `EX261216001`) instead of exposing raw auto-increment IDs in URLs.
- **Universal Print Preview:** Dedicated print views with saved company branding from `SettingService`—no browser clutter.

---

## Local Setup

1. **Clone the repository**
   ```bash
   git clone <your-repo-url>
   cd DemoDelivery
   ```

2. **Install PHP & Frontend dependencies**
   ```bash
   composer install
   pnpm install
   ```

3. **Environment & App Key**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `.env` with your local MySQL database credentials.

4. **Run Migrations & Seeders**
   ```bash
   php artisan migrate --seed
   ```

5. **Build Frontend Assets**
   ```bash
   pnpm build
   ```

6. **Run Tests**
   ```bash
   php artisan test
   ```

---

## Author

**Hassan Ali** (`@softdevhassan`)  
Full-Stack Laravel & Systems Developer  
If you're a transport or logistics business looking for a custom solution based on this system, feel free to reach out.
