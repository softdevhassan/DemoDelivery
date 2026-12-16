<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bilty Register Print Report - DEMO DELIVERY</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        * {
            box-sizing: border-box;
            font-family: 'Lexend', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .font-urdu {
            font-family: 'Noto Nastaliq Urdu', 'Jameel Noori Nastaleeq', 'Urdu Typesetting', Tahoma, sans-serif;
            line-height: 1.3;
        }
        body {
            background: #ffffff;
            color: #000000;
            font-size: 10px;
            line-height: 1.3;
            margin: 0;
            padding: 10px;
        }
        .header {
            border-bottom: 2px solid #000000;
            padding-bottom: 8px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .brand-title {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: -0.5px;
            color: #000000;
            text-transform: uppercase;
        }
        .brand-subtitle {
            font-size: 10px;
            color: #000000;
            font-weight: 500;
        }
        .report-title-box {
            text-align: right;
        }
        .report-title {
            font-size: 14px;
            font-weight: 700;
            color: #000000;
            text-transform: uppercase;
        }
        .meta-line {
            font-size: 9px;
            color: #000000;
        }
        .filters-banner {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 6px 10px;
            margin-bottom: 12px;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            font-size: 9px;
            color: #000000;
        }
        .filters-banner strong {
            color: #000000;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5px;
            margin-bottom: 15px;
        }
        thead th {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 6px 5px;
            text-align: left;
            font-weight: 700;
            color: #000000;
            text-transform: uppercase;
            font-size: 8.5px;
            letter-spacing: 0.3px;
        }
        tbody td {
            border: 1px solid #cbd5e1;
            padding: 5px;
            vertical-align: middle;
            color: #000000;
        }
        tbody tr:nth-child(even) {
            background: #fafafa;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: 700; }
        .font-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
        .status-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
            white-space: nowrap;
            border: 1px solid #000000;
        }
        .status-paid { background: #dcfce7; color: #000000; }
        .status-partial { background: #fef3c7; color: #000000; }
        .status-unpaid { background: #fee2e2; color: #000000; }
        .totals-card {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 20px;
        }
        .totals-table {
            width: 320px;
            border-collapse: collapse;
        }
        .totals-table td {
            padding: 4px 8px;
            border: 1px solid #cbd5e1;
            color: #000000;
        }
        .totals-table tr.grand-total {
            background: #f8fafc;
            font-weight: 700;
            font-size: 11px;
        }
        .footer {
            border-top: 1px solid #cbd5e1;
            padding-top: 6px;
            display: flex;
            justify-content: space-between;
            font-size: 8px;
            color: #000000;
        }
    </style>
</head>
<body>
    @php
        $settings = \App\Services\SettingService::all();
    @endphp
    <div class="header">
        <div>
            <div class="brand-title">{{ $settings['brand_name'] ?? 'Demo Delivery Logistics' }}</div>
            <div class="brand-subtitle">CEO: {{ $settings['ceo_name'] ?? 'Demo Administrator' }} • Co-Owner: {{ $settings['co_owner_name'] ?? 'Demo Operations' }}</div>
            <div class="brand-subtitle">{{ $settings['office_address'] ?? 'Demo Logistics Hub, Main Commercial Road' }} • Contacts: {{ $settings['local_phone'] ?? '0300-0000000, 0311-0000000, 0322-0000000' }}</div>
        </div>
        <div class="report-title-box">
            <div class="report-title">Bilty Register Report</div>
            <div class="meta-line">Generated: {{ now()->format('d-M-Y h:i A') }}</div>
            <div class="meta-line">User: {{ auth()->user()->name ?? 'System' }}</div>
        </div>
    </div>

    <!-- Active Filters -->
    <div class="filters-banner">
        <div><strong>Date Range:</strong> {{ request('date_from', 'Beginning') }} to {{ request('date_to', now()->format('Y-m-d')) }}</div>
        @if(request('delivery_status'))
            <div><strong>Delivery Status:</strong> {{ ucfirst(str_replace('_', ' ', request('delivery_status'))) }}</div>
        @endif
        @if(request('payment_status'))
            <div><strong>Payment Status:</strong> {{ ucfirst(request('payment_status')) }}</div>
        @endif
        @if(request('payment_type'))
            <div><strong>Payment Type:</strong> {{ ucfirst(str_replace('_', ' ', request('payment_type'))) }}</div>
        @endif
        <div><strong>Total Records:</strong> {{ $bilties->count() }} Biltys</div>
    </div>

    <!-- Bilty Records Table -->
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">#</th>
                <th style="width: 70px;">Bilty #</th>
                <th style="width: 70px;">Date</th>
                <th style="width: 110px;">Truck # / Vendor</th>
                <th>Receiver / Consignee</th>
                <th style="width: 85px;">Party</th>
                <th>Item Details</th>
                <th class="text-center" style="width: 40px;">Pkgs</th>
                <th class="text-right" style="width: 60px;">Freight</th>
                <th class="text-right" style="width: 55px;">Labour</th>
                <th class="text-right" style="width: 55px;">Local Del.</th>
                <th class="text-right" style="width: 65px;">Net Total</th>
                <th class="text-right" style="width: 60px;">Paid Rs.</th>
                <th class="text-right" style="width: 60px;">Balance</th>
                <th class="text-center" style="width: 55px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totPkgs = 0;
                $totFreight = 0;
                $totLabour = 0;
                $totOther = 0;
                $totNet = 0;
                $totPaid = 0;
                $totBalance = 0;
            @endphp
            @forelse($bilties as $idx => $bilty)
                @php
                    $totPkgs += (int)$bilty->received_packages;
                    $totFreight += (float)$bilty->freight_amount;
                    $totLabour += (float)$bilty->labour_amount;
                    $totOther += (float)$bilty->other_charges;
                    $totNet += (float)$bilty->net_amount;
                    $totPaid += (float)$bilty->paid_amount;
                    $totBalance += (float)$bilty->balance_amount;
                @endphp
                <tr>
                    <td class="text-center font-mono">{{ $idx + 1 }}</td>
                    <td class="font-bold font-mono">#{{ $bilty->manual_bilty_no }}</td>
                    <td>{{ $bilty->truckArrival && $bilty->truckArrival->arrival_date ? \Carbon\Carbon::parse($bilty->truckArrival->arrival_date)->format('d-M-y') : $bilty->created_at->format('d-M-y') }}</td>
                    <td>
                        <div class="font-bold">{{ $bilty->truckArrival?->truck?->truck_no ?? $bilty->truckArrival?->truck_no ?? '—' }}</div>
                        @if($bilty->truckArrival?->vendor?->name)
                            <div style="font-size: 7.5pt; color: #64748b; line-height: 1.1;">{{ $bilty->truckArrival->vendor->name }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="font-bold font-urdu" dir="auto">{{ $bilty->receiver_name }}</div>
                        <div style="font-size: 8px; color: #000000;">{{ $bilty->receiver_phone ?? '—' }}</div>
                    </td>
                    <td class="font-urdu" dir="auto">{{ $bilty->party?->name ?? 'Direct' }}</td>
                    <td>
                        <div class="font-urdu" dir="auto">{{ $bilty->item_name }}</div>
                        @if($bilty->shortage_packages > 0)
                            <div style="font-size: 8px; color: #dc2626; font-weight: 700;">Short: {{ $bilty->shortage_packages }} pkgs</div>
                        @endif
                    </td>
                    <td class="text-center font-bold">{{ $bilty->received_packages }}</td>
                    <td class="text-right font-mono">{{ number_format((float)$bilty->freight_amount, 2) }}{{ $bilty->is_pp ? ' PP' : '' }}</td>
                    <td class="text-right font-mono">{{ number_format((float)$bilty->labour_amount, 2) }}</td>
                    <td class="text-right font-mono">{{ number_format((float)$bilty->other_charges, 2) }}</td>
                    <td class="text-right font-mono font-bold">{{ number_format((float)$bilty->net_amount, 2) }}</td>
                    <td class="text-right font-mono text-emerald-700">{{ number_format((float)$bilty->paid_amount, 2) }}</td>
                    <td class="text-right font-mono font-bold {{ $bilty->balance_amount > 0 ? 'text-rose-700' : '' }}">{{ number_format((float)$bilty->balance_amount, 2) }}</td>
                    <td class="text-center">
                        @if($bilty->is_pp && (float) $bilty->balance_amount > 0)
                            <span class="status-badge status-partial">Due (PP)</span>
                        @else
                            <span class="status-badge status-{{ $bilty->payment_status }}">
                                {{ ucfirst($bilty->payment_status) }}
                            </span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="15" class="text-center" style="padding: 20px; color: #000000;">
                        No bilty consignments matched the selected filters.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background: #f1f5f9; font-weight: 700;">
                <td colspan="7" class="text-right" style="padding: 6px;">PAGE SUMMARY TOTALS:</td>
                <td class="text-center font-bold font-mono">{{ $totPkgs }}</td>
                <td class="text-right font-bold font-mono">{{ number_format($totFreight, 2) }}</td>
                <td class="text-right font-bold font-mono">{{ number_format($totLabour, 2) }}</td>
                <td class="text-right font-bold font-mono">{{ number_format($totOther, 2) }}</td>
                <td class="text-right font-bold font-mono">{{ number_format($totNet, 2) }}</td>
                <td class="text-right font-bold font-mono text-emerald-700">{{ number_format($totPaid, 2) }}</td>
                <td class="text-right font-bold font-mono text-rose-700">{{ number_format($totBalance, 2) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        <div>DEMO DELIVERY Transport Operations System</div>
        <div>Page 1 of 1 • System Report</div>
        <div>Built by <a href="https://upsoltech.com" target="_blank" rel="noopener">Upsol Technologies</a></div>
    </div>
</body>
</html>
