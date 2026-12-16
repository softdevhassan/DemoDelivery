<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Truck Vouchers Register Report - DEMO DELIVERY</title>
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
        .status-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
            border: 1px solid #94a3b8;
        }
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
            <div class="meta-line">Central Operations Hub • Inward Truck Cargo Manifests</div>
        </div>
        <div class="report-title-box">
            <div class="report-title">Truck Vouchers Register</div>
            <div class="meta-line">Generated: {{ now()->format('d-M-Y h:i A') }}</div>
            <div class="meta-line">Printed by: {{ auth()->user()->name ?? 'Administrator' }}</div>
        </div>
    </div>

    @if (request('from_date') || request('to_date') || request('truck_no') || request('status'))
        <div class="filters-banner">
            <div><strong>Date Range:</strong> {{ request('from_date', 'Start') }} to {{ request('to_date', 'Latest') }}</div>
            @if(request('truck_no')) <div><strong>Truck:</strong> {{ request('truck_no') }}</div> @endif
            @if(request('status')) <div><strong>Status:</strong> {{ ucfirst(request('status')) }}</div> @endif
            <div><strong>Total Vouchers:</strong> {{ $manifests->count() }}</div>
        </div>
    @endif

    @php
        $totBilties = 0;
        $totBooked = 0;
        $totReceived = 0;
        $totShortage = 0;
        $totFreight = 0;
        $totLabour = 0;
        $totOther = 0;
        $totNet = 0;
    @endphp

    <table>
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">Sr#</th>
                <th style="width: 80px;">Voucher #</th>
                <th style="width: 75px;">Truck No</th>
                <th style="width: 80px;">Arrival Date</th>
                <th>Driver / Transport</th>
                <th style="width: 60px;" class="text-center">Bilties</th>
                <th style="width: 50px;" class="text-center">Booked</th>
                <th style="width: 50px;" class="text-center">Recv</th>
                <th style="width: 45px;" class="text-center">Short</th>
                <th style="width: 75px;" class="text-right">Freight (Rs)</th>
                <th style="width: 65px;" class="text-right">Labour (Rs)</th>
                <th style="width: 75px;" class="text-right">Net Freight</th>
                <th style="width: 65px;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($manifests as $idx => $m)
                @php
                    $bCount = $m->bilties->count();
                    $bBooked = $m->bilties->sum('booked_packages');
                    $bRecv = $m->bilties->sum('received_packages');
                    $bShort = $m->bilties->sum('shortage_packages');
                    $bFreight = (float) $m->bilties->sum('freight_amount');
                    $bLabour = (float) $m->bilties->sum('labour_amount');
                    $bOther = (float) $m->bilties->sum('other_charges');
                    $bNet = (float) $m->bilties->sum('net_amount');

                    $totBilties += $bCount;
                    $totBooked += $bBooked;
                    $totReceived += $bRecv;
                    $totShortage += $bShort;
                    $totFreight += $bFreight;
                    $totLabour += $bLabour;
                    $totOther += $bOther;
                    $totNet += $bNet;
                @endphp
                <tr>
                    <td class="text-center font-mono">{{ $idx + 1 }}</td>
                    <td class="font-mono font-bold">{{ $m->challan_no ?: $m->code }}</td>
                    <td class="font-bold font-mono">{{ $m->truck->truck_no ?? $m->truck_no ?? '—' }}</td>
                    <td class="font-mono">{{ $m->arrival_date ? $m->arrival_date->format('d-M-Y') : '—' }}</td>
                    <td>
                        <div class="font-semibold">{{ $m->driver_name ?? '—' }}</div>
                        <div class="meta-line">{{ $m->vendor?->name ?? $m->transporter_name ?? $m->driver_phone ?? '' }}</div>
                    </td>
                    <td class="text-center font-mono font-bold">{{ $bCount }}</td>
                    <td class="text-center font-mono">{{ $bBooked }}</td>
                    <td class="text-center font-mono font-bold">{{ $bRecv }}</td>
                    <td class="text-center font-mono {{ $bShort > 0 ? 'font-bold' : '' }}">{{ $bShort }}</td>
                    <td class="text-right font-mono">{{ number_format($bFreight, 2) }}</td>
                    <td class="text-right font-mono">{{ number_format($bLabour, 2) }}</td>
                    <td class="text-right font-mono font-bold">{{ number_format($bNet, 2) }}</td>
                    <td class="text-center">
                        <span class="status-badge">{{ ucfirst($m->status) }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" class="text-center" style="padding: 20px;">
                        No truck arrival vouchers found matching criteria.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background: #f1f5f9; font-weight: 700;">
                <td colspan="5" class="text-right" style="padding: 6px;">TOTALS ({{ $manifests->count() }} TRUCKS):</td>
                <td class="text-center font-bold font-mono">{{ $totBilties }}</td>
                <td class="text-center font-bold font-mono">{{ $totBooked }}</td>
                <td class="text-center font-bold font-mono">{{ $totReceived }}</td>
                <td class="text-center font-bold font-mono">{{ $totShortage }}</td>
                <td class="text-right font-bold font-mono">{{ number_format($totFreight, 2) }}</td>
                <td class="text-right font-bold font-mono">{{ number_format($totLabour, 2) }}</td>
                <td class="text-right font-bold font-mono">{{ number_format($totNet, 2) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="signature-grid">
        <div class="sig-line">Prepared By (Data Entry)</div>
        <div class="sig-line">Warehouse In-charge / Munshi</div>
        <div class="sig-line">Operations Manager Signature</div>
    </div>

    <div class="footer">
        <div>DEMO DELIVERY Transport Operations System</div>
        <div>Page 1 of 1 • Internal Audit Copy</div>
        <div>Built by Upsol Technologies</div>
    </div>
</body>
</html>
