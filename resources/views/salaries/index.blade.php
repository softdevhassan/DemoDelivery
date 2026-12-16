<x-layouts.dashboard title="Staff Salaries & Payroll">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 dark:text-slate-500 mb-1">
                <a href="{{ route('accounts.index') }}" class="hover:text-accent-500 transition-colors">Accounts</a>
                <i class="ri-arrow-right-s-line"></i>
                <span class="text-slate-600 dark:text-slate-300">Staff Payroll</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2.5">
                <i class="ri-user-star-line text-accent-500"></i>
                <span>Staff Salaries & Payroll</span>
            </h1>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick="window.openCurrentPrintModal('Staff Salaries & Payroll')"
                class="inline-flex items-center gap-1.5 bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold rounded-xl px-3.5 py-2 cursor-pointer shadow-xs transition-colors"
                title="Print Staff Salaries & Payroll"
            >
                <i class="ri-printer-line text-sm"></i>
                <span>Print</span>
            </button>
            <button
                type="button"
                @click="$dispatch('open-salary-modal')"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-xs font-bold text-white shadow-xs transition-colors cursor-pointer"
            >
                <i class="ri-money-dollar-circle-line text-sm"></i>
                <span>+ Pay Salary</span>
            </button>
            <button
                type="button"
                @click="$dispatch('open-employee-modal')"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 transition-colors cursor-pointer"
            >
                <i class="ri-user-add-line text-sm"></i>
                <span>+ Add Staff Member</span>
            </button>
        </div>
    </x-slot:header>

    <div
        x-data="{
            activeTab: 'slips',
            salaryModalOpen: false,
            employeeModalOpen: false,
            selectedEmployeeId: '',
            basicSalary: 0,
            allowances: 0,
            deductions: 0,
            employeesList: {{ Js::from($employees) }},
            onEmployeeSelect(id) {
                this.selectedEmployeeId = id;
                const emp = this.employeesList.find(e => String(e.id) === String(id));
                if (emp) {
                    this.basicSalary = parseFloat(emp.basic_salary) || 0;
                }
            },
            get netSalary() {
                const b = parseFloat(this.basicSalary) || 0;
                const a = parseFloat(this.allowances) || 0;
                const d = parseFloat(this.deductions) || 0;
                return Math.max(0, b + a - d);
            }
        }"
        @open-salary-modal.window="salaryModalOpen = true"
        @open-employee-modal.window="employeeModalOpen = true"
        class="space-y-6"
    >
        <!-- Summary Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-accent-500/10 text-accent-500 flex items-center justify-center font-bold text-xl shrink-0">
                    <i class="ri-user-star-line"></i>
                </div>
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Total Salaries Paid</span>
                    <h3 class="text-xl font-bold font-mono text-slate-900 dark:text-slate-100 mt-0.5">
                        Rs. {{ number_format($totalPaid, 2) }}
                    </h3>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-sky-500/10 text-sky-500 flex items-center justify-center font-bold text-xl shrink-0">
                    <i class="ri-team-line"></i>
                </div>
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Permanent Staff Roster</span>
                    <h3 class="text-xl font-bold font-mono text-slate-900 dark:text-slate-100 mt-0.5">
                        {{ $employees->count() }} Employees ({{ $activeEmployees->count() }} Active)
                    </h3>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center font-bold text-xl shrink-0">
                    <i class="ri-safe-2-line"></i>
                </div>
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Cash Counter Balance</span>
                    <h3 class="text-xl font-bold font-mono text-emerald-600 dark:text-emerald-400 mt-0.5">
                        Rs. {{ number_format(\App\Models\Account::where('code', '1010')->value('current_balance') ?? 0, 2) }}
                    </h3>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs: Slips vs Employees -->
        <div class="border-b border-slate-200 dark:border-slate-800 flex items-center gap-4 text-xs font-bold uppercase tracking-wider">
            <button
                type="button"
                @click="activeTab = 'slips'"
                :class="activeTab === 'slips' ? 'border-b-2 border-accent-500 text-accent-600 dark:text-accent-400 pb-3' : 'text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 pb-3'"
                class="transition-colors cursor-pointer flex items-center gap-1.5"
            >
                <i class="ri-file-list-3-line text-sm"></i>
                <span>Monthly Payroll Slips ({{ $salaryPayments->total() }})</span>
            </button>
            <button
                type="button"
                @click="activeTab = 'employees'"
                :class="activeTab === 'employees' ? 'border-b-2 border-accent-500 text-accent-600 dark:text-accent-400 pb-3' : 'text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 pb-3'"
                class="transition-colors cursor-pointer flex items-center gap-1.5"
            >
                <i class="ri-team-line text-sm"></i>
                <span>Permanent Staff Roster ({{ $employees->count() }})</span>
            </button>
        </div>

        <!-- Tab 1: Salary Slips Table -->
        <div x-show="activeTab === 'slips'" class="space-y-4">
            <!-- Filter Bar -->
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
                <form action="{{ route('salaries.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Filter Employee</label>
                        <select
                            name="employee_id"
                            class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                            <option value="">All Employees</option>
                            @foreach($employees as $e)
                                <option value="{{ $e->id }}" {{ (string)($filters['employee_id'] ?? '') === (string)$e->id ? 'selected' : '' }}>
                                    {{ $e->name }} ({{ $e->designation }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Month (YYYY-MM)</label>
                        <input
                            type="month"
                            name="month_year"
                            value="{{ $filters['month_year'] ?? '' }}"
                            class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                    </div>

                    <div class="flex items-end gap-2">
                        <button
                            type="submit"
                            class="px-4 py-1.5 rounded-xl bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold hover:opacity-90 transition-opacity flex items-center gap-1.5"
                        >
                            <i class="ri-filter-line"></i>
                            <span>Filter</span>
                        </button>
                        <a
                            href="{{ route('salaries.index') }}"
                            class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-xs font-medium text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                        >
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs min-h-[460px] flex flex-col">
                <div class="overflow-x-auto flex-1 pb-36">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-100/70 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 font-semibold tracking-wider uppercase text-[11px]">
                                <th class="py-3 px-4">Slip #</th>
                                <th class="py-3 px-4">Date</th>
                                <th class="py-3 px-4">Employee</th>
                                <th class="py-3 px-4">Month</th>
                                <th class="py-3 px-4 text-right">Basic</th>
                                <th class="py-3 px-4 text-right">Allowances</th>
                                <th class="py-3 px-4 text-right">Deductions</th>
                                <th class="py-3 px-4 text-right">Net Salary</th>
                                <th class="py-3 px-4">Disbursed From</th>
                                <th class="py-3 px-4 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                            @forelse($salaryPayments as $sp)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                    <td class="py-2.5 px-4 font-mono font-bold text-slate-900 dark:text-slate-100">{{ $sp->code }}</td>
                                    <td class="py-2.5 px-4 text-slate-600 dark:text-slate-400">{{ $sp->payment_date ? $sp->payment_date->format('d M Y') : '—' }}</td>
                                    <td class="py-2.5 px-4 font-semibold text-slate-900 dark:text-slate-100">
                                        {{ $sp->employee->name }}
                                        <span class="text-[10px] text-slate-400 font-normal block">{{ $sp->employee->designation }}</span>
                                    </td>
                                    <td class="py-2.5 px-4 font-mono font-semibold">{{ $sp->month_year }}</td>
                                    <td class="py-2.5 px-4 text-right font-mono">Rs. {{ number_format((float)$sp->basic_salary, 2) }}</td>
                                    <td class="py-2.5 px-4 text-right font-mono text-emerald-600">+ {{ number_format((float)$sp->allowances, 2) }}</td>
                                    <td class="py-2.5 px-4 text-right font-mono text-rose-500">- {{ number_format((float)$sp->deductions, 2) }}</td>
                                    <td class="py-2.5 px-4 text-right font-mono font-bold text-accent-600 dark:text-accent-400">
                                        Rs. {{ number_format((float)$sp->net_salary, 2) }}
                                    </td>
                                    <td class="py-2.5 px-4 font-mono text-slate-600 dark:text-slate-400">
                                        {{ $sp->paymentAccount->name ?? 'Cash Counter' }}
                                    </td>
                                    <td class="py-2.5 px-4 text-center">
                                        <button
                                            type="button"
                                            onclick="window.openPrintModal('{{ route('salaries.payments.print', $sp->id) }}', 'Salary Slip #{{ $sp->slip_number ?? $sp->id }}')"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 text-[11px] font-medium text-slate-700 dark:text-slate-300 transition-colors cursor-pointer"
                                            title="Print Salary Slip"
                                        >
                                            <i class="ri-printer-line"></i>
                                            <span>Print Slip</span>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="py-12 text-center text-slate-400">
                                        <i class="ri-user-star-line text-3xl mb-2 block opacity-40"></i>
                                        <span>No salary disbursements recorded yet. Click "+ Disburse Salary" to issue payroll.</span>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($salaryPayments->hasPages())
                    <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                        {{ $salaryPayments->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- Tab 2: Permanent Staff Roster Table -->
        <div x-show="activeTab === 'employees'" class="space-y-4" style="display: none;">
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs min-h-[460px] flex flex-col">
                <div class="p-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/60 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100 uppercase tracking-wider">Permanent Employees (Office & Operations)</h2>
                        <p class="text-xs text-slate-400">Managers, Accountants, Clerks, Social Media Marketers</p>
                    </div>
                    <button
                        type="button"
                        @click="employeeModalOpen = true"
                        class="px-3.5 py-1.5 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-bold transition-colors flex items-center gap-1"
                    >
                        <i class="ri-add-line"></i>
                        <span>Add Staff Member</span>
                    </button>
                </div>

                <div class="overflow-x-auto flex-1 pb-36">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-100/70 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 font-semibold tracking-wider uppercase text-[11px]">
                                <th class="py-3 px-4">Code</th>
                                <th class="py-3 px-4">Employee Name</th>
                                <th class="py-3 px-4">Designation</th>
                                <th class="py-3 px-4">Phone</th>
                                <th class="py-3 px-4">CNIC</th>
                                <th class="py-3 px-4 text-right">Basic Monthly Pay</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                            @forelse($employees as $emp)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                    <td class="py-2.5 px-4 font-mono font-bold text-slate-900 dark:text-slate-100">{{ $emp->code }}</td>
                                    <td class="py-2.5 px-4 font-bold text-slate-900 dark:text-slate-100">{{ $emp->name }}</td>
                                    <td class="py-2.5 px-4">
                                        <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                            {{ $emp->designation }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-4 font-mono">{{ $emp->phone ?? '—' }}</td>
                                    <td class="py-2.5 px-4 font-mono">{{ $emp->cnic ?? '—' }}</td>
                                    <td class="py-2.5 px-4 text-right font-mono font-bold text-emerald-600">
                                        Rs. {{ number_format((float)$emp->basic_salary, 2) }}
                                    </td>
                                    <td class="py-2.5 px-4 text-center">
                                        @if($emp->is_active)
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-400">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Inactive
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-4 text-center">
                                        <form action="{{ route('salaries.employees.toggle-status', $emp->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="px-2 py-1 rounded text-[11px] font-medium border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                                            >
                                                {{ $emp->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-12 text-center text-slate-400">
                                        <i class="ri-team-line text-3xl mb-2 block opacity-40"></i>
                                        <span>No permanent employees added yet. Click "+ Add Staff Member" to add company employees.</span>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Disburse Salary Modal -->
        <div
            x-show="salaryModalOpen"
            x-transition
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            style="display: none;"
        >
            <div
                @click.away="salaryModalOpen = false"
                class="w-full max-w-lg bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden"
            >
                <div class="p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-accent-500/10 text-accent-500 flex items-center justify-center font-bold text-sm">
                            <i class="ri-money-dollar-circle-line"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 uppercase tracking-wider">Disburse Monthly Salary</h3>
                    </div>
                    <button @click="salaryModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                        <i class="ri-close-line text-lg"></i>
                    </button>
                </div>

                <form action="{{ route('salaries.payments.store') }}" method="POST" class="p-5 space-y-4">
                    @csrf

                    <!-- Employee Select -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Select Employee <span class="text-rose-500">*</span>
                        </label>
                        <select
                            name="employee_id"
                            required
                            @change="onEmployeeSelect($event.target.value)"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                            <option value="">-- Choose Employee --</option>
                            @foreach($activeEmployees as $emp)
                                <option value="{{ $emp->id }}">
                                    {{ $emp->name }} ({{ $emp->designation }} • Basic: Rs. {{ number_format((float)$emp->basic_salary, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <!-- Month Year -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Salary Month <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="month"
                                name="month_year"
                                value="{{ date('Y-m') }}"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono font-bold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                        </div>

                        <!-- Payment Date -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Payment Date <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="date"
                                name="payment_date"
                                value="{{ date('Y-m-d') }}"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                        </div>
                    </div>

                    <!-- Payment Source Account -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Disbursement Source Account <span class="text-rose-500">*</span>
                        </label>
                        <select
                            name="payment_account_id"
                            required
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 font-mono"
                        >
                            @foreach($paymentAccounts as $pa)
                                <option value="{{ $pa->id }}">
                                    [{{ $pa->code }}] {{ $pa->name }} (Bal: Rs. {{ number_format((float)$pa->current_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Salary Breakdown: Basic, Allowances, Deductions -->
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Basic Pay (Rs.) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="basic_salary"
                                x-model.number="basicSalary"
                                required
                                class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono font-bold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-emerald-600 dark:text-emerald-400 mb-1.5">
                                Bonus / Allowance
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="allowances"
                                x-model.number="allowances"
                                placeholder="0.00"
                                class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono text-emerald-600 focus:outline-none focus:border-accent-500"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-rose-500 mb-1.5">
                                Deductions / Adv
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="deductions"
                                x-model.number="deductions"
                                placeholder="0.00"
                                class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono text-rose-500 focus:outline-none focus:border-accent-500"
                            >
                        </div>
                    </div>

                    <!-- Calculated Net Salary Box -->
                    <div class="p-3 rounded-xl bg-accent-500/10 border border-accent-500/20 flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-300 uppercase">Net Disbursed Salary:</span>
                        <span class="text-base font-extrabold font-mono text-accent-600 dark:text-accent-400">
                            Rs. <span x-text="netSalary.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Payment Method <span class="text-rose-500">*</span>
                            </label>
                            <select
                                name="payment_method"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                                <option value="Cash">Cash</option>
                                <option value="Bank Transfer">Bank Transfer / Online</option>
                                <option value="Cheque">Cheque</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Ref # / Cheque #
                            </label>
                            <input
                                type="text"
                                name="reference_no"
                                placeholder="e.g. SLIP-102"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="salaryModalOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-bold text-xs shadow-xs transition-colors flex items-center gap-1.5"
                        >
                            <i class="ri-check-line"></i>
                            <span>Disburse & Record</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Add Employee Modal -->
        <div
            x-show="employeeModalOpen"
            x-transition
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            style="display: none;"
        >
            <div
                @click.away="employeeModalOpen = false"
                class="w-full max-w-lg bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden"
            >
                <div class="p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-accent-500/10 text-accent-500 flex items-center justify-center font-bold text-sm">
                            <i class="ri-user-add-line"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 uppercase tracking-wider">Add Permanent Staff Member</h3>
                    </div>
                    <button @click="employeeModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                        <i class="ri-close-line text-lg"></i>
                    </button>
                </div>

                <form action="{{ route('salaries.employees.store') }}" method="POST" class="p-5 space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Full Name <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="name"
                            required
                            placeholder="e.g. Muhammad Asif"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Designation <span class="text-rose-500">*</span>
                            </label>
                            <input
                                list="designationsList"
                                name="designation"
                                required
                                placeholder="Select or type..."
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                            <datalist id="designationsList">
                                <option value="Manager"></option>
                                <option value="Accountant"></option>
                                <option value="Gate Clerk"></option>
                                <option value="Billing Operator"></option>
                                <option value="Social Media Marketer"></option>
                                <option value="Office Boy"></option>
                            </datalist>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Basic Monthly Pay (Rs.) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="basic_salary"
                                required
                                placeholder="e.g. 35000"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono font-bold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Phone Number
                            </label>
                            <input
                                type="text"
                                name="phone"
                                placeholder="0300-1234567"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                CNIC Number
                            </label>
                            <input
                                type="text"
                                name="cnic"
                                placeholder="34601-1234567-1"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Joining Date
                        </label>
                        <input
                            type="date"
                            name="joining_date"
                            value="{{ date('Y-m-d') }}"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="employeeModalOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-bold text-xs shadow-xs transition-colors flex items-center gap-1.5"
                        >
                            <i class="ri-check-line"></i>
                            <span>Save Staff Member</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.dashboard>
