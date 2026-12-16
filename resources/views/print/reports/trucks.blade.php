<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transport Fleet Master Register - DEMO DELIVERY</title>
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
            grid-template-columns: repeat(2, 1fr);
            gap: 40px;
            margin-top: 40px;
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
        $brandName = $settings['brand_name'] ?? 'DEMO DELIVERY TRANSPORT';
        $officeAddress = $settings['office_address'] ?? 'General Bus Stand, Badami Bagh, Lahore';
        $phone = $settings['local_phone'] ?? '0300-4131548';
    @endphp

    <div class="header">
        <div>
            <div class="brand-title">{{ $brandName }}</div>
            <div class="brand-subtitle">{{ $officeAddress }} • Ph: {{ $phone }}</div>
            <div class="meta-line">Transport Fleet & Logistics Operations</div>
        </div>
        <div class="report-title-box">
            <div class="report-title">Fleet Master Register</div>
            <div class="meta-line">Generated: {{ now()->format('d-M-Y h:i A') }}</div>
            <div class="meta-line">Verified by: {{ auth()->user()->name ?? 'Administrator' }}</div>
        </div>
    </div>

    @php
        $totTrips = 0;
    @endphp

    <table>
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">Sr#</th>
                <th style="width: 85px;">Truck No</th>
                <th>Owner Name</th>
                <th style="width: 95px;">Owner Phone</th>
                <th>Driver Name</th>
                <th style="width: 95px;">Driver Phone</th>
                <th style="width: 65px;" class="text-center">Trips</th>
                <th style="width: 65px;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($trucks as $idx => $t)
                @php
                    $totTrips += (int) $t->truck_arrivals_count;
                @endphp
                <tr>
                    <td class="text-center font-mono">{{ $idx + 1 }}</td>
                    <td class="font-mono font-bold">{{ $t->truck_no }}</td>
                    <td>{{ $t->owner_name ?? '—' }}</td>
                    <td class="font-mono">{{ $t->owner_phone ?? '—' }}</td>
                    <td>{{ $t->driver_name ?? '—' }}</td>
                    <td class="font-mono">{{ $t->driver_phone ?? '—' }}</td>
                    <td class="text-center font-mono font-bold">{{ $t->truck_arrivals_count }}</td>
                    <td class="text-center">
                        <span style="font-weight: 700;">{{ $t->is_active ? 'ACTIVE' : 'INACTIVE' }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 20px;">
                        No transport trucks registered in fleet.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background: #f1f5f9; font-weight: 700;">
                <td colspan="6" class="text-right" style="padding: 6px;">TOTAL FLEET ({{ $trucks->count() }} VEHICLES):</td>
                <td class="text-center font-bold font-mono">{{ $totTrips }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="signature-grid">
        <div class="sig-line">Transport Supervisor</div>
        <div class="sig-line">Operations Head Sign & Stamp</div>
    </div>

    <div class="footer">
        <div>DEMO DELIVERY Transport Operations System</div>
        <div>Page 1 of 1 • Fleet Master Record</div>
        <div>Built by Upsol Technologies</div>
    </div>
</body>
</html>
