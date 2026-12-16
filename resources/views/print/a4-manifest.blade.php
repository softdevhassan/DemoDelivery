<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Truck Challan - {{ $arrival->challan_no ?? $arrival->code }} (Demo Delivery)</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        @page {
            size: A4 landscape;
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
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #000000;
        }
        .manifest-title {
            font-size: 13px;
            font-weight: 700;
            color: #000000;
            text-transform: uppercase;
            margin-top: 2px;
        }
        .hub-contacts {
            font-size: 10px;
            color: #000000;
            text-align: right;
            line-height: 1.4;
        }
        .meta-card {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 6px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 12px;
            margin-bottom: 10px;
            font-size: 10.5px;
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
        .bilty-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        .bilty-table th {
            background: #000000;
            color: #fff;
            padding: 6px 4px;
            text-align: left;
            font-weight: 700;
            font-size: 9px;
            text-transform: uppercase;
            border: 1px solid #000000;
        }
        .bilty-table td {
            padding: 4px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
            color: #000000;
        }
        .bilty-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: 700; }
        .shortage-alert {
            background: #fee2e2;
            color: #b91c1c;
            font-weight: 700;
            padding: 1px 3px;
            border-radius: 2px;
            display: inline-block;
        }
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
            font-size: 10.5px;
            color: #000000;
        }
        .signatures-section {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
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
                max-width: 1200px;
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
                    <div class="company-title">{{ $settings['brand_name'] ?? 'Demo Delivery Logistics' }}<!-- ASAD GOODS TRANSPORT CO. --></div>
                    <div style="font-size: 10px; font-weight: 700; color: #334155;">CEO: {{ $settings['ceo_name'] ?? 'Demo Administrator' }} • Co-Owner: {{ $settings['co_owner_name'] ?? 'Demo Operations' }}</div>
                    <div class="manifest-title">INWARD TRUCK CHALLAN & GOODS REGISTER ({{ $settings['sender_city'] ?? 'Lahore' }} ➔ {{ $settings['receiver_city'] ?? 'Gujranwala' }})</div>
                </div>
            </div>
            <div class="hub-contacts">
                <strong>{{ $settings['receiver_city'] ?? 'Gujranwala' }} Delivery Office:</strong> {{ $settings['office_address'] ?? 'Demo Logistics Hub, Main Commercial Road' }}<br>
                <strong>Helpline / Contacts:</strong> {{ $settings['local_phone'] ?? '0300-0000000, 0311-0000000, 0322-0000000' }}<br>
                <strong>Generated On:</strong> {{ now()->format('d-M-Y h:i A') }} | <strong>Operator:</strong> {{ auth()->user()->name ?? 'System' }}
            </div>
        </div>

        <!-- Meta Summary Box -->
        <div class="meta-card">
            <div class="meta-item">
                <span class="meta-label">Voucher / Code:</span>
                <span class="meta-value">{{ $arrival->challan_no ?? 'Inward' }} ({{ $arrival->code }})</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Arrival Date:</span>
                <span class="meta-value">{{ $arrival->arrival_date ? \Carbon\Carbon::parse($arrival->arrival_date)->format('d-M-Y') : now()->format('d-M-Y') }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Truck Number:</span>
                <span class="meta-value">{{ $arrival->truck->truck_no ?? $arrival->truck_no ?? 'N/A' }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Voucher Date / No:</span>
                <span class="meta-value">{{ $arrival->challan_no ?? 'N/A' }}</span>
            </div>

            <div class="meta-item">
                <span class="meta-label">Driver Name:</span>
                <span class="meta-value">{{ $arrival->driver_name ?? ($arrival->truck->driver_name ?? 'N/A') }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Driver Phone:</span>
                <span class="meta-value">{{ $arrival->driver_phone ?? ($arrival->truck->driver_phone ?? 'N/A') }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Transporter / Fleet:</span>
                <span class="meta-value">{{ $arrival->truck->transporter_name ?? 'Demo Delivery Fleet' }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Route / Status:</span>
                <span class="meta-value">{{ $arrival->origin_station ?? 'Lahore' }} ➔ Local Hub ({{ ucfirst($arrival->status) }})</span>
            </div>
        </div>

        <!-- Bilty Table -->
        <table class="bilty-table">
            <thead>
                <tr>
                    <th style="width: 25px;" class="text-center">#</th>
                    <th style="width: 70px;">Bilty #</th>
                    <th style="width: 130px;">Receiver Name</th>
                    <th style="width: 100px;">Sender Name</th>
                    <th style="width: 40px;" class="text-center">Book</th>
                    <th style="width: 40px;" class="text-center">Rcvd</th>
                    <th style="width: 35px;" class="text-center">Short</th>
                    <th>Cargo Item</th>
                    <th style="width: 50px;" class="text-center">Weight</th>
                    <th style="width: 65px;" class="text-right">Total Freight</th>
                    <th style="width: 55px;" class="text-right">Labour</th>
                    <th style="width: 65px;" class="text-right">Total Net</th>
                    <th style="width: 85px;">Phone</th>
                    <th style="width: 60px;" class="text-center">Payment</th>
                    <th style="width: 65px;" class="text-center">Delivery</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $totalBooked = 0;
                    $totalReceived = 0;
                    $totalShortage = 0;
                    $totalFreight = 0;
                    $totalLabour = 0;
                    $totalOther = 0;
                    $totalNet = 0;
                @endphp

                @forelse($arrival->bilties as $idx => $bilty)
                    @php
                        $short = $bilty->shortage_packages > 0 ? $bilty->shortage_packages : max(0, $bilty->booked_packages - $bilty->received_packages);
                        $totalBooked += $bilty->booked_packages;
                        $totalReceived += $bilty->received_packages;
                        $totalShortage += $short;
                        $totalFreight += (float)$bilty->freight_amount;
                        $totalLabour += (float)$bilty->labour_amount;
                        $totalOther += (float)$bilty->other_charges;
                        $totalNet += (float)$bilty->net_amount;

                        $staffNames = null;
                        if ($bilty->relationLoaded('deliveryAssignments')) {
                            $lastAssign = $bilty->deliveryAssignments->last();
                            if ($lastAssign && $lastAssign->relationLoaded('staff')) {
                                $staffNames = $lastAssign->staff->pluck('name')->join(', ');
                            }
                        }
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>
                            <strong style="font-size: 11px;">#{{ $bilty->manual_bilty_no }}</strong>
                        </td>
                        <td>
                            <strong class="font-urdu" dir="auto">{{ $bilty->receiver_name }}</strong>
                            @if($bilty->party)
                                <div class="font-urdu" dir="auto" style="font-size: 8px; color: #000000;">({{ $bilty->party->name }})</div>
                            @endif
                        </td>
                        <td class="font-urdu" dir="auto">{{ $bilty->sender_name ?: '—' }}</td>
                        <td class="text-center font-bold">{{ $bilty->booked_packages }}</td>
                        <td class="text-center font-bold">{{ $bilty->received_packages }}</td>
                        <td class="text-center">
                            @if($short > 0)
                                <span class="shortage-alert">-{{ $short }}</span>
                            @else
                                <span style="color: #000000;">0</span>
                            @endif
                        </td>
                        <td class="font-urdu" dir="auto">{{ $bilty->item_name }}</td>
                        <td class="text-center font-mono" style="font-size: 8.5px;">{{ $bilty->weight ?: '—' }}</td>
                        <td class="text-right">{{ number_format((float)$bilty->freight_amount, 2) }}</td>
                        <td class="text-right">{{ number_format((float)$bilty->labour_amount, 2) }}</td>
                        <td class="text-right font-bold">{{ number_format((float)$bilty->net_amount, 2) }}</td>
                        <td style="font-size: 8.5px;">{{ $bilty->receiver_phone ?? '—' }}</td>
                        <td class="text-center">
                            @if($bilty->payment_type === 'to_pay')
                                <span class="badge badge-to-pay">To Pay</span>
                            @elseif($bilty->payment_type === 'paid')
                                <span class="badge badge-paid">Paid</span>
                            @else
                                <span class="badge badge-credit">Credit</span>
                            @endif
                        </td>
                        <td class="text-center" style="font-size: 8.5px; white-space: nowrap;">
                            <span class="badge" style="border: 1px solid #000000; color: #000000;">{{ str_replace('_', ' ', ucfirst($bilty->delivery_status)) }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="15" class="text-center" style="padding: 20px; color: #000000;">
                            No consignments registered under this truck manifest.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="totals-row">
                    <td colspan="4" class="text-right">TOTAL ({{ count($arrival->bilties) }} BILTIES):</td>
                    <td class="text-center font-bold">{{ $totalBooked }}</td>
                    <td class="text-center font-bold">{{ $totalReceived }}</td>
                    <td class="text-center font-bold">{{ $totalShortage > 0 ? "-{$totalShortage}" : '0' }}</td>
                    <td colspan="2"></td>
                    <td class="text-right font-bold">{{ number_format($totalFreight, 2) }}</td>
                    <td class="text-right font-bold">{{ number_format($totalLabour, 2) }}</td>
                    <td class="text-right font-bold">{{ number_format($totalNet, 2) }}</td>
                    <td colspan="3"></td>
                </tr>
            </tfoot>
        </table>
                    <td class="text-center font-bold" style="color: {{ $totalShortage > 0 ? '#b91c1c' : 'inherit' }};">
                        {{ $totalShortage > 0 ? '-'.$totalShortage : '0' }}
                    </td>
                    <td class="text-right font-bold">{{ number_format($totalFreight, 2) }}</td>
                    <td class="text-right font-bold">{{ number_format($totalLabour, 2) }}</td>
                    <td class="text-right font-bold">{{ number_format($totalOther, 2) }}</td>
                    <td class="text-right font-bold" style="font-size: 12px;">Rs. {{ number_format($totalNet, 2) }}</td>
                    <td colspan="3">&nbsp;</td>
                </tr>
            </tfoot>
        </table>

        <!-- Payments Transaction History By Date -->
        @php
            $onSpotPaid = (float) ($arrival->driver_paid_amount ?? 0);
            $vendorPaymentsList = $arrival->vendorPayments ?? collect();
            $vendorPaidTotal = (float) $vendorPaymentsList->sum('amount');
            $totalRentPayable = (float) ($arrival->driver_rent_amount ?? $arrival->total_truck_rent ?? 0);
            $remainingBalance = max(0.0, round($totalRentPayable - $onSpotPaid - $vendorPaidTotal, 2));
        @endphp
        <div style="margin-top: 14px; border: 1.5px solid #000000; padding: 8px 10px; background: #ffffff; page-break-inside: avoid;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; border-bottom: 1.5px solid #000000; padding-bottom: 4px; margin-bottom: 6px;">
                Payments Transaction History By Date
            </div>
            <table style="width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 8px;">
                <thead>
                    <tr>
                        <th style="background: #f1f5f9; color: #000; border: 1px solid #000; padding: 4px 6px; text-align: left; font-size: 9px; text-transform: uppercase;">Date</th>
                        <th style="background: #f1f5f9; color: #000; border: 1px solid #000; padding: 4px 6px; text-align: left; font-size: 9px; text-transform: uppercase;">Description / Method</th>
                        <th style="background: #f1f5f9; color: #000; border: 1px solid #000; padding: 4px 6px; text-align: right; font-size: 9px; text-transform: uppercase;">Amount (PKR)</th>
                    </tr>
                </thead>
                <tbody>
                    @if($onSpotPaid > 0)
                        <tr>
                            <td style="border: 1px solid #000; padding: 4px 6px;">{{ $arrival->arrival_date ? \Carbon\Carbon::parse($arrival->arrival_date)->format('d-M-Y') : ($arrival->created_at ? $arrival->created_at->format('d-M-Y') : '-') }}</td>
                            <td style="border: 1px solid #000; padding: 4px 6px;">On-Spot Paid (Gate Cash Advance)</td>
                            <td style="border: 1px solid #000; padding: 4px 6px; text-align: right; font-family: ui-monospace, monospace; font-weight: 700;">Rs. {{ number_format($onSpotPaid, 2) }}</td>
                        </tr>
                    @endif
                    @foreach($vendorPaymentsList as $vp)
                        <tr>
                            <td style="border: 1px solid #000; padding: 4px 6px;">{{ $vp->payment_date ? \Carbon\Carbon::parse($vp->payment_date)->format('d-M-Y') : '-' }}</td>
                            <td style="border: 1px solid #000; padding: 4px 6px;">Vendor Payment ({{ ucfirst(str_replace('_', ' ', $vp->payment_method ?? 'Cash')) }})</td>
                            <td style="border: 1px solid #000; padding: 4px 6px; text-align: right; font-family: ui-monospace, monospace; font-weight: 700;">Rs. {{ number_format((float) $vp->amount, 2) }}</td>
                        </tr>
                    @endforeach
                    @if($onSpotPaid <= 0 && $vendorPaymentsList->isEmpty())
                        <tr>
                            <td colspan="3" style="border: 1px solid #000; padding: 5px 6px; text-align: center; color: #475569;">No payments recorded yet.</td>
                        </tr>
                    @endif
                </tbody>
            </table>
            <div style="display: flex; justify-content: space-between; align-items: center; border: 1.5px solid #000000; background: #f8fafc; padding: 6px 10px;">
                <span style="font-size: 11px; font-weight: 700; text-transform: uppercase;">Remaining Balance:</span>
                <span style="font-family: ui-monospace, monospace; font-size: 14px; font-weight: 700; color: {{ $remainingBalance <= 0 ? '#166534' : '#b91c1c' }};">
                    Rs. {{ number_format($remainingBalance, 2) }}
                </span>
            </div>
        </div>

        <!-- Signatures Section -->
        <div class="signatures-section">
            <div class="sig-box">
                Unloading Supervisor
            </div>
            <div class="sig-box">
                Warehouse Manager
            </div>
            <div class="sig-box">
                Driver Receiving (Origin)
            </div>
            <div class="sig-box">
                Cashier / Accounts Officer
            </div>
        </div>
    </div>
</body>
</html>
