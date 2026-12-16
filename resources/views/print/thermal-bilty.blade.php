<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thermal Bilty - {{ $bilty->manual_bilty_no }} ({{ $bilty->code }})</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        @page {
            size: 80mm auto;
            margin: 2mm 3mm;
        }
        body {
            font-family: 'Courier New', Courier, monospace, system-ui;
            font-size: 11px;
            line-height: 1.25;
            color: #000;
            background: #fff;
        }
        .ticket {
            width: 76mm;
            max-width: 80mm;
            margin: 0 auto;
            padding: 4px 2px;
        }
        .header {
            text-align: center;
            margin-bottom: 6px;
        }
        .title {
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .subtitle {
            font-size: 9.5px;
            font-weight: 700;
            margin-top: 1px;
        }
        .contacts {
            font-size: 8.5px;
            line-height: 1.2;
            margin-top: 2px;
        }
        .divider-double {
            border-top: 2px solid #000;
            border-bottom: 1px solid #000;
            height: 3px;
            margin: 5px 0;
        }
        .divider-single {
            border-top: 1px solid #000;
            margin: 4px 0;
        }
        .divider-dashed {
            border-top: 1px dashed #000;
            margin: 5px 0;
        }
        .row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 2px;
        }
        .row-left {
            font-weight: 700;
            font-size: 10px;
        }
        .row-right {
            font-size: 10.5px;
            text-align: right;
        }
        .bold {
            font-weight: 700;
        }
        .bilty-number-box {
            border: 2px solid #000;
            padding: 4px;
            text-align: center;
            margin: 4px 0;
            background: #fff;
        }
        .manual-no {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .code-no {
            font-size: 9px;
            font-weight: 700;
        }
        .section-title {
            font-weight: 700;
            font-size: 10px;
            text-transform: uppercase;
            border-bottom: 1px solid #000;
            margin: 4px 0 2px 0;
            padding-bottom: 1px;
        }
        .shortage-badge {
            background: #000;
            color: #fff;
            padding: 3px 5px;
            font-size: 10px;
            font-weight: 700;
            text-align: center;
            margin: 4px 0;
            text-transform: uppercase;
            border-radius: 2px;
        }
        .charges-table {
            width: 100%;
            margin: 3px 0;
            border-collapse: collapse;
        }
        .charges-table td {
            padding: 1px 0;
            font-size: 10px;
        }
        .charges-table td.amount {
            text-align: right;
            font-weight: 700;
        }
        .net-amount-box {
            border: 2px solid #000;
            padding: 5px;
            text-align: center;
            margin: 5px 0;
            background: #fff;
        }
        .net-amount-title {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .net-amount-value {
            font-size: 21px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .payment-pill {
            display: block;
            border: 1.5px solid #000;
            padding: 2px 4px;
            text-align: center;
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            margin: 4px 0;
        }
        .tear-off {
            margin-top: 12px;
            padding-top: 6px;
            border-top: 2px dashed #000;
            position: relative;
        }
        .tear-off-label {
            text-align: center;
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .signature-line {
            margin-top: 8px;
            display: flex;
            justify-content: space-between;
            font-size: 9.5px;
            font-weight: 700;
        }
        .screen-toolbar {
            display: flex;
            gap: 8px;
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
        .font-urdu {
            font-family: 'Noto Nastaliq Urdu', 'Jameel Noori Nastaleeq', 'Urdu Typesetting', Tahoma, sans-serif;
            line-height: 1.4;
        }
        @media screen {
            body {
                background: #e2e8f0;
                padding: 20px 10px;
            }
            .ticket {
                background: #fff;
                padding: 14px 12px;
                border: 1px solid #cbd5e1;
                border-radius: 4px;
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
            .ticket {
                box-shadow: none;
                border: none;
                padding: 0;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="ticket">
        <!-- Header -->
        <div class="header">
            @php
                $companyLogo = \App\Services\SettingService::get('company_logo');
            @endphp
            @if($companyLogo && \Illuminate\Support\Facades\Storage::disk('public')->exists($companyLogo))
                <img src="{{ \Illuminate\Support\Facades\Storage::url($companyLogo) }}" alt="Logo" style="max-height: 36px; max-width: 140px; margin: 0 auto 4px; display: block;">
            @endif
            <div class="title">{{ $settings['brand_name'] ?? 'Demo Delivery Logistics' }}</div>
            <div style="font-size: 8px; font-weight: 700; margin-top: 1px;">
                CEO: {{ $settings['ceo_name'] ?? 'Demo Administrator' }} • Co-Owner: {{ $settings['co_owner_name'] ?? 'Demo Operations' }}
            </div>
            <div class="contacts">
                <span>{{ $settings['office_address'] ?? 'Demo Logistics Hub, Main Commercial Road' }}</span><br>
                <strong>Contacts:</strong> {{ $settings['local_phone'] ?? '0300-0000000, 0311-0000000, 0322-0000000' }}
            </div>
        </div>

        <div class="divider-double"></div>

        <!-- Bilty Numbers -->
        <div class="bilty-number-box">
            <div class="code-no">BILTY NUMBER</div>
            <div class="manual-no"># {{ $bilty->manual_bilty_no }}</div>
        </div>

        <!-- Manifest & Trip Details -->
        <div class="row">
            <span class="row-left">DATE:</span>
            <span class="row-right bold">{{ $bilty->truckArrival && $bilty->truckArrival->arrival_date ? \Carbon\Carbon::parse($bilty->truckArrival->arrival_date)->format('d-M-Y') : now()->format('d-M-Y') }}</span>
        </div>
        <div class="row">
            <span class="row-left">TRUCK NO:</span>
            <span class="row-right bold">{{ $bilty->truckArrival->truck->truck_no ?? $bilty->truckArrival->truck_no ?? 'N/A' }}</span>
        </div>
        <div class="row">
            <span class="row-left">CHALLAN NO:</span>
            <span class="row-right">{{ $bilty->truckArrival->challan_no ?? 'N/A' }}</span>
        </div>
        <div class="row">
            <span class="row-left">ROUTE:</span>
            <span class="row-right bold">{{ $settings['sender_city'] ?? 'Lahore' }} ➔ {{ $settings['receiver_city'] ?? 'Gujranwala' }}</span>
        </div>

        <div class="divider-single"></div>

        <!-- Consignee / Customer Details -->
        <div class="section-title">CONSIGNEE / CUSTOMER</div>
        @if($bilty->party)
            <div class="row">
                <span class="row-left">PARTY:</span>
                <span class="row-right bold font-urdu" dir="auto">{{ $bilty->party->name }}</span>
            </div>
            @if($bilty->receiver_name && $bilty->receiver_name !== $bilty->party->name)
            <div class="row">
                <span class="row-left">RECEIVER:</span>
                <span class="row-right bold font-urdu" dir="auto">{{ $bilty->receiver_name }}</span>
            </div>
            @endif
            @if($bilty->receiver_phone || $bilty->party->phone)
            <div class="row">
                <span class="row-left">PHONE:</span>
                <span class="row-right bold">{{ $bilty->receiver_phone ?: $bilty->party->phone }}</span>
            </div>
            @endif
        @else
            <div class="row">
                <span class="row-left">CUSTOMER:</span>
                <span class="row-right bold font-urdu" dir="auto">{{ $bilty->receiver_name }}</span>
            </div>
            @if($bilty->receiver_phone)
            <div class="row">
                <span class="row-left">PHONE:</span>
                <span class="row-right bold">{{ $bilty->receiver_phone }}</span>
            </div>
            @endif
        @endif
        @if($bilty->receiver_address)
        <div class="row">
            <span class="row-left">ADDRESS:</span>
            <span class="row-right font-urdu" dir="auto">{{ $bilty->receiver_address }}</span>
        </div>
        @endif
        @if($bilty->sender_name)
        <div class="row">
            <span class="row-left">SENDER:</span>
            <span class="row-right font-urdu" dir="auto">{{ $bilty->sender_name }}</span>
        </div>
        @endif

        <div class="divider-single"></div>

        <!-- Packages & Shortage Check -->
        <div class="section-title">CARGO & PACKAGES</div>
        <div class="row">
            <span class="row-left">ITEM:</span>
            <span class="row-right bold font-urdu" dir="auto">{{ $bilty->item_name }}</span>
        </div>
        @if($bilty->weight)
        <div class="row">
            <span class="row-left">WEIGHT:</span>
            <span class="row-right bold font-mono">{{ $bilty->weight }}</span>
        </div>
        @endif
        <div class="row">
            <span class="row-left">BOOKED PKGS:</span>
            <span class="row-right bold">{{ $bilty->booked_packages }}</span>
        </div>
        <div class="row">
            <span class="row-left">RECEIVED PKGS:</span>
            <span class="row-right bold">{{ $bilty->received_packages }}</span>
        </div>

        @php
            $shortage = $bilty->shortage_packages > 0 ? $bilty->shortage_packages : max(0, $bilty->booked_packages - $bilty->received_packages);
        @endphp

        @if($shortage > 0)
        <div class="shortage-badge">
            ⚠️ SHORTAGE ALERT: {{ $shortage }} PKGS MISSING
        </div>
        @endif

        <div class="divider-single"></div>

        <!-- Charges Breakdown -->
        <table class="charges-table">
            <tr>
                <td>1. Total Freight (Inward):</td>
                <td class="amount">Rs. {{ number_format((float)$bilty->freight_amount, 2) }}</td>
            </tr>
            <tr>
                <td>2. Unloading / Labour Cost:</td>
                <td class="amount">Rs. {{ number_format((float)$bilty->labour_amount, 2) }}</td>
            </tr>
            <tr>
                <td>3. Local Delivery Cost:</td>
                <td class="amount">Rs. {{ number_format((float)$bilty->other_charges, 2) }}</td>
            </tr>
            <tr style="border-top: 1px solid #000; font-weight: 700;">
                <td>4. Total / Net Charges:</td>
                <td class="amount">Rs. {{ number_format((float)$bilty->net_amount, 2) }}</td>
            </tr>
        </table>

        <!-- Prominent Cash to Collect -->
        <div class="net-amount-box">
            <div class="net-amount-title">
                @if($bilty->payment_type === 'to_pay')
                    CASH TO COLLECT (NET)
                @elseif($bilty->payment_type === 'paid')
                    PAID AMOUNT (PRE-PAID)
                @else
                    MONTHLY ACCOUNT DEBIT
                @endif
            </div>
            <div class="net-amount-value">
                Rs. {{ number_format((float)$bilty->net_amount, 2) }}
            </div>
            @if($bilty->paid_amount > 0 && $bilty->paid_amount < $bilty->net_amount)
            <div style="font-size: 10px; font-weight: 700; margin-top: 2px;">
                PAID: Rs. {{ number_format((float)$bilty->paid_amount, 2) }} | BALANCE: Rs. {{ number_format((float)$bilty->balance_amount, 2) }}
            </div>
            @endif
        </div>

        <!-- Payment Mode Badge -->
        <div class="payment-pill">
            @if($bilty->payment_type === 'to_pay')
                ★ CASH ON DELIVERY (TO PAY) ★
            @elseif($bilty->payment_type === 'paid')
                ✓ PRE-PAID (DO NOT COLLECT)
            @else
                ☷ MONTHLY CREDIT ACCOUNT
            @endif
        </div>

        @php
            $assignedStaff = null;
            if ($bilty->relationLoaded('deliveryAssignments')) {
                $lastAssignment = $bilty->deliveryAssignments->last();
                if ($lastAssignment && $lastAssignment->relationLoaded('staff')) {
                    $assignedStaff = $lastAssignment->staff->pluck('name')->join(', ');
                }
            }
        @endphp

        @if($assignedStaff)
        <div class="row" style="margin-top: 4px;">
            <span class="row-left">DELIVERY STAFF:</span>
            <span class="row-right bold font-urdu" dir="auto">{{ $assignedStaff }}</span>
        </div>
        @endif

        <div class="row" style="font-size: 8px; margin-top: 6px;">
            <span>Printed: {{ now()->format('d/m/Y h:i A') }}</span>
            <span>Operator: {{ auth()->user()->name ?? 'System' }}</span>
        </div>

        <!-- Lower Tear-Off Counterfoil -->
        <div class="tear-off">
            <div class="tear-off-label" style="text-align: center; margin-bottom: 6px; line-height: 1.4;">
                <div style="letter-spacing: 1px; font-weight: 700; font-size: 10px;">- - - - - - - - - - - - - - - - - - - - - - - - - - - - - - ✂</div>
                <div style="font-size: 9px; font-weight: 700; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.5px;">TEAR-OFF COUNTERFOIL (RETURN TO CASHIER)</div>
            </div>
            <div class="row">
                <span class="row-left">MANUAL BILTY:</span>
                <span class="row-right bold">#{{ $bilty->manual_bilty_no }}</span>
            </div>
            <div class="row">
                <span class="row-left">CONSIGNEE:</span>
                <span class="row-right bold font-urdu" dir="auto">{{ \Illuminate\Support\Str::limit($bilty->receiver_name, 22) }}</span>
            </div>
            <div class="row">
                <span class="row-left">CASH COLLECTED:</span>
                <span class="row-right bold">Rs. {{ number_format((float)$bilty->net_amount, 2) }}</span>
            </div>

            <div class="signature-line" style="margin-top: 12px;">
                <span>Customer Sign: ________________</span>
            </div>
            <div class="signature-line">
                <span>Receiver CNIC: ________________</span>
            </div>
            <div class="signature-line">
                <span>Delivery Date: _________________</span>
            </div>
            <div class="signature-line">
                <span>Delivery Boy Sign: ____________</span>
            </div>
        </div>
    </div>
</body>
</html>
