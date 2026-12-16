<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delivery Staff Roster - DEMO DELIVERY</title>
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
        $brandName = $settings['brand_name'] ?? 'Demo Delivery Logistics';
        $officeAddress = $settings['office_address'] ?? 'Demo Logistics Hub, Main Commercial Road';
        $phone = $settings['local_phone'] ?? '0300-0000000, 0311-0000000, 0322-0000000';
    @endphp

    <div class="header">
        <div>
            <div class="brand-title">{{ $brandName }}</div>
            <div class="brand-subtitle">{{ $officeAddress }} • Ph: {{ $phone }}</div>
            <div class="meta-line">Local Delivery Operations & Field Staff</div>
        </div>
        <div class="report-title-box">
            <div class="report-title">Delivery Staff Roster</div>
            <div class="meta-line">Generated: {{ now()->format('d-M-Y h:i A') }}</div>
            <div class="meta-line">Authorized by: {{ auth()->user()->name ?? 'Administrator' }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">Sr#</th>
                <th style="width: 75px;">Staff Code</th>
                <th>Full Name</th>
                <th style="width: 95px;">Phone No</th>
                <th style="width: 105px;">CNIC No</th>
                <th style="width: 90px;">Vehicle Type</th>
                <th style="width: 85px;">Vehicle Reg #</th>
                <th style="width: 65px;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($staff as $idx => $s)
                <tr>
                    <td class="text-center font-mono">{{ $idx + 1 }}</td>
                    <td class="font-mono font-bold">{{ $s->code }}</td>
                    <td class="font-bold">{{ $s->name }}</td>
                    <td class="font-mono">{{ $s->phone ?? '—' }}</td>
                    <td class="font-mono">{{ $s->cnic ?? '—' }}</td>
                    <td>{{ ucfirst($s->vehicle_type ?? 'Loader') }}</td>
                    <td class="font-mono">{{ $s->vehicle_number ?? '—' }}</td>
                    <td class="text-center font-bold">
                        {{ $s->is_active ? 'ON DUTY' : 'INACTIVE' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 20px;">
                        No delivery staff members registered.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background: #f1f5f9; font-weight: 700;">
                <td colspan="7" class="text-right" style="padding: 6px;">TOTAL STAFF REGISTERED:</td>
                <td class="text-center font-bold font-mono">{{ $staff->count() }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="signature-grid">
        <div class="sig-line">Dispatch Supervisor</div>
        <div class="sig-line">Terminal Operations Manager</div>
    </div>

    <div class="footer">
        <div>DEMO DELIVERY Transport Operations System</div>
        <div>Page 1 of 1 • Delivery Personnel Roster</div>
        <div>Built by Upsol Technologies</div>
    </div>
</body>
</html>
