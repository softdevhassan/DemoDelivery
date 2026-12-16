{{-- resources/views/print/payment-receipt.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt — {{ $payment->code }}</title>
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
            color: #000;
            background: #fff;
            line-height: 1.35;
        }
        .page {
            max-width: 800px;
            margin: 0 auto;
            padding: 10px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .company-title {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .receipt-title {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            margin-top: 2px;
            color: #1e293b;
        }
        .contacts {
            font-size: 9.5px;
            text-align: right;
            line-height: 1.4;
        }
        .meta-card {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 15px;
            background: #f8fafc;
            border: 1px solid #000;
            padding: 10px 12px;
            margin-bottom: 14px;
        }
        .payer-name {
            font-size: 14px;
            font-weight: 800;
            text-transform: uppercase;
        }
        .meta-detail {
            font-size: 10px;
            margin-top: 2px;
        }
        .summary-box {
            text-align: right;
        }
        .summary-total {
            font-size: 16px;
            font-weight: 800;
            font-family: monospace;
            color: #047857;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-bottom: 14px;
        }
        th, td {
            border: 1px solid #000;
            padding: 5px 6px;
            vertical-align: middle;
        }
        th {
            background-color: #f1f5f9;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 9px;
            letter-spacing: 0.3px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-mono { font-family: monospace; }
        .font-bold { font-weight: 700; }
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            padding: 0 20px;
        }
        .sig-box {
            border-top: 1px solid #000;
            width: 180px;
            text-align: center;
            font-size: 10px;
            padding-top: 4px;
            font-weight: 600;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
        }
        .print-btn-bar {
            background: #f1f5f9;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid #cbd5e1;
        }
        .btn {
            background: #0f172a;
            color: #fff;
            border: none;
            padding: 6px 14px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
    </style>
</head>
<body>
    @php
        $settings = \App\Services\SettingService::all();
        $coveredBilties = $payment->bilties->isNotEmpty()
            ? $payment->bilties
            : ($payment->bilty ? collect([$payment->bilty]) : collect());
        
        $totalFreight = (float) $coveredBilties->sum('net_amount');
        $totalRemaining = (float) $coveredBilties->sum('balance_amount');
    @endphp

    <div class="page">
        <!-- Print Trigger Bar (Hidden on actual print) -->
        <div class="print-btn-bar no-print">
            <span style="font-weight: 600; color: #334155;">Payment Receipt Preview — {{ $payment->code }}</span>
            <div style="display: flex; gap: 8px;">
                <button class="btn" onclick="window.print()">Print Document</button>
                <button class="btn" style="background: #64748b;" onclick="window.close()">Close</button>
            </div>
        </div>

        <!-- Header -->
        <div class="header">
            <div>
                <div class="company-title">{{ $settings['brand_name'] ?? 'Demo Delivery Logistics' }}</div>
                <div style="font-size: 10px; font-weight: 700; color: #334155;">CEO: {{ $settings['ceo_name'] ?? 'Demo Administrator' }} • Co-Owner: {{ $settings['co_owner_name'] ?? 'Demo Operations' }}</div>
                <div class="receipt-title">Official Payment Receipt & Freight Voucher</div>
            </div>
            <div class="contacts">
                <strong>{{ $settings['receiver_city'] ?? 'Gujranwala' }} Head Office:</strong> {{ $settings['office_address'] ?? 'Demo Logistics Hub, Main Commercial Road' }}<br>
                <strong>Contacts:</strong> {{ $settings['local_phone'] ?? '0300-0000000, 0311-0000000, 0322-0000000' }} | <strong>Date:</strong> {{ $payment->payment_date ? $payment->payment_date->format('d-M-Y') : now()->format('d-M-Y') }}
            </div>
        </div>

        <!-- Payer & Meta Details -->
        <div class="meta-card">
            <div>
                <div class="payer-name">
                    @if($payment->party)
                        {{ $payment->party->name }} ({{ $payment->party->code }})
                    @elseif($payment->bilty)
                        {{ $payment->bilty->receiver_name }}
                    @elseif($coveredBilties->isNotEmpty())
                        {{ $coveredBilties->first()->receiver_name }}
                    @else
                        Direct Customer
                    @endif
                </div>
                <div class="meta-detail">
                    <strong>Receipt No:</strong> <span class="font-mono">{{ $payment->code }}</span> |
                    <strong>Payment Mode:</strong> {{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }}
                    @if($payment->transaction_ref)
                        | <strong>Ref/Cheque:</strong> {{ $payment->transaction_ref }}
                    @endif
                </div>
                <div class="meta-detail">
                    <strong>Collected By:</strong> {{ $payment->deliveryStaff?->name ?? 'Office Counter / Cashier' }} |
                    <strong>Cashier:</strong> {{ $payment->receivedByUser?->name ?? 'System' }}
                </div>
                @if($payment->notes)
                    <div class="meta-detail" style="font-style: italic; color: #475569;">
                        <strong>Remarks:</strong> {{ $payment->notes }}
                    </div>
                @endif
            </div>
            <div class="summary-box">
                <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Amount Received</div>
                <div class="summary-total">Rs {{ number_format((float) $payment->amount, 2) }}</div>
                <div style="font-size: 9px; color: #64748b; margin-top: 3px;">
                    {{ $coveredBilties->count() }} {{ \Illuminate\Support\Str::plural('Consignment', $coveredBilties->count()) }} Settled
                </div>
            </div>
        </div>

        <!-- Covered Bilties Table -->
        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 25px;">#</th>
                    <th style="width: 80px;">Bilty #</th>
                    <th style="width: 90px;">Voucher #</th>
                    <th>Consignee / Receiver</th>
                    <th>Item & Packages</th>
                    <th class="text-right" style="width: 80px;">Net Freight</th>
                    <th class="text-right" style="width: 85px;">Allocated Paid</th>
                    <th class="text-right" style="width: 80px;">Remaining</th>
                    <th class="text-center" style="width: 60px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($coveredBilties as $idx => $bilty)
                    @php
                        $allocated = isset($bilty->pivot) 
                            ? (float) $bilty->pivot->allocated_amount 
                            : (float) $payment->amount;
                    @endphp
                    <tr>
                        <td class="text-center font-mono">{{ $idx + 1 }}</td>
                        <td class="font-mono font-bold">#{{ $bilty->manual_bilty_no }}</td>
                        <td class="font-mono">{{ $bilty->truckArrival?->challan_no ?: ($bilty->truckArrival?->code ?? '—') }}</td>
                        <td>{{ $bilty->receiver_name }}</td>
                        <td>{{ $bilty->item_name }} ({{ $bilty->received_packages }} pkgs)</td>
                        <td class="text-right font-mono">Rs {{ number_format((float) $bilty->net_amount, 2) }}</td>
                        <td class="text-right font-mono font-bold" style="color: #047857;">Rs {{ number_format($allocated, 2) }}</td>
                        <td class="text-right font-mono" style="{{ (float)$bilty->balance_amount > 0 ? 'color: #b45309;' : 'color: #64748b;' }}">
                            Rs {{ number_format((float) $bilty->balance_amount, 2) }}
                        </td>
                        <td class="text-center font-bold" style="font-size: 9px;">
                            {{ (float)$bilty->balance_amount <= 0 ? 'CLEARED' : 'PARTIAL' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 15px;">Direct payment recorded without linked bilties.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background: #f8fafc; font-weight: bold;">
                    <td colspan="5" class="text-right" style="text-transform: uppercase;">Total Breakdown:</td>
                    <td class="text-right font-mono">Rs {{ number_format($totalFreight, 2) }}</td>
                    <td class="text-right font-mono" style="color: #047857;">Rs {{ number_format((float) $payment->amount, 2) }}</td>
                    <td class="text-right font-mono" style="color: #b45309;">Rs {{ number_format($totalRemaining, 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <!-- Signatures Block -->
        <div class="signatures">
            <div class="sig-box">Customer / Receiver Signature</div>
            <div class="sig-box">Cashier / Authorized Signature</div>
        </div>
    </div>
</body>
</html>