@php
    $settings = \App\Services\SettingService::all();
    $companyLogo = \App\Services\SettingService::get('company_logo');
    $brandName = $settings['brand_name'] ?? 'Demo Delivery Logistics Co.';
    $officeAddress = $settings['office_address'] ?? 'Main Delivery Hub, Stadium Road near NADRA Office, Gujranwala';
    $localPhone = $settings['local_phone'] ?? '0300-0000000, 0322-0000000';
    $ceoName = $settings['ceo_name'] ?? 'Demo Administrator';
    $coOwnerName = $settings['co_owner_name'] ?? 'Demo Operations';
    $isComparative = ($trialBalance['mode'] ?? 'simple') === 'comparative' && !empty($fromDate);
@endphp

<x-layouts.print title="Trial Balance Statement">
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
                        Trial Balance Statement
                    </div>
                    <p class="text-xs text-slate-700 font-semibold mt-1.5">
                        As of: {{ date('d-M-Y', strtotime($asOfDate)) }}
                    </p>
                    @if($isComparative)
                        <p class="text-[11px] text-slate-600 font-medium">
                            Period: {{ date('d-M-Y', strtotime($fromDate)) }} &ndash; {{ date('d-M-Y', strtotime($asOfDate)) }}
                        </p>
                    @endif
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Generated: {{ now()->format('d-M-Y h:i A') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Summary & Balancing Status Card -->
        <div class="grid grid-cols-4 gap-3 p-3.5 mb-4 rounded-xl border border-slate-300 bg-slate-50/80">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">
                    Balancing Status
                </span>
                <div class="flex items-center gap-1.5 mt-0.5">
                    @if($trialBalance['is_balanced'])
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300">
                            &check; PERFECTLY BALANCED
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-extrabold bg-rose-100 text-rose-800 border border-rose-300">
                            &excl; OUT OF BALANCE
                        </span>
                    @endif
                </div>
                <span class="text-[10px] text-slate-500 font-medium block mt-0.5">
                    Difference: Rs. {{ number_format($trialBalance['difference'], 2) }}
                </span>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">
                    Total Debits (Dr)
                </span>
                <span class="text-sm font-bold font-mono text-emerald-800 block mt-0.5">
                    Rs. {{ number_format($trialBalance['total_debit'], 2) }}
                </span>
                <span class="text-[10px] text-slate-500 font-medium block">
                    All Active Debit Heads
                </span>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">
                    Total Credits (Cr)
                </span>
                <span class="text-sm font-bold font-mono text-rose-800 block mt-0.5">
                    Rs. {{ number_format($trialBalance['total_credit'], 2) }}
                </span>
                <span class="text-[10px] text-slate-500 font-medium block">
                    All Active Credit Heads
                </span>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">
                    Report Parameters
                </span>
                <span class="text-xs font-bold text-slate-800 block mt-0.5">
                    {{ $isComparative ? 'Comparative Trial Balance' : 'Standard Trial Balance' }}
                </span>
                <span class="text-[10px] text-slate-500 font-medium block">
                    Double-Entry Math Verification
                </span>
            </div>
        </div>

        <!-- Trial Balance Accounts Table -->
        <table class="w-full border-collapse border border-slate-300 text-left text-[11px]">
            <thead>
                <tr class="bg-slate-100 border-b border-slate-300 text-slate-700 uppercase font-bold text-[10px] tracking-wider">
                    <th class="py-2 px-2.5 border-r border-slate-300 whitespace-nowrap w-20">Code</th>
                    <th class="py-2 px-2.5 border-r border-slate-300">Account Name</th>
                    <th class="py-2 px-2.5 border-r border-slate-300 whitespace-nowrap w-32">Category</th>
                    @if($isComparative)
                        <th class="py-2 px-2.5 border-r border-slate-300 text-right whitespace-nowrap w-24">Opening (Rs)</th>
                        <th class="py-2 px-2.5 border-r border-slate-300 text-right whitespace-nowrap w-24">Period Dr</th>
                        <th class="py-2 px-2.5 border-r border-slate-300 text-right whitespace-nowrap w-24">Period Cr</th>
                    @endif
                    <th class="py-2 px-2.5 border-r border-slate-300 text-right whitespace-nowrap w-28">Debit (Rs)</th>
                    <th class="py-2 px-2.5 text-right whitespace-nowrap w-28">Credit (Rs)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @php
                    $headTitles = [
                        'asset' => '1000 — Assets',
                        'liability' => '2000 — Liabilities',
                        'equity' => '3000 — Owner Equity & Capital',
                        'revenue' => '4000 — Revenue & Operating Income',
                        'expense' => '5000 — Operating & Direct Expenses',
                    ];
                    $colSpanTotal = $isComparative ? 8 : 5;
                    $colSpanPrefix = $isComparative ? 6 : 3;
                @endphp

                @foreach(['asset', 'liability', 'equity', 'revenue', 'expense'] as $typeKey)
                    @php
                        $headAccounts = $trialBalance['accounts'][$typeKey] ?? [];
                        $subDr = array_sum(array_column($headAccounts, 'debit'));
                        $subCr = array_sum(array_column($headAccounts, 'credit'));
                    @endphp

                    @if(count($headAccounts) > 0)
                        <!-- Group Header Row -->
                        <tr class="bg-slate-200/80 font-bold text-[10px] uppercase tracking-wider text-slate-800 page-break-inside-avoid">
                            <td colspan="{{ $colSpanTotal }}" class="py-1.5 px-2.5 border-y border-slate-300">
                                {{ $headTitles[$typeKey] }}
                            </td>
                        </tr>

                        @foreach($headAccounts as $acc)
                            <tr class="page-break-inside-avoid hover:bg-slate-50/50">
                                <td class="py-1.5 px-2.5 border-r border-slate-200 font-mono font-bold text-slate-900 whitespace-nowrap">
                                    {{ $acc['code'] }}
                                </td>
                                <td class="py-1.5 px-2.5 border-r border-slate-200 font-medium text-slate-800">
                                    {{ $acc['name'] }}
                                </td>
                                <td class="py-1.5 px-2.5 border-r border-slate-200 text-slate-600 capitalize whitespace-nowrap">
                                    {{ str_replace('_', ' ', $acc['sub_type'] ?? $acc['type']) }}
                                </td>

                                @if($isComparative)
                                    <td class="py-1.5 px-2.5 border-r border-slate-200 text-right font-mono text-slate-600 whitespace-nowrap">
                                        {{ number_format($acc['opening_balance'] ?? 0, 2) }}
                                    </td>
                                    <td class="py-1.5 px-2.5 border-r border-slate-200 text-right font-mono text-slate-700 whitespace-nowrap">
                                        {{ ($acc['period_debit'] ?? 0) > 0 ? number_format($acc['period_debit'], 2) : '—' }}
                                    </td>
                                    <td class="py-1.5 px-2.5 border-r border-slate-200 text-right font-mono text-slate-700 whitespace-nowrap">
                                        {{ ($acc['period_credit'] ?? 0) > 0 ? number_format($acc['period_credit'], 2) : '—' }}
                                    </td>
                                @endif

                                <td class="py-1.5 px-2.5 border-r border-slate-200 text-right font-mono whitespace-nowrap {{ ($acc['debit'] ?? 0) > 0 ? 'font-bold text-slate-900' : 'text-slate-400' }}">
                                    {{ ($acc['debit'] ?? 0) > 0 ? number_format($acc['debit'], 2) : '—' }}
                                </td>
                                <td class="py-1.5 px-2.5 text-right font-mono whitespace-nowrap {{ ($acc['credit'] ?? 0) > 0 ? 'font-bold text-slate-900' : 'text-slate-400' }}">
                                    {{ ($acc['credit'] ?? 0) > 0 ? number_format($acc['credit'], 2) : '—' }}
                                </td>
                            </tr>
                        @endforeach

                        <!-- Subtotal Row -->
                        <tr class="bg-slate-50 font-semibold border-b border-slate-300 page-break-inside-avoid text-[10px]">
                            <td colspan="{{ $colSpanPrefix }}" class="py-1.5 px-2.5 border-r border-slate-300 text-right uppercase tracking-wider text-slate-600">
                                Subtotal {{ ucfirst($typeKey) }}:
                            </td>
                            <td class="py-1.5 px-2.5 border-r border-slate-300 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                {{ $subDr > 0 ? number_format($subDr, 2) : '0.00' }}
                            </td>
                            <td class="py-1.5 px-2.5 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                {{ $subCr > 0 ? number_format($subCr, 2) : '0.00' }}
                            </td>
                        </tr>
                    @endif
                @endforeach

                <!-- Grand Total Row -->
                <tr class="bg-slate-100 font-extrabold border-t-2 border-slate-400 page-break-inside-avoid">
                    <td colspan="{{ $colSpanPrefix }}" class="py-2 px-2.5 border-r border-slate-300 text-right uppercase tracking-wider text-[11px] text-slate-900">
                        Grand Total:
                    </td>
                    <td class="py-2 px-2.5 border-r border-slate-300 text-right font-mono font-extrabold text-slate-900 whitespace-nowrap text-xs">
                        Rs. {{ number_format($trialBalance['total_debit'], 2) }}
                    </td>
                    <td class="py-2 px-2.5 text-right font-mono font-extrabold text-slate-900 whitespace-nowrap text-xs">
                        Rs. {{ number_format($trialBalance['total_credit'], 2) }}
                    </td>
                </tr>

                <!-- Difference / Balancing Row -->
                <tr class="page-break-inside-avoid {{ $trialBalance['is_balanced'] ? 'bg-emerald-50/70 text-emerald-900' : 'bg-rose-50/70 text-rose-900' }}">
                    <td colspan="{{ $colSpanPrefix }}" class="py-2 px-2.5 border-r border-slate-300 text-right uppercase tracking-wider font-bold text-[10px]">
                        Balancing Difference:
                    </td>
                    <td colspan="2" class="py-2 px-2.5 text-right font-mono font-extrabold text-xs">
                        @if($trialBalance['is_balanced'])
                            <span class="text-emerald-700">Rs. 0.00 &mdash; (PERFECTLY BALANCED)</span>
                        @else
                            <span class="text-rose-700">Rs. {{ number_format($trialBalance['difference'], 2) }} &mdash; (UNBALANCED ERROR)</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Footer Notes & Signatures -->
        <div class="mt-8 pt-4 border-t border-slate-300 flex items-end justify-between page-break-inside-avoid text-[10px] text-slate-600">
            <div>
                <p>This is a computer-generated official trial balance statement verifying double-entry arithmetic balance.</p>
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
