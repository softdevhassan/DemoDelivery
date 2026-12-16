<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $isVendor ? 'Vendors Directory & Payables' : 'Corporate Parties Directory & Receivables' }} - DEMO DELIVERY</title>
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
            <div class="meta-line">{{ $isVendor ? 'Transporters & Vendors' : 'Commercial Accounts & Credit Parties Directory' }}</div>
        </div>
        <div class="report-title-box">
            <div class="report-title">{{ $isVendor ? 'Vendors Directory & Payables' : 'Parties Directory & Receivables' }}</div>
            <div class="meta-line">Generated: {{ now()->format('d-M-Y h:i A') }}</div>
            <div class="meta-line">Audited by: {{ auth()->user()->name ?? 'Administrator' }}</div>
        </div>
    </div>

    @php
        $totLimit = 0;
        $totBalance = 0;
        $totBilties = 0;
    @endphp

    <table>
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">Sr#</th>
                <th style="width: 75px;">Code</th>
                <th>{{ $isVendor ? 'Vendor' : 'Party' }} / Company</th>
                <th style="width: 90px;">{{ $isVendor ? 'City' : 'Account Type' }}</th>
                <th style="width: 95px;">Phone No</th>
                <th style="width: 70px;">Status</th>
                <th style="width: 55px;" class="text-center">{{ $isVendor ? 'Vouchers' : 'Bilties' }}</th>
                @unless($isVendor)
                <th style="width: 80px;" class="text-right">Credit Limit</th>
                @endunless
                <th style="width: 85px;" class="text-right">{{ $isVendor ? 'Payable' : 'Outstanding' }} (Rs)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($parties as $idx => $p)
                @php
                    if (!$isVendor) $totLimit += (float) $p->credit_limit;
                    $totBalance += (float) $p->balance;
                    $count = $isVendor ? $p->truck_arrivals_count : $p->bilties_count;
                    $totBilties += (int) $count;
                @endphp
                <tr>
                    <td class="text-center font-mono">{{ $idx + 1 }}</td>
                    <td class="font-mono font-bold">{{ $p->code }}</td>
                    <td>
                        <div class="font-bold">{{ $p->name }}</div>
                        <div class="meta-line">{{ $p->address ?? '—' }}</div>
                    </td>
                    <td>{{ $isVendor ? ($p->city ?: '—') : ($p->is_monthly_credit ? 'Monthly Credit' : 'COD') }}</td>
                    <td class="font-mono">{{ $p->phone ?? '—' }}</td>
                    <td>{{ $p->is_active ? 'Active' : 'Inactive' }}</td>
                    <td class="text-center font-mono font-bold">{{ $count }}</td>
                @unless($isVendor)
                    <td class="text-right font-mono">{{ number_format((float) $p->credit_limit, 2) }}</td>
                @endunless
                    <td class="text-right font-mono font-bold {{ $p->balance > 0 ? 'text-rose-700' : '' }}">
                        {{ number_format((float) $p->balance, 2) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $isVendor ? 8 : 9 }}" class="text-center" style="padding: 20px;">
                        No matching {{ $isVendor ? 'vendors' : 'parties' }} found.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background: #f1f5f9; font-weight: 700;">
                <td colspan="6" class="text-right" style="padding: 6px;">PORTFOLIO TOTALS ({{ $parties->count() }} {{ $isVendor ? 'VENDORS' : 'PARTIES' }}):</td>
                <td class="text-center font-bold font-mono">{{ $totBilties }}</td>
                @unless($isVendor)
                <td class="text-right font-bold font-mono">{{ number_format($totLimit, 2) }}</td>
                @endunless
                <td class="text-right font-bold font-mono">{{ number_format($totBalance, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="signature-grid">
        <div class="sig-line">Credit Control & Accounts Officer</div>
        <div class="sig-line">Managing Director / Partner Approval</div>
    </div>

    <div class="footer">
        <div>DEMO DELIVERY Transport Operations System</div>
        <div>Page 1 of 1 • Commercial Credit Ledger</div>
        <div>Built by Upsol Technologies</div>
    </div>
</body>
</html>
