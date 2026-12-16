@php
    $settings = \App\Services\SettingService::all();
    $companyLogo = \App\Services\SettingService::get('company_logo');
    $brandName = $settings['brand_name'] ?? 'Demo Delivery Logistics Co.';
    $officeAddress = $settings['office_address'] ?? 'Main Delivery Hub, Stadium Road near NADRA Office, Gujranwala';
    $localPhone = $settings['local_phone'] ?? '0300-0000000, 0322-0000000';
    $ceoName = $settings['ceo_name'] ?? 'Demo Administrator';
    $coOwnerName = $settings['co_owner_name'] ?? 'Demo Operations';
    $pageTitle = $selectedAccount ? $selectedAccount->code . ' - ' . $selectedAccount->name . ' Ledger' : 'General Ledger Statement';
    $printLines = array_reverse($ledgerData['lines'] ?? []);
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
                        {{ $selectedAccount ? 'Account Ledger' : 'General Ledger' }}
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

        <!-- Summary Card -->
        <div class="grid grid-cols-4 gap-3 p-3.5 mb-4 rounded-xl border border-slate-300 bg-slate-50/80">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">
                    {{ $selectedAccount ? 'Account Title' : 'Statement Scope' }}
                </span>
                <span class="text-sm font-extrabold text-slate-900 block mt-0.5 truncate">
                    {{ $selectedAccount ? $selectedAccount->code . ' — ' . $selectedAccount->name : 'All Accounts' }}
                </span>
                <span class="text-[10px] text-slate-500 font-medium block">
                    {{ $selectedAccount ? strtoupper($selectedAccount->type) . ' &bull; ' . $selectedAccount->sub_type : $accounts->count() . ' Active Chart Accounts' }}
                </span>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">
                    Opening Balance
                </span>
                <span class="text-sm font-bold font-mono text-slate-900 block mt-0.5">
                    Rs. {{ number_format($ledgerData['opening_balance'], 2) }}
                </span>
                <span class="text-[10px] text-slate-500 font-medium block">
                    Prior to {{ date('d-M-Y', strtotime($fromDate)) }}
                </span>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">
                    Total Debit & Credit
                </span>
                <div class="text-xs font-mono font-bold mt-0.5 leading-tight">
                    <span class="text-emerald-700">Dr: Rs. {{ number_format($ledgerData['total_debit'], 2) }}</span><br>
                    <span class="text-rose-700">Cr: Rs. {{ number_format($ledgerData['total_credit'], 2) }}</span>
                </div>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">
                    Closing Balance
                </span>
                <span class="text-sm font-extrabold font-mono text-slate-900 block mt-0.5">
                    @if($selectedAccount)
                        Rs. {{ number_format($ledgerData['closing_balance'], 2) }}
                    @else
                        {{ abs($ledgerData['total_debit'] - $ledgerData['total_credit']) < 0.01 ? 'Balanced (0.00)' : 'Diff: Rs. ' . number_format(abs($ledgerData['total_debit'] - $ledgerData['total_credit']), 2) }}
                    @endif
                </span>
                <span class="text-[10px] text-slate-500 font-medium block">
                    As of {{ date('d-M-Y', strtotime($toDate)) }}
                </span>
            </div>
        </div>

        <!-- Ledger Transactions Table -->
        <table class="w-full border-collapse border border-slate-300 text-left text-[11px]">
            <thead>
                <tr class="bg-slate-100 border-b border-slate-300 text-slate-700 uppercase font-bold text-[10px] tracking-wider">
                    <th class="py-2 px-2.5 border-r border-slate-300 whitespace-nowrap w-24">Date</th>
                    <th class="py-2 px-2.5 border-r border-slate-300 whitespace-nowrap w-20">Entry #</th>
                    <th class="py-2 px-2.5 border-r border-slate-300">Description</th>
                    <th class="py-2 px-2.5 border-r border-slate-300 w-36">Contra Account</th>
                    <th class="py-2 px-2.5 border-r border-slate-300 whitespace-nowrap w-24">Module/Type</th>
                    <th class="py-2 px-2.5 border-r border-slate-300 text-right whitespace-nowrap w-24">Debit (Dr)</th>
                    <th class="py-2 px-2.5 border-r border-slate-300 text-right whitespace-nowrap w-24">Credit (Cr)</th>
                    <th class="py-2 px-2.5 text-right whitespace-nowrap w-28">Running Balance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <!-- Opening Balance Row (for single account) -->
                @if($selectedAccount)
                    <tr class="bg-slate-50/60 font-semibold border-b border-slate-300">
                        <td class="py-1.5 px-2.5 border-r border-slate-300 font-mono text-[10.5px]">
                            {{ date('d-M-Y', strtotime($fromDate)) }}
                        </td>
                        <td class="py-1.5 px-2.5 border-r border-slate-300 text-center font-mono text-slate-400">&mdash;</td>
                        <td class="py-1.5 px-2.5 border-r border-slate-300 font-medium italic text-slate-700">
                            Opening Balance Brought Forward (Prior to {{ date('d-M-Y', strtotime($fromDate)) }})
                        </td>
                        <td class="py-1.5 px-2.5 border-r border-slate-300 text-slate-400">&mdash;</td>
                        <td class="py-1.5 px-2.5 border-r border-slate-300">
                            <span class="inline-block px-1.5 py-0.5 rounded text-[9.5px] font-bold bg-slate-200 text-slate-700 uppercase">
                                Opening
                            </span>
                        </td>
                        <td class="py-1.5 px-2.5 border-r border-slate-300 text-right font-mono text-slate-400">&mdash;</td>
                        <td class="py-1.5 px-2.5 border-r border-slate-300 text-right font-mono text-slate-400">&mdash;</td>
                        <td class="py-1.5 px-2.5 text-right font-mono font-bold text-slate-900">
                            Rs. {{ number_format($ledgerData['opening_balance'], 2) }}
                        </td>
                    </tr>
                @endif

                <!-- Transaction Rows -->
                @forelse($printLines as $row)
                    <tr class="page-break-inside-avoid hover:bg-slate-50/50">
                        <!-- Date -->
                        <td class="py-1.5 px-2.5 border-r border-slate-200 font-mono text-[10.5px] whitespace-nowrap">
                            {{ $row['date_formatted'] }}
                        </td>

                        <!-- Entry # -->
                        <td class="py-1.5 px-2.5 border-r border-slate-200 font-mono font-semibold text-[10.5px] text-slate-900 whitespace-nowrap">
                            {{ $row['entry_code'] }}
                        </td>

                        <!-- Description & Account Info -->
                        <td class="py-1.5 px-2.5 border-r border-slate-200">
                            @if(empty($selectedAccount))
                                <div class="font-bold text-[10.5px] text-slate-900">
                                    {{ $row['account_code'] }} &mdash; {{ $row['account_name'] }}
                                </div>
                            @endif
                            <div class="text-slate-800 leading-snug">
                                {{ $row['description'] }}
                            </div>
                            @if(!empty($row['notes']))
                                <div class="text-[10px] text-slate-500 italic mt-0.5">
                                    {{ $row['notes'] }}
                                </div>
                            @endif
                        </td>

                        <!-- Contra Account -->
                        <td class="py-1.5 px-2.5 border-r border-slate-200 text-[10.5px] text-slate-700 leading-tight">
                            {{ $row['contra_account'] }}
                        </td>

                        <!-- Module/Type -->
                        <td class="py-1.5 px-2.5 border-r border-slate-200 text-[10px] whitespace-nowrap">
                            <span class="font-medium text-slate-700">{{ $row['module'] }}</span>
                            @if(!empty($row['reference']) && $row['reference'] !== '-')
                                <div class="text-[9.5px] font-mono text-slate-500">
                                    {{ $row['reference'] }}
                                </div>
                            @endif
                        </td>

                        <!-- Debit -->
                        <td class="py-1.5 px-2.5 border-r border-slate-200 text-right font-mono whitespace-nowrap {{ $row['debit'] > 0 ? 'font-bold text-slate-900' : 'text-slate-400' }}">
                            {{ $row['debit'] > 0 ? 'Rs. ' . number_format($row['debit'], 2) : '—' }}
                        </td>

                        <!-- Credit -->
                        <td class="py-1.5 px-2.5 border-r border-slate-200 text-right font-mono whitespace-nowrap {{ $row['credit'] > 0 ? 'font-bold text-slate-900' : 'text-slate-400' }}">
                            {{ $row['credit'] > 0 ? 'Rs. ' . number_format($row['credit'], 2) : '—' }}
                        </td>

                        <!-- Running Balance -->
                        <td class="py-1.5 px-2.5 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                            Rs. {{ number_format($row['running_balance'], 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-8 text-center text-slate-500 italic">
                            No ledger transactions recorded within this date range.
                        </td>
                    </tr>
                @endforelse

                <!-- Totals Row -->
                <tr class="bg-slate-100 font-bold border-t-2 border-slate-400 page-break-inside-avoid">
                    <td colspan="5" class="py-2 px-2.5 border-r border-slate-300 text-right uppercase tracking-wider text-[10px] text-slate-700">
                        {{ $selectedAccount ? 'Period Totals & Closing Balance:' : 'Total Ledger Activity:' }}
                    </td>
                    <td class="py-2 px-2.5 border-r border-slate-300 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                        Rs. {{ number_format($ledgerData['total_debit'], 2) }}
                    </td>
                    <td class="py-2 px-2.5 border-r border-slate-300 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                        Rs. {{ number_format($ledgerData['total_credit'], 2) }}
                    </td>
                    <td class="py-2 px-2.5 text-right font-mono font-extrabold text-slate-900 whitespace-nowrap">
                        @if($selectedAccount)
                            Rs. {{ number_format($ledgerData['closing_balance'], 2) }}
                        @else
                            {{ abs($ledgerData['total_debit'] - $ledgerData['total_credit']) < 0.01 ? 'Rs. 0.00' : 'Diff: Rs. ' . number_format(abs($ledgerData['total_debit'] - $ledgerData['total_credit']), 2) }}
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Footer Notes & Signatures -->
        <div class="mt-8 pt-4 border-t border-slate-300 flex items-end justify-between page-break-inside-avoid text-[10px] text-slate-600">
            <div>
                <p>This is a computer-generated official account ledger statement.</p>
                <p class="font-medium mt-0.5">Printed by: {{ auth()->user()->name ?? 'System User' }} on {{ now()->format('d-M-Y \a\t h:i A') }}</p>
            </div>
            <div class="flex items-center gap-12">
                <div class="text-center">
                    <div class="w-32 border-b border-slate-400 mb-1"></div>
                    <span class="font-semibold uppercase tracking-wider text-[9px] text-slate-500">Prepared By</span>
                </div>
                <div class="text-center">
                    <div class="w-32 border-b border-slate-400 mb-1"></div>
                    <span class="font-semibold uppercase tracking-wider text-[9px] text-slate-500">Audited & Verified</span>
                </div>
            </div>
        </div>
    </div>
</x-layouts.print>
