@php
    $settings = \App\Services\SettingService::all();
    $companyLogo = \App\Services\SettingService::get('company_logo');
    $brandName = $settings['brand_name'] ?? 'Demo Delivery Logistics Co.';
    $officeAddress = $settings['office_address'] ?? 'Main Delivery Hub, Stadium Road near NADRA Office, Gujranwala';
    $localPhone = $settings['local_phone'] ?? '0300-0000000, 0322-0000000';
    $ceoName = $settings['ceo_name'] ?? 'Demo Administrator';
    $coOwnerName = $settings['co_owner_name'] ?? 'Demo Operations';
    $isNetProfit = ($statement['net_profit'] ?? 0) >= 0;
    $isGrossProfit = ($statement['gross_profit'] ?? 0) >= 0;
@endphp

<x-layouts.print title="Profit & Loss Statement (Income Statement)">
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
                        Profit &amp; Loss Statement
                    </div>
                    <p class="text-xs text-slate-700 font-semibold mt-1.5">
                        Period: {{ date('d-M-Y', strtotime($fromDate)) }} &ndash; {{ date('d-M-Y', strtotime($toDate)) }}
                    </p>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Generated: {{ now()->format('d-M-Y h:i A') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Summary KPI Cards -->
        <div class="grid grid-cols-4 gap-3 p-3.5 mb-4 rounded-xl border border-slate-300 bg-slate-50/80">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">
                    Operating Revenues
                </span>
                <span class="text-sm font-bold font-mono text-emerald-800 block mt-0.5">
                    Rs. {{ number_format($statement['total_revenue'], 2) }}
                </span>
                <span class="text-[10px] text-slate-500 font-medium block">
                    Cargo Freight &amp; Charges
                </span>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">
                    Direct Transport Costs
                </span>
                <span class="text-sm font-bold font-mono text-rose-800 block mt-0.5">
                    Rs. {{ number_format($statement['total_direct_cost'], 2) }}
                </span>
                <span class="text-[10px] text-slate-500 font-medium block">
                    Transporter &amp; Trip Freight
                </span>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">
                    Gross Operating Profit
                </span>
                <span class="text-sm font-bold font-mono {{ $isGrossProfit ? 'text-blue-800' : 'text-rose-800' }} block mt-0.5">
                    Rs. {{ number_format($statement['gross_profit'], 2) }}
                </span>
                <span class="text-[10px] text-slate-500 font-medium block">
                    Margin: {{ $statement['gross_margin_percentage'] }}%
                </span>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">
                    Net Operating Result
                </span>
                <span class="text-sm font-extrabold font-mono {{ $isNetProfit ? 'text-emerald-700' : 'text-rose-700' }} block mt-0.5">
                    Rs. {{ number_format($statement['net_profit'], 2) }}
                </span>
                <span class="text-[10px] font-bold uppercase tracking-wider {{ $isNetProfit ? 'text-emerald-700' : 'text-rose-700' }} block">
                    {{ $isNetProfit ? 'Net Operating Profit' : 'Net Operating Loss' }}
                </span>
            </div>
        </div>

        <!-- Profit & Loss Detailed Table -->
        <div class="border border-slate-300 rounded overflow-hidden">
            <table class="w-full border-collapse text-left text-[11px]">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-300 text-slate-700 uppercase font-bold text-[10px] tracking-wider">
                        <th class="py-2 px-3 border-r border-slate-300 whitespace-nowrap w-24">Account Code</th>
                        <th class="py-2 px-3 border-r border-slate-300">Particulars / Account Title</th>
                        <th class="py-2 px-3 text-right whitespace-nowrap w-36">Amount (Rs)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">

                    <!-- ========================================== -->
                    <!-- 1. OPERATING REVENUES (4000 series)        -->
                    <!-- ========================================== -->
                    <tr class="bg-slate-200/90 font-bold text-[10.5px] uppercase tracking-wider text-slate-900 page-break-inside-avoid">
                        <td colspan="2" class="py-2 px-3 border-r border-slate-300">
                            1. Operating Revenues (4000 Series) &mdash; Freight, Commissions &amp; Other Income
                        </td>
                        <td class="py-2 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                            Rs. {{ number_format($statement['total_revenue'], 2) }}
                        </td>
                    </tr>

                    @forelse($statement['revenues'] as $rev)
                        <tr class="page-break-inside-avoid hover:bg-slate-50/50">
                            <td class="py-1.5 px-3 border-r border-slate-200 font-mono font-bold text-slate-900 whitespace-nowrap">
                                {{ $rev['code'] }}
                            </td>
                            <td class="py-1.5 px-3 border-r border-slate-200 font-medium text-slate-800">
                                {{ $rev['name'] }}
                            </td>
                            <td class="py-1.5 px-3 text-right font-mono font-medium text-slate-900 whitespace-nowrap">
                                {{ number_format($rev['amount'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr class="page-break-inside-avoid">
                            <td colspan="3" class="py-2 px-3 text-center text-slate-400 italic">
                                No operating revenue transactions recorded in this period.
                            </td>
                        </tr>
                    @endforelse

                    <tr class="bg-slate-50 font-bold border-b border-slate-300 page-break-inside-avoid text-[10.5px]">
                        <td colspan="2" class="py-1.5 px-3 border-r border-slate-300 text-right uppercase tracking-wider text-slate-700">
                            Total Operating Revenues (A):
                        </td>
                        <td class="py-1.5 px-3 text-right font-mono font-extrabold text-slate-900 whitespace-nowrap">
                            Rs. {{ number_format($statement['total_revenue'], 2) }}
                        </td>
                    </tr>

                    <!-- ========================================== -->
                    <!-- 2. DIRECT OPERATING COSTS (5010 series)    -->
                    <!-- ========================================== -->
                    <tr class="bg-slate-200/90 font-bold text-[10.5px] uppercase tracking-wider text-slate-900 page-break-inside-avoid">
                        <td colspan="2" class="py-2 px-3 border-r border-slate-300">
                            2. Direct Operating Costs (5010 Series) &mdash; Transporter Freight &amp; Vehicle Trip Cost
                        </td>
                        <td class="py-2 px-3 text-right font-mono font-bold text-rose-800 whitespace-nowrap">
                            Rs. {{ number_format($statement['total_direct_cost'], 2) }}
                        </td>
                    </tr>

                    @forelse($statement['direct_costs'] as $cost)
                        <tr class="page-break-inside-avoid hover:bg-slate-50/50">
                            <td class="py-1.5 px-3 border-r border-slate-200 font-mono font-bold text-slate-900 whitespace-nowrap">
                                {{ $cost['code'] }}
                            </td>
                            <td class="py-1.5 px-3 border-r border-slate-200 font-medium text-slate-800">
                                {{ $cost['name'] }}
                            </td>
                            <td class="py-1.5 px-3 text-right font-mono font-medium text-slate-900 whitespace-nowrap">
                                {{ number_format($cost['amount'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr class="page-break-inside-avoid">
                            <td colspan="3" class="py-2 px-3 text-center text-slate-400 italic">
                                No direct operating costs recorded in this period.
                            </td>
                        </tr>
                    @endforelse

                    <tr class="bg-slate-50 font-bold border-b border-slate-300 page-break-inside-avoid text-[10.5px]">
                        <td colspan="2" class="py-1.5 px-3 border-r border-slate-300 text-right uppercase tracking-wider text-slate-700">
                            Total Direct Operating Costs (B):
                        </td>
                        <td class="py-1.5 px-3 text-right font-mono font-extrabold text-rose-800 whitespace-nowrap">
                            Rs. {{ number_format($statement['total_direct_cost'], 2) }}
                        </td>
                    </tr>

                    <!-- ========================================== -->
                    <!-- GROSS OPERATING PROFIT                     -->
                    <!-- ========================================== -->
                    <tr class="bg-blue-50/80 font-black border-y-2 border-slate-400 page-break-inside-avoid text-xs">
                        <td colspan="2" class="py-2 px-3 border-r border-slate-300 uppercase tracking-wider text-slate-900">
                            Gross Operating Profit (C = A &minus; B) &mdash; Margin: {{ $statement['gross_margin_percentage'] }}%
                        </td>
                        <td class="py-2 px-3 text-right font-mono font-black {{ $isGrossProfit ? 'text-blue-900' : 'text-rose-900' }} whitespace-nowrap">
                            Rs. {{ number_format($statement['gross_profit'], 2) }}
                        </td>
                    </tr>

                    <!-- ========================================== -->
                    <!-- 3. ADMINISTRATIVE & GENERAL EXPENSES       -->
                    <!-- ========================================== -->
                    <tr class="bg-slate-200/90 font-bold text-[10.5px] uppercase tracking-wider text-slate-900 page-break-inside-avoid">
                        <td colspan="2" class="py-2 px-3 border-r border-slate-300">
                            3. Administrative &amp; General Expenses (5020+ Series) &mdash; Salaries, Rent, Utilities &amp; Office
                        </td>
                        <td class="py-2 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                            Rs. {{ number_format($statement['total_operating_expense'], 2) }}
                        </td>
                    </tr>

                    @forelse($statement['operating_expenses'] as $exp)
                        <tr class="page-break-inside-avoid hover:bg-slate-50/50">
                            <td class="py-1.5 px-3 border-r border-slate-200 font-mono font-bold text-slate-900 whitespace-nowrap">
                                {{ $exp['code'] }}
                            </td>
                            <td class="py-1.5 px-3 border-r border-slate-200 font-medium text-slate-800">
                                {{ $exp['name'] }}
                            </td>
                            <td class="py-1.5 px-3 text-right font-mono font-medium text-slate-900 whitespace-nowrap">
                                {{ number_format($exp['amount'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr class="page-break-inside-avoid">
                            <td colspan="3" class="py-2 px-3 text-center text-slate-400 italic">
                                No administrative expenses recorded in this period.
                            </td>
                        </tr>
                    @endforelse

                    <tr class="bg-slate-50 font-bold border-b border-slate-300 page-break-inside-avoid text-[10.5px]">
                        <td colspan="2" class="py-1.5 px-3 border-r border-slate-300 text-right uppercase tracking-wider text-slate-700">
                            Total Administrative &amp; General Expenses (D):
                        </td>
                        <td class="py-1.5 px-3 text-right font-mono font-extrabold text-slate-900 whitespace-nowrap">
                            Rs. {{ number_format($statement['total_operating_expense'], 2) }}
                        </td>
                    </tr>

                    <!-- ========================================== -->
                    <!-- NET OPERATING PROFIT / (LOSS)              -->
                    <!-- ========================================== -->
                    <tr class="page-break-inside-avoid border-t-2 border-slate-900 {{ $isNetProfit ? 'bg-emerald-100/90 text-emerald-950' : 'bg-rose-100/90 text-rose-950' }}">
                        <td colspan="2" class="py-2.5 px-3 border-r border-slate-300 uppercase tracking-wider font-black text-xs">
                            {{ $isNetProfit ? 'Net Operating Profit for the Period (E = C &minus; D)' : 'Net Operating Loss for the Period (E = C &minus; D)' }}
                        </td>
                        <td class="py-2.5 px-3 text-right font-mono font-black text-sm whitespace-nowrap {{ $isNetProfit ? 'text-emerald-900' : 'text-rose-900' }}">
                            Rs. {{ number_format($statement['net_profit'], 2) }}
                        </td>
                    </tr>

                </tbody>
            </table>
        </div>

        <!-- Footer Notes & Signatures -->
        <div class="mt-8 pt-4 border-t border-slate-300 flex items-end justify-between page-break-inside-avoid text-[10px] text-slate-600">
            <div>
                <p>This is a computer-generated official profit &amp; loss statement for the specified period.</p>
                <p class="font-medium mt-0.5">Printed by: {{ auth()->user()->name ?? 'System User' }} on {{ now()->format('d-M-Y \a\t h:i A') }}</p>
            </div>
            <div class="flex items-center gap-12">
                <div class="text-center">
                    <div class="w-32 border-b border-slate-400 mb-1"></div>
                    <span class="font-semibold uppercase tracking-wider text-[9px] text-slate-500">Accountant</span>
                </div>
                <div class="text-center">
                    <div class="w-32 border-b border-slate-400 mb-1"></div>
                    <span class="font-semibold uppercase tracking-wider text-[9px] text-slate-500">Managing Partner</span>
                </div>
            </div>
        </div>
    </div>
</x-layouts.print>
