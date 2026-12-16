@php
    $companyName = \App\Services\SettingService::get('company_name', 'Demo Delivery Logistics');
    $companyPhone = \App\Services\SettingService::get('company_phone', '');
    $companyAddress = \App\Services\SettingService::get('company_address', '');
    $totalVouchersAmount = $truckArrivals->sum(fn ($a) => (float) ($a->truck_hire_amount ?? $a->total_freight ?? 0));
    $totalPaymentsAmount = $vendorPayments->sum(fn ($p) => (float) $p->amount);
    $closingBalance = (float) $vendor->balance;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Ledger Statement - {{ $vendor->name }} ({{ $vendor->code }})</title>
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
        .vendor-card {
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
        .vendor-name {
            font-size: 14px;
            font-weight: 700;
            color: #000000;
        }
        .meta-line {
            font-size: 10.5px;
            color: #000000;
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
        .section-heading {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 12px 0 6px;
            padding-bottom: 3px;
            border-bottom: 1px solid #cbd5e1;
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
            padding: 6px;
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
            width: 340px;
            max-width: 100%;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 3px 0;
            font-size: 10.5px;
        }
        .summary-row.total {
            border-top: 2px solid #000000;
            margin-top: 5px;
            padding-top: 6px;
            font-size: 12px;
            font-weight: 700;
        }
    </style>
</head>
<body>
<div class="page">
    <div class="header">
        <div>
            <div class="company-title">{{ $companyName }}</div>
            <div class="statement-title">Transporter / Vendor Ledger Statement</div>
        </div>
        <div class="contacts">
            @if($companyAddress)<div>{{ $companyAddress }}</div>@endif
            @if($companyPhone)<div>Ph: {{ $companyPhone }}</div>@endif
            <div>Printed: {{ now()->format('d-M-Y h:i A') }}</div>
            @if($fromDate || $toDate)
                <div>Period: {{ $fromDate ?: 'Start' }} to {{ $toDate ?: 'Today' }}</div>
            @endif
        </div>
    </div>

    <div class="vendor-card">
        <div class="meta-col">
            <div class="vendor-name">{{ $vendor->name }} <span style="font-size: 11px; font-weight: 500;">({{ $vendor->code }})</span></div>
            <div class="meta-line">
                @if($vendor->city)City: <strong>{{ $vendor->city }}</strong> &nbsp;|&nbsp; @endif
                @if($vendor->phone)Phone: <strong>{{ $vendor->phone }}</strong>@endif
            </div>
            @if($vendor->address)
                <div class="meta-line">Address: {{ $vendor->address }}</div>
            @endif
        </div>
        <div class="balance-badge">
            <div class="balance-label">Closing Payable Balance</div>
            <div class="balance-value">Rs. {{ number_format($closingBalance, 2) }}</div>
        </div>
    </div>

    <div class="section-heading">Truck Vouchers ({{ $truckArrivals->count() }})</div>
    <table class="ledger-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Voucher #</th>
                <th>Truck #</th>
                <th class="text-right">Hire / Freight (Rs.)</th>
                <th class="text-right">Paid (Rs.)</th>
                <th class="text-right">Remaining (Rs.)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($truckArrivals as $arrival)
                @php
                    $hire = (float) ($arrival->truck_hire_amount ?? $arrival->total_freight ?? 0);
                    $paid = (float) ($arrival->paid_amount ?? 0);
                    $rem = (float) ($arrival->remaining_balance ?? max(0, $hire - $paid));
                @endphp
                <tr>
                    <td>{{ $arrival->arrival_date ? \Illuminate\Support\Carbon::parse($arrival->arrival_date)->format('d-M-Y') : '-' }}</td>
                    <td class="font-bold">{{ $arrival->code }} {{ $arrival->voucher_no ? '(' . $arrival->voucher_no . ')' : '' }}</td>
                    <td>{{ $arrival->truck?->truck_no ?? '-' }}</td>
                    <td class="text-right">{{ number_format($hire, 2) }}</td>
                    <td class="text-right">{{ number_format($paid, 2) }}</td>
                    <td class="text-right font-bold">{{ number_format($rem, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">No truck vouchers found for this period.</td>
                </tr>
            @endforelse
            <tr class="totals-row">
                <td colspan="3" class="text-right">Total Vouchers</td>
                <td class="text-right">Rs. {{ number_format($totalVouchersAmount, 2) }}</td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>

    <div class="section-heading">Vendor Payments ({{ $vendorPayments->count() }})</div>
    <table class="ledger-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Payment Code</th>
                <th>Voucher Ref</th>
                <th>Method / Details</th>
                <th class="text-right">Amount (Rs.)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($vendorPayments as $payment)
                <tr>
                    <td>{{ $payment->payment_date ? \Illuminate\Support\Carbon::parse($payment->payment_date)->format('d-M-Y') : '-' }}</td>
                    <td class="font-bold">{{ $payment->code }}</td>
                    <td>{{ $payment->truckArrival?->code ?? 'General Payout' }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', (string) $payment->payment_method)) }} {{ $payment->reference_no ? '[' . $payment->reference_no . ']' : '' }}</td>
                    <td class="text-right font-bold">{{ number_format((float) $payment->amount, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">No vendor payments recorded for this period.</td>
                </tr>
            @endforelse
            <tr class="totals-row">
                <td colspan="4" class="text-right">Total Payments</td>
                <td class="text-right">Rs. {{ number_format($totalPaymentsAmount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="summary-grid">
        <div class="summary-card">
            <div class="summary-row">
                <span>Opening Balance:</span>
                <span>Rs. {{ number_format((float) ($vendor->opening_balance ?? 0), 2) }}</span>
            </div>
            <div class="summary-row">
                <span>Total Truck Vouchers:</span>
                <span>Rs. {{ number_format($totalVouchersAmount, 2) }}</span>
            </div>
            <div class="summary-row">
                <span>Total Payments Made:</span>
                <span>Rs. {{ number_format($totalPaymentsAmount, 2) }}</span>
            </div>
            <div class="summary-row total">
                <span>Closing Payable Balance:</span>
                <span>Rs. {{ number_format($closingBalance, 2) }}</span>
            </div>
        </div>
    </div>
</div>
</body>
</html>
