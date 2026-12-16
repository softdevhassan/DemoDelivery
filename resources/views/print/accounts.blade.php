@php
    $settings = \App\Services\SettingService::all();
    $companyLogo = \App\Services\SettingService::get('company_logo');
    $brandName = $settings['brand_name'] ?? 'Demo Delivery Logistics Co.';
    $officeAddress = $settings['office_address'] ?? 'Main Delivery Hub, Stadium Road near NADRA Office, Gujranwala';
    $localPhone = $settings['local_phone'] ?? '0300-0000000, 0322-0000000';
    $ceoName = $settings['ceo_name'] ?? 'Demo Administrator';
    $coOwnerName = $settings['co_owner_name'] ?? 'Demo Operations';
    $pageTitle = 'Chart of Accounts';

    $subTypeLabels = [
        'cash' => 'Cash in Hand / Petty Cash',
        'bank' => 'Bank Account / Wallet',
        'customer' => 'Customer / Party A/R',
        'vendor' => 'Vendor / Transporter A/P',
        'staff' => 'Staff Advance / Float',
        'capital' => "Capital & Owner's Equity",
        'direct_income' => 'Operating Freight Revenue',
        'direct_cost' => 'Direct Transport Cost',
        'operating_expense' => 'Operating & Admin Expense',
    ];

    $totalDebits = ($stats['total_assets'] ?? 0.0) + ($stats['total_expense'] ?? 0.0);
    $totalCredits = ($stats['total_liabilities'] ?? 0.0) + ($stats['total_equity'] ?? 0.0) + ($stats['total_revenue'] ?? 0.0);
    $trialBalanceDiff = abs($totalDebits - $totalCredits);
@endphp

<x-layouts.print :title="$pageTitle">
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        @media print {
            body {
                font-size: 11px !important;
                color: #000 !important;
                background: #fff !important;
            }
            .no-print {
                display: none !important;
            }
            .page-break-inside-avoid {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>

    <script>
        // When rendered inside the universal print modal popup iframe, hide redundant outer toolbar
        if (window.self !== window.top) {
            document.addEventListener('DOMContentLoaded', () => {
                const toolbar = document.querySelector('.no-print');
                if (toolbar) {
                    toolbar.style.display = 'none';
                }
            });
        }
    </script>

    <div class="text-slate-900 font-sans text-xs">
        <!-- Letterhead Header -->
        <div class="border-b-2 border-slate-900 pb-3 mb-4">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-3">
                    @if(!empty($companyLogo))
                        <img src="{{ asset('storage/' . $companyLogo) }}" alt="Logo" class="h-12 w-auto object-contain">
                    @endif
                    <div>
                        <h1 class="text-xl font-black uppercase tracking-tight text-slate-900 leading-tight">
                            {{ $brandName }}
                        </h1>
                        <p class="text-xs text-slate-600 font-medium mt-0.5">
                            {{ $officeAddress }} &bull; Contacts: {{ $localPhone }}
                        </p>
                        @if(!empty($ceoName) || !empty($coOwnerName))
                            <p class="text-[11px] text-slate-500 font-medium mt-0.5">
                                CEO: {{ $ceoName }} &bull; Co-Owner: {{ $coOwnerName }}
                            </p>
                        @endif
                    </div>
                </div>
                <div class="text-right shrink-0">
                    <div class="inline-block px-3 py-1 bg-slate-900 text-white text-xs font-bold uppercase tracking-wider rounded">
                        Chart of Accounts
                    </div>
                    <p class="text-xs text-slate-700 font-semibold mt-1.5">
                        Official Accounting Structure
                    </p>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Generated: {{ now()->format('d-M-Y h:i A') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Summary Statistics Cards -->
        <div class="grid grid-cols-6 gap-2.5 p-3 mb-4 rounded-xl border border-slate-300 bg-slate-50/80">
            <!-- Total Accounts -->
            <div class="border-r border-slate-200 pr-2 last:border-r-0">
                <span class="text-[9.5px] font-bold uppercase tracking-wider text-slate-500 block">
                    Total Accounts
                </span>
                <span class="text-base font-black text-slate-900 block mt-0.5">
                    {{ $stats['total_accounts'] ?? $accounts->count() }}
                </span>
                <span class="text-[9.5px] text-slate-500 font-medium block">
                    Master COA
                </span>
            </div>

            <!-- Assets -->
            <div class="border-r border-slate-200 pr-2 last:border-r-0">
                <span class="text-[9.5px] font-bold uppercase tracking-wider text-emerald-700 block">
                    Assets (1000s)
                </span>
                <span class="text-sm font-bold font-mono text-slate-900 block mt-0.5">
                    Rs. {{ number_format($stats['total_assets'] ?? 0, 2) }}
                </span>
                <span class="text-[9.5px] text-slate-500 font-medium block">
                    {{ $stats['count_assets'] ?? 0 }} Accounts &bull; Dr
                </span>
            </div>

            <!-- Liabilities -->
            <div class="border-r border-slate-200 pr-2 last:border-r-0">
                <span class="text-[9.5px] font-bold uppercase tracking-wider text-rose-700 block">
                    Liabilities (2000s)
                </span>
                <span class="text-sm font-bold font-mono text-slate-900 block mt-0.5">
                    Rs. {{ number_format($stats['total_liabilities'] ?? 0, 2) }}
                </span>
                <span class="text-[9.5px] text-slate-500 font-medium block">
                    {{ $stats['count_liabilities'] ?? 0 }} Accounts &bull; Cr
                </span>
            </div>

            <!-- Equity -->
            <div class="border-r border-slate-200 pr-2 last:border-r-0">
                <span class="text-[9.5px] font-bold uppercase tracking-wider text-purple-700 block">
                    Equity (3000s)
                </span>
                <span class="text-sm font-bold font-mono text-slate-900 block mt-0.5">
                    Rs. {{ number_format($stats['total_equity'] ?? 0, 2) }}
                </span>
                <span class="text-[9.5px] text-slate-500 font-medium block">
                    {{ $stats['count_equity'] ?? 0 }} Accounts &bull; Cr
                </span>
            </div>

            <!-- Revenue -->
            <div class="border-r border-slate-200 pr-2 last:border-r-0">
                <span class="text-[9.5px] font-bold uppercase tracking-wider text-blue-700 block">
                    Revenue (4000s)
                </span>
                <span class="text-sm font-bold font-mono text-slate-900 block mt-0.5">
                    Rs. {{ number_format($stats['total_revenue'] ?? 0, 2) }}
                </span>
                <span class="text-[9.5px] text-slate-500 font-medium block">
                    {{ $stats['count_revenue'] ?? 0 }} Accounts &bull; Cr
                </span>
            </div>

            <!-- Expenses -->
            <div>
                <span class="text-[9.5px] font-bold uppercase tracking-wider text-amber-700 block">
                    Expenses (5000s)
                </span>
                <span class="text-sm font-bold font-mono text-slate-900 block mt-0.5">
                    Rs. {{ number_format($stats['total_expense'] ?? 0, 2) }}
                </span>
                <span class="text-[9.5px] text-slate-500 font-medium block">
                    {{ $stats['count_expense'] ?? 0 }} Accounts &bull; Dr
                </span>
            </div>
        </div>

        <!-- Grouped Categories Tables -->
        <div class="space-y-4">
            @foreach($categories as $catKey => $cat)
                @php
                    $catAccounts = $grouped->get($catKey, collect());
                    $catTotal = (float) $catAccounts->sum('current_balance');
                    $isDebit = in_array($catKey, ['asset', 'expense'], true);
                @endphp

                <div class="border border-slate-300 rounded-lg overflow-hidden page-break-inside-avoid">
                    <!-- Category Header Banner -->
                    <div class="bg-slate-100 px-3 py-2 border-b border-slate-300 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-900 text-white">
                                {{ $cat['code_range'] }}
                            </span>
                            <span class="text-sm font-bold uppercase tracking-tight text-slate-900">
                                {{ $cat['title'] }}
                            </span>
                            <span class="text-[10px] text-slate-500 font-medium">
                                ({{ $cat['description'] ?? '' }})
                            </span>
                        </div>
                        <div class="text-right flex items-center gap-3">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600">
                                Normal Balance: <strong class="text-slate-900">{{ $cat['normal'] }}</strong>
                            </span>
                            <span class="text-xs font-bold text-slate-700 bg-white px-2 py-0.5 rounded border border-slate-200">
                                {{ $catAccounts->count() }} {{ \Illuminate\Support\Str::plural('Account', $catAccounts->count()) }}
                            </span>
                        </div>
                    </div>

                    <!-- Accounts Table -->
                    <table class="w-full border-collapse text-left text-[11px]">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase font-bold text-[9.5px] tracking-wider">
                                <th class="py-1.5 px-3 border-r border-slate-200 whitespace-nowrap w-24">Code</th>
                                <th class="py-1.5 px-3 border-r border-slate-200">Account Title</th>
                                <th class="py-1.5 px-3 border-r border-slate-200 whitespace-nowrap w-48">Sub-Ledger / Type</th>
                                <th class="py-1.5 px-3 border-r border-slate-200 text-center whitespace-nowrap w-24">Status</th>
                                <th class="py-1.5 px-3 text-right whitespace-nowrap w-36">Current Balance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($catAccounts as $account)
                                @php
                                    $bal = (float) $account->current_balance;
                                    $balSign = $bal < 0 ? ($isDebit ? 'Cr' : 'Dr') : ($isDebit ? 'Dr' : 'Cr');
                                @endphp
                                <tr class="hover:bg-slate-50/50">
                                    <td class="py-1.5 px-3 border-r border-slate-200 font-mono font-bold text-[10.5px] text-slate-900 whitespace-nowrap">
                                        {{ $account->code }}
                                    </td>
                                    <td class="py-1.5 px-3 border-r border-slate-200">
                                        <div class="font-semibold text-slate-900">{{ $account->name }}</div>
                                        @if(!empty($account->notes))
                                            <div class="text-[9.5px] text-slate-500 italic">{{ $account->notes }}</div>
                                        @endif
                                    </td>
                                    <td class="py-1.5 px-3 border-r border-slate-200 text-slate-700 text-[10.5px]">
                                        {{ $subTypeLabels[$account->sub_type] ?? ucwords(str_replace('_', ' ', $account->sub_type)) }}
                                    </td>
                                    <td class="py-1.5 px-3 border-r border-slate-200 text-center whitespace-nowrap">
                                        @if($account->is_active)
                                            <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-bold uppercase bg-emerald-100 text-emerald-800">
                                                Active
                                            </span>
                                        @else
                                            <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-bold uppercase bg-rose-100 text-rose-800">
                                                Inactive
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-1.5 px-3 text-right font-mono font-bold whitespace-nowrap {{ abs($bal) > 0 ? 'text-slate-900' : 'text-slate-400' }}">
                                        Rs. {{ number_format(abs($bal), 2) }}
                                        <span class="text-[9.5px] font-semibold text-slate-500 ml-0.5">{{ $balSign }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-3 px-3 text-center text-slate-400 italic">
                                        No {{ strtolower($cat['title']) }} accounts defined.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            @php
                                $subtotalSign = $catTotal < 0 ? ($isDebit ? 'Cr' : 'Dr') : ($isDebit ? 'Dr' : 'Cr');
                            @endphp
                            <tr class="bg-slate-100/90 font-bold border-t border-slate-300">
                                <td colspan="4" class="py-2 px-3 border-r border-slate-200 text-right uppercase tracking-wider text-[10px] text-slate-700">
                                    Subtotal &mdash; {{ $cat['title'] }} ({{ $catAccounts->count() }} accounts):
                                </td>
                                <td class="py-2 px-3 text-right font-mono font-extrabold text-slate-900 whitespace-nowrap">
                                    Rs. {{ number_format(abs($catTotal), 2) }}
                                    <span class="text-[10px] font-bold text-slate-600 ml-0.5">{{ $subtotalSign }}</span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endforeach
        </div>

        <!-- Grand Totals & Accounting Integrity Statement -->
        <div class="mt-4 p-3.5 rounded-xl border-2 border-slate-900 bg-slate-50 page-break-inside-avoid">
            <div class="flex items-center justify-between border-b border-slate-300 pb-2 mb-2">
                <span class="text-xs font-black uppercase tracking-wider text-slate-900">
                    Grand Totals & Trial Balance Integrity
                </span>
                <div class="text-xs font-mono font-bold">
                    @if($trialBalanceDiff < 0.01)
                        <span class="inline-flex items-center gap-1 text-emerald-700 bg-emerald-50 border border-emerald-300 px-2.5 py-0.5 rounded font-bold">
                            &check; Double-Entry Balanced (Dr = Cr)
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 text-rose-700 bg-rose-50 border border-rose-300 px-2.5 py-0.5 rounded font-bold">
                            &times; Variance: Rs. {{ number_format($trialBalanceDiff, 2) }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 text-xs font-mono">
                <!-- Debit Total -->
                <div class="flex items-center justify-between p-2 rounded bg-white border border-slate-200">
                    <span class="font-sans font-bold text-slate-700 text-[11px] uppercase tracking-wide">
                        Total Debits (Assets + Expenses)
                    </span>
                    <span class="font-extrabold text-slate-900 text-sm">
                        Rs. {{ number_format($totalDebits, 2) }} Dr
                    </span>
                </div>

                <!-- Credit Total -->
                <div class="flex items-center justify-between p-2 rounded bg-white border border-slate-200">
                    <span class="font-sans font-bold text-slate-700 text-[11px] uppercase tracking-wide">
                        Total Credits (Liabilities + Equity + Revenue)
                    </span>
                    <span class="font-extrabold text-slate-900 text-sm">
                        Rs. {{ number_format($totalCredits, 2) }} Cr
                    </span>
                </div>
            </div>
        </div>

        <!-- Footer Notes & Signatures -->
        <div class="mt-8 pt-4 border-t border-slate-300 flex items-end justify-between page-break-inside-avoid text-[10px] text-slate-600">
            <div>
                <p class="font-medium text-slate-700">Official Computer-Generated Chart of Accounts Statement.</p>
                <p class="mt-0.5 text-slate-500">Printed by: {{ auth()->user()->name ?? 'System Administrator' }} on {{ now()->format('d-M-Y \a\t h:i A') }}</p>
            </div>
            <div class="flex items-center gap-12">
                <div class="text-center">
                    <div class="w-32 border-b border-slate-400 mb-1"></div>
                    <span class="font-semibold uppercase tracking-wider text-[9px] text-slate-500">Prepared By</span>
                </div>
                <div class="text-center">
                    <div class="w-32 border-b border-slate-400 mb-1"></div>
                    <span class="font-semibold uppercase tracking-wider text-[9px] text-slate-500">Chief Accountant</span>
                </div>
                <div class="text-center">
                    <div class="w-32 border-b border-slate-400 mb-1"></div>
                    <span class="font-semibold uppercase tracking-wider text-[9px] text-slate-500">Managing Director</span>
                </div>
            </div>
        </div>
    </div>
</x-layouts.print>
