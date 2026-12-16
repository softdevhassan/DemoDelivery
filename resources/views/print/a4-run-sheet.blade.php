<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Run Sheet - {{ $staff->name ?? ($arrival->code ?? 'Gate Pass') }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        @page {
            size: A4 portrait;
            margin: 8mm;
        }
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #000000;
            background: #fff;
            line-height: 1.3;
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
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .company-title {
            font-size: 19px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #000000;
        }
        .sheet-title {
            font-size: 12px;
            font-weight: 700;
            color: #000000;
            text-transform: uppercase;
            margin-top: 2px;
        }
        .contacts {
            font-size: 9.5px;
            color: #000000;
            text-align: right;
            line-height: 1.35;
        }
        .staff-card {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 12px;
            margin-bottom: 10px;
            font-size: 11px;
        }
        .meta-item {
            display: flex;
            flex-direction: column;
        }
        .meta-label {
            font-size: 9px;
            font-weight: 700;
            color: #000000;
            text-transform: uppercase;
        }
        .meta-value {
            font-weight: 700;
            color: #000000;
        }
        .run-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        .run-table th {
            background: #000000;
            color: #fff;
            padding: 6px 4px;
            text-align: left;
            font-weight: 700;
            font-size: 9px;
            text-transform: uppercase;
            border: 1px solid #000000;
        }
        .run-table td {
            padding: 5px 4px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
            color: #000000;
        }
        .run-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: 700; }
        .font-urdu {
            font-family: 'Noto Nastaliq Urdu', 'Jameel Noori Nastaleeq', 'Urdu Typesetting', Tahoma, sans-serif;
            line-height: 1.3;
        }
        .badge {
            display: inline-block;
            padding: 1px 4px;
            font-size: 8.5px;
            font-weight: 700;
            border-radius: 2px;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .badge-to-pay { background: #fee2e2; color: #000000; border: 1px solid #000000; }
        .badge-paid { background: #dcfce7; color: #000000; border: 1px solid #000000; }
        .badge-credit { background: #e0e7ff; color: #000000; border: 1px solid #000000; }
        .totals-row td {
            background: #e2e8f0;
            font-weight: 700;
            border-top: 2px solid #000000;
            border-bottom: 2px solid #000000;
            font-size: 11px;
            color: #000000;
        }
        .recon-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 15px;
            margin-top: 15px;
            page-break-inside: avoid;
        }
        .recon-box {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 12px;
            background: #f8fafc;
        }
        .recon-title {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            color: #000000;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 3px;
            margin-bottom: 6px;
        }
        .recon-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
            font-size: 10.5px;
        }
        .signatures-section {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 25px;
            page-break-inside: avoid;
        }
        .sig-box {
            border-top: 1px solid #000000;
            padding-top: 4px;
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
                padding: 20px;
                border: 1px solid #cbd5e1;
                border-radius: 4px;
                max-width: 950px;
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
                    <div class="sheet-title">DAILY DELIVERY RUN SHEET & WAREHOUSE GATE PASS ({{ $settings['receiver_city'] ?? 'Gujranwala' }})</div>
                </div>
            </div>
            <div class="contacts">
                <strong>{{ $settings['receiver_city'] ?? 'Gujranwala' }} Office:</strong> {{ $settings['office_address'] ?? 'Demo Logistics Hub, Main Commercial Road' }}<br>
                <strong>Helpline / Contacts:</strong> {{ $settings['local_phone'] ?? '0300-0000000, 0311-0000000, 0322-0000000' }}<br>
                <strong>Date & Time:</strong> {{ now()->format('d-M-Y h:i A') }}<br>
                <strong>Gate Pass Ref:</strong> {{ $sheetCode ?? 'RS-'.now()->format('ymd-His') }}
            </div>
        </div>

        <!-- Staff / Route Meta -->
        <div class="staff-card">
            <div class="meta-item">
                <span class="meta-label">Delivery Staff Member:</span>
                <span class="meta-value font-urdu" dir="auto">{{ $staff->name ?? 'Multiple Staff / General Run' }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Contact Mobile:</span>
                <span class="meta-value">{{ $staff->phone ?? 'N/A' }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Assigned Vehicle:</span>
                <span class="meta-value">{{ $staff->vehicle_type ?? 'Bike / Van' }} ({{ $staff->vehicle_reg_no ?? 'No Reg' }})</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Staff CNIC:</span>
                <span class="meta-value">{{ $staff->cnic ?? 'On File' }}</span>
            </div>
        </div>

        <!-- Consignment Run Table -->
        <table class="run-table">
            <thead>
                <tr>
                    <th style="width: 25px;" class="text-center">#</th>
                    <th style="width: 70px;">Bilty #</th>
                    <th style="width: 140px;">Consignee & Phone</th>
                    <th>Delivery Address</th>
                    <th style="width: 110px;">Item & Pkgs</th>
                    <th style="width: 75px;" class="text-right">Cash To Collect</th>
                    <th style="width: 60px;" class="text-center">Payment</th>
                    <th style="width: 100px;" class="text-center">Customer Sign & CNIC</th>
                    <th style="width: 60px;" class="text-center">Cashier Check</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $totalPkgs = 0;
                    $totalCashToCollect = 0;
                    $toPayCount = 0;
                @endphp

                @forelse($bilties as $idx => $bilty)
                    @php
                        $totalPkgs += $bilty->received_packages;
                        $cashDue = ($bilty->payment_type === 'to_pay') ? (float)$bilty->balance_amount : 0;
                        if ($bilty->payment_type === 'to_pay') {
                            $totalCashToCollect += $cashDue;
                            $toPayCount++;
                        }
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>
                            <strong style="font-size: 11px;">#{{ $bilty->manual_bilty_no }}</strong>
                        </td>
                        <td>
                            <strong class="font-urdu" dir="auto">{{ $bilty->receiver_name }}</strong>
                            @if($bilty->receiver_phone)
                                <div style="font-size: 9.5px; font-weight: 700; color: #000000;">{{ $bilty->receiver_phone }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="font-urdu" dir="auto">{{ $bilty->receiver_address ?? 'Local Delivery' }}</span>
                        </td>
                        <td>
                            <span class="font-urdu" dir="auto">{{ $bilty->item_name }}</span>
                            <div style="font-weight: 700; color: #000000;">
                                {{ $bilty->received_packages }} Pkgs
                                @if($bilty->shortage_packages > 0)
                                    <span style="color: #dc2626;">(-{{ $bilty->shortage_packages }} short)</span>
                                @endif
                            </div>
                        </td>
                        <td class="text-right font-bold" style="font-size: 11px;">
                            @if($bilty->payment_type === 'to_pay')
                                Rs. {{ number_format($cashDue, 2) }}
                            @else
                                <span style="color: #000000; font-size: 9px;">Rs. 0.00</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($bilty->payment_type === 'to_pay')
                                <span class="badge badge-to-pay">COD</span>
                            @elseif($bilty->payment_type === 'paid')
                                <span class="badge badge-paid">PAID</span>
                            @else
                                <span class="badge badge-credit">CREDIT</span>
                            @endif
                        </td>
                        <td style="font-size: 8px; height: 35px; vertical-align: bottom; border-bottom: 1px dashed #000000;">
                            Sign: ______________<br>
                            CNIC: ______________
                        </td>
                        <td class="text-center" style="font-size: 9px; color: #000000;">
                            [ &nbsp; ]
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 20px; color: #000000;">
                            No consignments assigned for this run sheet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="totals-row">
                    <td colspan="4" class="text-right">TOTAL ({{ count($bilties) }} CONSIGNMENTS):</td>
                    <td>{{ $totalPkgs }} Packages</td>
                    <td class="text-right font-bold">Rs. {{ number_format($totalCashToCollect, 2) }}</td>
                    <td colspan="3">&nbsp;</td>
                </tr>
            </tfoot>
        </table>

        <!-- Cash Reconciliation & Instructions -->
        <div class="recon-section">
            <div class="recon-box">
                <div class="recon-title">Staff Delivery Guidelines & Instructions</div>
                <ol style="margin-left: 15px; font-size: 9.5px; color: #000000; line-height: 1.4;">
                    <li>Collect the exact cash amount indicated before releasing packages for COD consignments.</li>
                    <li>Always obtain the customer's signature and CNIC on the tear-off counterfoil or this run sheet.</li>
                    <li>If customer rejects delivery or is unavailable, note the reason and return parcel intact to warehouse.</li>
                    <li>All collected cash and signed run sheets must be surrendered to the cashier upon return.</li>
                </ol>
            </div>
            <div class="recon-box">
                <div class="recon-title">Cash & Return Reconciliation</div>
                <div class="recon-row">
                    <span>Total Cash to Collect:</span>
                    <strong>Rs. {{ number_format($totalCashToCollect, 2) }}</strong>
                </div>
                <div class="recon-row">
                    <span>Cash Handed to Cashier:</span>
                    <span>Rs. _________________</span>
                </div>
                <div class="recon-row">
                    <span>Parcels Returned Undelivered:</span>
                    <span>________ Pkgs</span>
                </div>
                <div class="recon-row">
                    <span>Cash Difference / Short:</span>
                    <span>Rs. _________________</span>
                </div>
            </div>
        </div>

        <!-- Signatures -->
        <div class="signatures-section">
            <div class="sig-box">
                Delivery Staff Signature
            </div>
            <div class="sig-box">
                Warehouse Dispatcher / Security
            </div>
            <div class="sig-box">
                Cashier Receiving & Settlement
            </div>
        </div>
    </div>
</body>
</html>
