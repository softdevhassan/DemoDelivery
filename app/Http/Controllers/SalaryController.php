<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Employee;
use App\Models\SalaryPayment;
use App\Services\AccountingService;
use App\Services\CodeGeneratorService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalaryController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Display payroll list and staff roster.
     */
    public function index(Request $request): View
    {
        $query = SalaryPayment::query()
            ->with(['employee', 'paymentAccount', 'creator'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id');

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('month_year')) {
            $query->where('month_year', $request->month_year);
        }

        $summaryQuery = clone $query;
        $totalPaid = (float) $summaryQuery->sum('net_salary');

        $salaryPayments = $query->paginate(100)->withQueryString();

        $employees = Employee::orderBy('name')->get();
        $activeEmployees = $employees->where('is_active', true);

        $paymentAccounts = Account::where('is_active', true)
            ->whereIn('sub_type', ['cash', 'bank'])
            ->orderBy('code')
            ->get();

        return view('salaries.index', [
            'salaryPayments' => $salaryPayments,
            'employees' => $employees,
            'activeEmployees' => $activeEmployees,
            'paymentAccounts' => $paymentAccounts,
            'totalPaid' => $totalPaid,
            'filters' => $request->only(['employee_id', 'month_year']),
        ]);
    }

    /**
     * Record a new monthly salary disbursement.
     */
    public function storeSalary(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'month_year' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/'],
            'payment_date' => ['required', 'date'],
            'payment_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'allowances' => ['nullable', 'numeric', 'min:0'],
            'deductions' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $salaryPayment = DB::transaction(function () use ($validated): SalaryPayment {
            $paymentDate = Carbon::parse($validated['payment_date']);
            $code = $this->codeGenerator->generate('SL', 'salary_payments', 'code', $paymentDate);

            $basic = (float) $validated['basic_salary'];
            $allowances = (float) ($validated['allowances'] ?? 0.0);
            $deductions = (float) ($validated['deductions'] ?? 0.0);
            $netSalary = max(0.00, round($basic + $allowances - $deductions, 2));

            $payment = SalaryPayment::create([
                'code' => $code,
                'employee_id' => (int) $validated['employee_id'],
                'month_year' => $validated['month_year'],
                'basic_salary' => $basic,
                'allowances' => $allowances,
                'deductions' => $deductions,
                'net_salary' => $netSalary,
                'payment_date' => $paymentDate->toDateString(),
                'payment_account_id' => (int) $validated['payment_account_id'],
                'payment_method' => $validated['payment_method'],
                'reference_no' => $validated['reference_no'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'created_by_user_id' => Auth::id(),
            ]);

            // Post double entry: Dr 5035 Salary Expense, Cr Cash/Bank
            $this->accountingService->recordSalaryPayment($payment, (int) Auth::id());

            return $payment;
        });

        return redirect()->route('salaries.index')->with(
            'success',
            "Salary slip {$salaryPayment->code} for {$salaryPayment->employee->name} (Rs. " . number_format((float) $salaryPayment->net_salary, 2) . ") recorded successfully."
        );
    }

    /**
     * Create a new permanent staff employee.
     */
    public function storeEmployee(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'designation' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'cnic' => ['nullable', 'string', 'max:30'],
            'joining_date' => ['nullable', 'date'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $employee = Employee::create([
            'name' => trim($validated['name']),
            'designation' => trim($validated['designation']),
            'phone' => $validated['phone'] ?? null,
            'cnic' => $validated['cnic'] ?? null,
            'joining_date' => $validated['joining_date'] ?? now()->toDateString(),
            'basic_salary' => (float) $validated['basic_salary'],
            'is_active' => true,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('salaries.index')->with('success', "Employee {$employee->name} added to permanent staff roster.");
    }

    /**
     * Update employee record.
     */
    public function updateEmployee(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'designation' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'cnic' => ['nullable', 'string', 'max:30'],
            'joining_date' => ['nullable', 'date'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $employee->update($validated);

        return redirect()->route('salaries.index')->with('success', "Employee {$employee->name} updated successfully.");
    }

    /**
     * Toggle employee active status.
     */
    public function toggleEmployeeStatus(Employee $employee): RedirectResponse
    {
        $employee->is_active = ! $employee->is_active;
        $employee->save();

        $status = $employee->is_active ? 'activated' : 'deactivated';
        return redirect()->route('salaries.index')->with('success', "Employee {$employee->name} has been {$status}.");
    }

    /**
     * Print salary voucher slip.
     */
    public function printSlip(SalaryPayment $salaryPayment): View
    {
        $salaryPayment->load(['employee', 'paymentAccount', 'creator']);

        return view('print.salary-slip', [
            'payment' => $salaryPayment,
        ]);
    }
}

