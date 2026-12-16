<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cash Collections & Payments Register - DEMO DELIVERY</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        * {
            box-sizing: border-box;
            font-family: 'Lexend', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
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
            background-color: #fafafa;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
        .font-bold { font-weight: 700; }
        .footer {
            border-top: 1px solid #cbd5e1;
            padding-top: 8px;
            display: flex;
            justify-content: space-between;
            font-size: 8.5px;
            color: #64748b;
            margin-top: 15px;
        }
        .signature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 35px;
            margin-bottom: 15px;
            page-break-inside: avoid;
        }
        .sig-line {
            border-top: 1px solid #000000;
            padding-top: 5px;
            text-align: center;
            font-size: 9px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    @php
        $settings = \App\Services\SettingService::all();
        $brandName = $settings['brand_name'] ?? 'Demo Delivery Logistics';
        $officeAddress = $settings['office_address'] ?? 'Demo Logistics Hub, Main Commercial Road';
        $phone = $settings['local_phone'] ?? '0300-0000000, 0311-0000000, 0322-0000000';
    @endphp

    <div class="header">
        <div>
            <div class="brand-title">{{ $brandName }}</div>
            <div class="brand-subtitle">{{ $officeAddress }} • Ph: {{ $phone }}</div>
            <div class="meta-line">Cashier & Delivery Collections Register</div>
        </div>
        <div class="report-title-box">
            <div class="report-title">Cash Collections Register</div>
            <div class="meta-line">Generated: {{ now()->format('d-M-Y h:i A') }}</div>
            <div class="meta-line">Audited by: {{ auth()->user()->name ?? 'Administrator' }}</div>
        </div>
    </div>

    @if (request('from_date') || request('to_date') || request('payment_method'))
        <div class="filters-banner">
            <div><strong>Date:</strong> {{ request('from_date', 'Start') }} to {{ request('to_date', 'Latest') }}</div>
            @if(request('payment_method')) <div><strong>Method:</strong> {{ ucfirst(request('payment_method')) }}</div> @endif
            <div><strong>Entries Count:</strong> {{ $payments->count() }}</div>
        </div>
    @endif

    @php
        $totAmount = 0;
        $cashTotal = 0;
        $onlineTotal = 0;
        $chequeTotal = 0;
    @endphp

    <table>
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">Sr#</th>
                <th style="width: 85px;">Receipt #</th>
                <th style="width: 80px;">Date</th>
                <th>Target Consignment / Party</th>
                <th style="width: 100px;">Collected By</th>
                <th style="width: 75px;" class="text-center">Method</th>
                <th>Reference / Remarks</th>
                <th style="width: 85px;" class="text-right">Amount (Rs)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payments as $idx => $p)
                @php
                    $totAmount += (float) $p->amount;
                    if ($p->payment_method === 'cash') $cashTotal += (float) $p->amount;
                    elseif ($p->payment_method === 'cheque') $chequeTotal += (float) $p->amount;
                    else $onlineTotal += (float) $p->amount;
                @endphp
                <tr>
                    <td class="text-center font-mono">{{ $idx + 1 }}</td>
                    <td class="font-mono font-bold">{{ $p->code }}</td>
                    <td class="font-mono">{{ $p->payment_date ? \Carbon\Carbon::parse($p->payment_date)->format('d-M-Y') : '—' }}</td>
                    <td>
                        @if ($p->bilty)
                            <div class="font-bold">Bilty #{{ $p->bilty->manual_bilty_no }}</div>
                            <div class="meta-line">{{ $p->bilty->receiver_name }} ({{ $p->bilty->item_name }})</div>
                        @elseif ($p->party)
                            <div class="font-bold text-accent-700">Party: {{ $p->party->name }}</div>
                            <div class="meta-line">Monthly Account Clearance</div>
                        @else
                            <div class="text-slate-400">—</div>
                        @endif
                    </td>
                    <td>
                        <div class="font-semibold">{{ $p->deliveryStaff->name ?? ($p->receivedBy->name ?? 'Office Counter') }}</div>
                    </td>
                    <td class="text-center font-bold text-xs uppercase">{{ $p->payment_method }}</td>
                    <td class="font-mono text-xs">{{ $p->transaction_ref ?: ($p->remarks ?: '—') }}</td>
                    <td class="text-right font-mono font-bold">{{ number_format((float) $p->amount, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 20px;">
                        No collection payments recorded for the selected period.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background: #f1f5f9; font-weight: 700;">
                <td colspan="7" class="text-right" style="padding: 6px;">TOTAL CASH & REVENUE COLLECTED:</td>
                <td class="text-right font-bold font-mono">{{ number_format($totAmount, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div style="margin-top: 10px; font-size: 9px; background: #f8fafc; border: 1px solid #cbd5e1; padding: 6px 10px; border-radius: 6px; display: flex; gap: 20px;">
        <div><strong>Cash Collection:</strong> Rs. {{ number_format($cashTotal, 2) }}</div>
        <div><strong>Bank / Online:</strong> Rs. {{ number_format($onlineTotal, 2) }}</div>
        <div><strong>Cheque / Draft:</strong> Rs. {{ number_format($chequeTotal, 2) }}</div>
    </div>

    <div class="signature-grid">
        <div class="sig-line">Cashier Signature</div>
        <div class="sig-line">Head Cashier / Supervisor</div>
        <div class="sig-line">Finance Manager Approval</div>
    </div>

    <div class="footer">
        <div>DEMO DELIVERY Transport Operations System</div>
        <div>Page 1 of 1 • Accounts Audit Copy</div>
        <div>Built by Upsol Technologies</div>
    </div>
</body>
</html>
