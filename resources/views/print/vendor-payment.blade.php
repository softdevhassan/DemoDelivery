<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Payment Voucher - {{ $payment->code }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        @page { size: A5 landscape; margin: 10mm; }
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 11px;
            color: #000;
            background: #fff;
            line-height: 1.4;
        }
        .container {
            border: 2px solid #000;
            padding: 15px;
            border-radius: 4px;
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
            font-size: 16px;
            font-weight: 800;
            text-transform: uppercase;
        }
        .sub-title {
            font-size: 10px;
            color: #333;
        }
        .voucher-title {
            display: inline-block;
            background: #000;
            color: #fff;
            padding: 3px 8px;
            font-weight: 700;
            font-size: 11px;
            border-radius: 2px;
            margin-top: 4px;
            text-transform: uppercase;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }
        .meta-row {
            display: flex;
            margin-bottom: 4px;
        }
        .meta-label {
            width: 120px;
            font-weight: 600;
            color: #444;
        }
        .meta-value {
            flex: 1;
            font-weight: 700;
        }
        .amount-box {
            border: 2px dashed #000;
            background: #f8fafc;
            padding: 10px 15px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .amount-number {
            font-size: 18px;
            font-weight: 800;
            font-family: monospace;
        }
        .signatures {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 40px;
            text-align: center;
        }
        .sig-line {
            border-top: 1px solid #000;
            padding-top: 4px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
        }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 15px; text-align: right;">
        <button onclick="window.print()" style="padding: 6px 14px; background: #000; color: #fff; border: 0; cursor: pointer; border-radius: 4px; font-weight: bold;">
            🖨 Print Voucher
        </button>
    </div>

    <div class="container">
        <div class="header">
            <div>
                <h1 class="company-title">DEMO DELIVERY LOGISTICS</h1>
                <p class="sub-title">Demo Logistics Hub, Main Commercial Road</p>
                <p class="sub-title">CEO: Demo Administrator • Co-Owner: Demo Operations • Tel: 0300-0000000, 0311-0000000, 0322-0000000</p>
            </div>
            <div style="text-align: right;">
                <div class="voucher-title">VENDOR PAYMENT VOUCHER</div>
                <p style="font-family: monospace; font-weight: bold; margin-top: 4px;">{{ $payment->code }}</p>
                <p style="font-size: 10px;">Date: {{ $payment->payment_date ? $payment->payment_date->format('d-M-Y') : date('d-M-Y') }}</p>
            </div>
        </div>

        <div class="meta-grid">
            <div>
                <div class="meta-row">
                    <span class="meta-label">Paid To (Vendor):</span>
                    <span class="meta-value">{{ $payment->vendor->name }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Vendor City:</span>
                    <span class="meta-value">{{ $payment->vendor->city ?? 'Main Station' }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Vendor Account:</span>
                    <span class="meta-value" style="font-family: monospace;">{{ $payment->vendor->account?->code ?? '2010' }}</span>
                </div>
            </div>
            <div>
                <div class="meta-row">
                    <span class="meta-label">Payment Source:</span>
                    <span class="meta-value">{{ $payment->paymentAccount->name ?? 'Cash Counter' }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Payment Method:</span>
                    <span class="meta-value">{{ $payment->payment_method }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Reference / Slip #:</span>
                    <span class="meta-value" style="font-family: monospace;">{{ $payment->reference_no ?? '—' }}</span>
                </div>
            </div>
        </div>

        @if($payment->notes)
            <div style="margin-bottom: 12px; font-size: 10px; color: #333;">
                <strong>Description / Notes:</strong> {{ $payment->notes }}
            </div>
        @endif

        <div class="amount-box">
            <div>
                <span style="font-size: 10px; text-transform: uppercase; font-weight: bold; color: #555;">Net Amount Disbursed:</span>
            </div>
            <div class="amount-number">
                Rs. {{ number_format((float) $payment->amount, 2) }}
            </div>
        </div>

        <div class="signatures">
            <div class="sig-line">Prepared By</div>
            <div class="sig-line">Accountant Approval</div>
            <div class="sig-line">Vendor / Receiver Signature</div>
        </div>
    </div>
</body>
</html>

