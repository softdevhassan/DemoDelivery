<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Party Ledger Statement - {{ $party->name }} ({{ $party->code }})</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #000000;
            background: #fff;
            line-height: 1.35;
        }
        .page {
            width: 100%;
            margin: 0 auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #000000;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .company-title {
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #000000;
        }
        .statement-title {
            font-size: 13px;
            font-weight: 700;
            color: #000000;
            text-transform: uppercase;
            margin-top: 2px;
        }
        .contacts {
            font-size: 9.5px;
            color: #000000;
            text-align: right;
            line-height: 1.4;
        }
        .party-card {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 15px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 10px 14px;
            margin-bottom: 14px;
        }
        .meta-col {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        .party-name {
            font-size: 14px;
            font-weight: 700;
            color: #000000;
        }
        .meta-line {
            font-size: 10.5px;
            color: #000000;
        }
        .font-urdu {
            font-family: 'Noto Nastaliq Urdu', 'Jameel Noori Nastaleeq', 'Urdu Typesetting', Tahoma, sans-serif;
            line-height: 1.35;
        }
        .balance-badge {
            background: #fee2e2;
            border: 1px solid #000000;
            border-radius: 4px;
            padding: 8px 12px;
            text-align: center;
        }
        .balance-label {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            color: #000000;
        }
        .balance-value {
            font-size: 18px;
            font-weight: 700;
            color: #000000;
        }
        .ledger-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-bottom: 14px;
        }
        .ledger-table th {
            background: #000000;
            color: #fff;
            padding: 6px 6px;
            text-align: left;
            font-weight: 700;
            font-size: 9px;
            text-transform: uppercase;
            border: 1px solid #000000;
        }
        .ledger-table td {
            padding: 5px 6px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
            color: #000000;
        }
        .ledger-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: 700; }
        .totals-row td {
            background: #e2e8f0;
            font-weight: 700;
            border-top: 2px solid #000000;
            border-bottom: 2px solid #000000;
            font-size: 11px;
            color: #000000;
        }
        .summary-grid {
            display: flex;
            justify-content: flex-end;
            margin-top: 10px;
            page-break-inside: avoid;
        }
        .summary-card {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 10px 14px;
            background: #f8fafc;
            width: 380px;
            max-width: 100%;
        }
        .summary-title {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            color: #000000;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            margin-bottom: 8px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
            font-size: 10.5px;
        }
        .signatures-section {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-top: 30px;
            page-break-inside: avoid;
        }
        .sig-box {
            border-top: 1px solid #000000;
            padding-top: 5px;
            text-align: center;
            font-size: 9.5px;
            font-weight: 700;
            color: #000000;
        }
        .screen-toolbar {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-bottom: 15px;
        }
        .btn {
            background: #0f172a;
            color: #fff;
            border: none;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-secondary {
            background: #e2e8f0;
            color: #1e293b;
        }
        @media screen {
            body {
                background: #e2e8f0;
                padding: 20px;
            }
            .page {
                background: #fff;
                padding: 24px;
                border: 1px solid #cbd5e1;
                border-radius: 4px;
                max-width: 900px;
            }
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #fff;
                padding: 0;
            }
            .page {
                box-shadow: none;
                border: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="page">
        <!-- Header -->
        <div class="header">
            <div style="display: flex; align-items: center; gap: 12px;">
                @php
                    $companyLogo = \App\Services\SettingService::get('company_logo');
                @endphp
                @if($companyLogo && \Illuminate\Support\Facades\Storage::disk('public')->exists($companyLogo))
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($companyLogo) }}" alt="Logo" style="max-height: 48px; max-width: 140px; display: block;">
                @endif
                <div>
                    <div class="company-title">{{ $settings['brand_name'] ?? 'Demo Delivery Logistics' }}</div>
                    <div style="font-size: 10px; font-weight: 700; color: #334155;">CEO: {{ $settings['ceo_name'] ?? 'Demo Administrator' }} • Co-Owner: {{ $settings['co_owner_name'] ?? 'Demo Operations' }}</div>
                    <div class="statement-title">MONTHLY PARTY LEDGER STATEMENT ({{ $settings['receiver_city'] ?? 'Gujranwala' }})</div>
                </div>
            </div>
            <div class="contacts">
                <strong>{{ $settings['receiver_city'] ?? 'Gujranwala' }} Accounts:</strong> {{ $settings['office_address'] ?? 'Demo Logistics Hub, Main Commercial Road' }}<br>
                <strong>Helpline / Contacts:</strong> {{ $settings['local_phone'] ?? '0300-0000000, 0311-0000000, 0322-0000000' }} | <strong>Date of Issue:</strong> {{ now()->format('d-M-Y') }}
            </div>
        </div>

        <!-- Party Card -->
        <div class="party-card">
            <div class="meta-col">
                <div class="party-name font-urdu" dir="auto">{{ $party->name }}</div>
                <div class="meta-line"><strong>Phone:</strong> {{ $party->phone ?? 'N/A' }}</div>
                <div class="meta-line font-urdu" dir="auto"><strong>Address:</strong> {{ $party->address ?? 'Local Client' }}</div>
                <div class="meta-line">
                    <strong>Statement Period:</strong>
                    {{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d-M-Y') : 'Beginning' }} to {{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d-M-Y') : now()->format('d-M-Y') }}
                </div>
            </div>
            <div class="balance-badge">
                <div class="balance-label">Current Outstanding Balance</div>
                <div class="balance-value">Rs. {{ number_format((float)$party->balance, 2) }}</div>
                <div style="font-size: 8.5px; color: #000000; margin-top: 2px;">
                    Monthly Credit Settlement
                </div>
            </div>
        </div>

        <!-- Ledger Transactions Table -->
        <table class="ledger-table">
            <thead>
                <tr>
                    <th style="width: 75px;">Date</th>
                    <th style="width: 85px;">Ref #</th>
                    <th>Particulars / Description</th>
                    <th style="width: 50px;" class="text-center">Pkgs</th>
                    <th style="width: 85px;" class="text-right">Debit (Freight)</th>
                    <th style="width: 85px;" class="text-right">Credit (Paid)</th>
                    <th style="width: 95px;" class="text-right">Balance Due</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $runningBalance = 0;
                    $totalDebit = 0;
                    $totalCredit = 0;
                @endphp

                @forelse($transactions as $tx)
                    @php
                        $runningBalance += ($tx['debit'] - $tx['credit']);
                        $totalDebit += $tx['debit'];
                        $totalCredit += $tx['credit'];
                    @endphp
                    <tr>
                        <td>{{ $tx['date'] }}</td>
                        <td>
                            <strong>{{ $tx['ref'] }}</strong>
                        </td>
                        <td>
                            <span class="font-urdu" dir="auto">{{ $tx['description'] }}</span>
                        </td>
                        <td class="text-center font-bold">
                            {{ $tx['packages'] > 0 ? $tx['packages'] : '-' }}
                        </td>
                        <td class="text-right font-bold" style="color: {{ $tx['debit'] > 0 ? '#b91c1c' : '#000000' }};">
                            {{ $tx['debit'] > 0 ? number_format($tx['debit'], 2) : '-' }}
                        </td>
                        <td class="text-right font-bold" style="color: {{ $tx['credit'] > 0 ? '#15803d' : '#000000' }};">
                            {{ $tx['credit'] > 0 ? number_format($tx['credit'], 2) : '-' }}
                        </td>
                        <td class="text-right font-bold">
                            Rs. {{ number_format($runningBalance, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 20px; color: #000000;">
                            No transactions recorded for this account during the selected period.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="totals-row">
                    <td colspan="4" class="text-right">PERIOD TOTALS:</td>
                    <td class="text-right font-bold" style="color: #991b1b;">Rs. {{ number_format($totalDebit, 2) }}</td>
                    <td class="text-right font-bold" style="color: #166534;">Rs. {{ number_format($totalCredit, 2) }}</td>
                    <td class="text-right font-bold" style="font-size: 12px;">Rs. {{ number_format($runningBalance, 2) }}</td>
                </tr>
            </tfoot>
        </table>

        <!-- Summary & Banking Box -->
        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-title">Statement Financial Summary</div>
                <div class="summary-row">
                    <span>Total Freight Accrued (Debits):</span>
                    <strong style="color: #991b1b;">Rs. {{ number_format($totalDebit, 2) }}</strong>
                </div>
                <div class="summary-row">
                    <span>Total Payments Cleared (Credits):</span>
                    <strong style="color: #166534;">Rs. {{ number_format($totalCredit, 2) }}</strong>
                </div>
                <div class="summary-row" style="border-top: 1px solid #cbd5e1; padding-top: 4px; margin-top: 4px;">
                    <span style="font-weight: 700;">Closing Balance Due:</span>
                    <span style="font-size: 13px; font-weight: 700; color: #000000;">Rs. {{ number_format($runningBalance, 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Signatures -->
        <div class="signatures-section">
            <div class="sig-box">
                Prepared By (Accounts)
            </div>
            <div class="sig-box">
                Checked & Verified By
            </div>
            <div class="sig-box">
                Authorized Signatory
            </div>
        </div>
    </div>
</body>
</html>
