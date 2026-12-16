<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Challan - {{ $manifest->challan_no ?? $manifest->code }} (Demo Delivery)</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        @page {
            size: A4 portrait;
            margin: 8mm 10mm;
        }
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #000000;
            background: #ffffff;
            line-height: 1.35;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .page {
            width: 100%;
            max-width: 800px;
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
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #000000;
            line-height: 1.2;
        }
        .challan-title {
            font-size: 13px;
            font-weight: 800;
            color: #000000;
            text-transform: uppercase;
            margin-top: 3px;
            letter-spacing: 0.5px;
        }
        .hub-contacts {
            font-size: 9.5px;
            color: #000000;
            text-align: right;
            line-height: 1.35;
        }
        .driver-meta-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 6px;
            border: 1.5px solid #000000;
            background: #f8fafc;
            padding: 8px 10px;
            margin-bottom: 10px;
            font-size: 10.5px;
        }
        .meta-col {
            display: flex;
            flex-direction: column;
        }
        .meta-label {
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #334155;
            letter-spacing: 0.3px;
        }
        .meta-value {
            font-size: 11px;
            font-weight: 700;
            color: #000000;
            margin-top: 1px;
        }
        .driver-payout-box {
            display: grid;
            grid-template-columns: 1.2fr 1fr 1.8fr;
            gap: 8px;
            border: 2px solid #000000;
            background: #ffffff;
            padding: 8px 12px;
            margin-bottom: 12px;
            align-items: center;
        }
        .payout-card {
            display: flex;
            flex-direction: column;
        }
        .payout-label {
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            color: #000000;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .payout-amount {
            font-size: 18px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 800;
            color: #000000;
            margin-top: 2px;
        }
        .cargo-count-text {
            font-size: 13px;
            font-weight: 700;
            color: #000000;
            margin-top: 2px;
        }
        .payout-notes {
            font-size: 10px;
            color: #1e293b;
            line-height: 1.3;
            margin-top: 2px;
        }
        .manifest-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-bottom: 15px;
        }
        .manifest-table th {
            background: #000000;
            color: #ffffff;
            padding: 5px 6px;
            text-align: left;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border: 1px solid #000000;
        }
        .manifest-table td {
            padding: 5px 6px;
            border: 1px solid #000000;
            vertical-align: middle;
            color: #000000;
        }
        .manifest-table tr:nth-child(even) td {
            background: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
        .font-bold { font-weight: 700; }
        .totals-row td {
            background: #e2e8f0 !important;
            font-weight: 800;
            border-top: 2px solid #000000;
            border-bottom: 2px solid #000000;
            font-size: 10.5px;
        }
        .acknowledgment {
            border: 1px dashed #000000;
            padding: 6px 10px;
            margin-bottom: 18px;
            background: #fafafa;
            font-size: 9.5px;
            line-height: 1.4;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .urdu-text {
            font-family: 'Noto Nastaliq Urdu', 'Jameel Noori Nastaleeq', 'Urdu Typesetting', Tahoma, sans-serif;
            font-size: 10px;
            direction: rtl;
        }
        .signatures-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 25px;
            page-break-inside: avoid;
        }
        .sig-box {
            border-top: 1.5px solid #000000;
            padding-top: 6px;
            text-align: center;
            font-size: 10px;
            font-weight: 700;
            color: #000000;
        }
        .sig-sub {
            font-size: 8.5px;
            font-weight: 500;
            color: #475569;
            margin-top: 2px;
        }

        @media screen {
            body {
                background: #e2e8f0;
                padding: 20px;
            }
            .page {
                background: #ffffff;
                padding: 24px;
                border: 1px solid #cbd5e1;
                border-radius: 6px;
                box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            }
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .page {
                box-shadow: none;
                border: none;
                padding: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    @php
        $settings = $settings ?? \App\Services\SettingService::all();
        $companyLogo = \App\Services\SettingService::get('company_logo');
        $bilties = $manifest->bilties ?? collect();
        $totalPackages = (int) $bilties->sum('received_packages');
        if ($totalPackages === 0) {
            $totalPackages = (int) $bilties->sum('booked_packages');
        }

        $isCase1 = ($manifest->case_type === 'own_truck')
            || ((float) ($manifest->goods_rent ?? 0) > 0)
            || ((float) ($manifest->paid_bilties_total ?? 0) > 0);

        $goodsRent = (float) ($manifest->goods_rent ?? 0);
        $paidBilties = (float) ($manifest->paid_bilties_total ?? 0);
        $commRate = (float) ($manifest->commission_rate ?? ($isCase1 ? 15 : 6));
        $commissionAmount = (float) ($manifest->commission_amount ?? 0);

        $voucherTotal = (float) ($manifest->origin_total ?? 0);
        if ($voucherTotal <= 0) {
            $voucherTotal = (float) ($manifest->declared_voucher_amount ?? 0);
        }
        if ($voucherTotal <= 0) {
            $voucherTotal = (float) ($manifest->total_freight_amount ?? 0);
        }
        if ($voucherTotal <= 0) {
            $voucherTotal = (float) ($manifest->net_vendor_payable ?? 0);
        }

        if ($isCase1) {
            $subtotal = round($voucherTotal - $goodsRent - $paidBilties, 2);
            if ($commissionAmount == 0 && $commRate > 0) {
                $commissionAmount = round(($goodsRent * $commRate) / 100, 2);
            }
            $grossPayable = max(0.00, round($subtotal + $commissionAmount, 2));
        } else {
            $subtotal = round($voucherTotal - $commissionAmount, 2);
            if ($commissionAmount == 0 && $commRate > 0) {
                $commissionAmount = round(($voucherTotal * $commRate) / 100, 2);
            }
            $grossPayable = max(0.00, round($voucherTotal - $commissionAmount, 2));
        }

        // Use actual payment calculations (accounts for spot cash + subsequent vendor payouts)
        $totalPaid = (float) $manifest->total_paid_to_vendor;
        if ($totalPaid <= 0 && (float) ($manifest->driver_paid_amount ?? 0) > 0) {
            $totalPaid = (float) $manifest->driver_paid_amount;
        }

        $pendingBalance = (float) $manifest->remaining_balance;
    @endphp

    <div class="page">
        <!-- Header -->
        <div class="header">
            <div style="display: flex; align-items: center; gap: 10px;">
                @if($companyLogo && \Illuminate\Support\Facades\Storage::disk('public')->exists($companyLogo))
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($companyLogo) }}" alt="Logo" style="max-height: 44px; max-width: 120px; display: block;">
                @endif
                <div>
                    <div class="company-title">{{ $settings['brand_name'] ?? 'Demo Delivery Logistics' }}</div>
                    <div style="font-size: 9.5px; font-weight: 700; color: #1e293b; margin-top: 1px;">
                        CEO: {{ $settings['ceo_name'] ?? 'Demo Administrator' }} • Co-Owner: {{ $settings['co_owner_name'] ?? 'Demo Operations' }}
                    </div>
                    <div class="challan-title">
                        DRIVER CARGO CHALLAN & GATE HANDOVER RECEIPT
                        <span style="font-size: 11px; font-weight: 700;">(ڈرائیور چالان و گیٹ وصولی)</span>
                    </div>
                </div>
            </div>
            <div class="hub-contacts">
                <strong>Main Delivery Hub ({{ $settings['receiver_city'] ?? 'Gujranwala' }}):</strong><br>
                {{ $settings['office_address'] ?? 'Demo Logistics Hub, Main Commercial Road' }}<br>
                <strong>Helpline / Contacts:</strong> {{ $settings['local_phone'] ?? '0300-0000000, 0311-0000000, 0322-0000000' }}<br>
                <strong>Date & Time:</strong> {{ now()->format('d-M-Y h:i A') }}
            </div>
        </div>

        <!-- Driver & Truck Metadata Card -->
        <div class="driver-meta-grid">
            <div class="meta-col">
                <span class="meta-label">Truck Number (گاڑی نمبر)</span>
                <span class="meta-value">{{ $manifest->truck->truck_no ?? $manifest->truck_no ?? 'N/A' }}</span>
            </div>
            <div class="meta-col">
                <span class="meta-label">Driver Name (ڈرائیور نام)</span>
                <span class="meta-value">{{ $manifest->driver_name ?? ($manifest->truck->driver_name ?? 'N/A') }}</span>
            </div>
            <div class="meta-col">
                <span class="meta-label">Driver Phone (ڈرائیور موبائل)</span>
                <span class="meta-value">{{ $manifest->driver_phone ?? ($manifest->truck->driver_phone ?? 'N/A') }}</span>
            </div>
            <div class="meta-col">
                <span class="meta-label">Voucher / Challan #</span>
                <span class="meta-value font-mono">{{ $manifest->challan_no ?? $manifest->code }}</span>
            </div>

            <div class="meta-col" style="margin-top: 4px;">
                <span class="meta-label">Origin Station (روانگی)</span>
                <span class="meta-value">{{ $manifest->origin_station ?? ($settings['sender_city'] ?? 'Lahore') }}</span>
            </div>
            <div class="meta-col" style="margin-top: 4px;">
                <span class="meta-label">Destination (منزل)</span>
                <span class="meta-value">{{ $settings['receiver_city'] ?? 'Gujranwala' }} (Central Hub)</span>
            </div>
            <div class="meta-col" style="margin-top: 4px;">
                <span class="meta-label">Arrival Date (تاریخ آمد)</span>
                <span class="meta-value">{{ $manifest->arrival_date ? \Carbon\Carbon::parse($manifest->arrival_date)->format('d-M-Y') : now()->format('d-M-Y') }}</span>
            </div>
            <div class="meta-col" style="margin-top: 4px;">
                <span class="meta-label">System Code / Ref</span>
                <span class="meta-value font-mono">{{ $manifest->code }}</span>
            </div>
        </div>

        <!-- Driver Payment & Settlement Details -->
        @if($isCase1)
            <!-- Case 1: Own Fleet Truck / Hired Sent (Total, Rent of Goods, Paid Bilties, Subtotal, Commission, Gross Payable, Paid, Pending) -->
            <div style="border: 2px solid #000000; background: #ffffff; margin-bottom: 12px;">
                <div style="display: grid; grid-template-columns: repeat(8, 1fr); text-align: center; border-bottom: 1.5px solid #000000;">
                    <div style="padding: 6px 2px; border-right: 1px solid #000000;">
                        <div style="font-size: 7.5px; font-weight: 800; text-transform: uppercase; color: #475569;">TOTAL VOUCHER</div>
                        <div style="font-size: 11px; font-weight: 800; font-family: ui-monospace, SFMono-Regular, monospace; color: #000000; margin-top: 2px;">
                            Rs. {{ number_format($voucherTotal, 0) }}
                        </div>
                    </div>
                    <div style="padding: 6px 2px; border-right: 1px solid #000000; background: #fdf2f2;">
                        <div style="font-size: 7.5px; font-weight: 800; text-transform: uppercase; color: #dc2626;">- RENT OF GOODS</div>
                        <div style="font-size: 11px; font-weight: 800; font-family: ui-monospace, SFMono-Regular, monospace; color: #dc2626; margin-top: 2px;">
                            Rs. {{ number_format($goodsRent, 0) }}
                        </div>
                    </div>
                    <div style="padding: 6px 2px; border-right: 1px solid #000000; background: #fdf2f2;">
                        <div style="font-size: 7.5px; font-weight: 800; text-transform: uppercase; color: #dc2626;">- PAID BILTIES</div>
                        <div style="font-size: 11px; font-weight: 800; font-family: ui-monospace, SFMono-Regular, monospace; color: #dc2626; margin-top: 2px;">
                            Rs. {{ number_format($paidBilties, 0) }}
                        </div>
                    </div>
                    <div style="padding: 6px 2px; border-right: 1px solid #000000; background: #f8fafc;">
                        <div style="font-size: 7.5px; font-weight: 800; text-transform: uppercase; color: #334155;">= SUBTOTAL</div>
                        <div style="font-size: 11px; font-weight: 800; font-family: ui-monospace, SFMono-Regular, monospace; color: #000000; margin-top: 2px;">
                            Rs. {{ number_format($subtotal, 0) }}
                        </div>
                    </div>
                    <div style="padding: 6px 2px; border-right: 1px solid #000000; background: #f0fdf4;">
                        <div style="font-size: 7.5px; font-weight: 800; text-transform: uppercase; color: #166534;">+ COMSION ({{ $commRate }}%)</div>
                        <div style="font-size: 11px; font-weight: 800; font-family: ui-monospace, SFMono-Regular, monospace; color: #166534; margin-top: 2px;">
                            Rs. {{ number_format($commissionAmount, 0) }}
                        </div>
                    </div>
                    <div style="padding: 6px 2px; border-right: 1px solid #000000; background: #f0f9ff;">
                        <div style="font-size: 7.5px; font-weight: 800; text-transform: uppercase; color: #0369a1;">= PAYABLE</div>
                        <div style="font-size: 11px; font-weight: 900; font-family: ui-monospace, SFMono-Regular, monospace; color: #0369a1; margin-top: 2px;">
                            Rs. {{ number_format($grossPayable, 0) }}
                        </div>
                    </div>
                    <div style="padding: 6px 2px; border-right: 1px solid #000000; background: #f0fdf4;">
                        <div style="font-size: 7.5px; font-weight: 800; text-transform: uppercase; color: #166534;">PAID</div>
                        <div style="font-size: 11px; font-weight: 900; font-family: ui-monospace, SFMono-Regular, monospace; color: #166534; margin-top: 2px;">
                            Rs. {{ number_format($totalPaid, 0) }}
                        </div>
                    </div>
                    <div style="padding: 6px 2px; background: {{ $pendingBalance > 0 ? '#fef2f2' : '#f0fdf4' }};">
                        <div style="font-size: 7.5px; font-weight: 800; text-transform: uppercase; color: {{ $pendingBalance > 0 ? '#991b1b' : '#166534' }};">PENDING</div>
                        <div style="font-size: 11px; font-weight: 900; font-family: ui-monospace, SFMono-Regular, monospace; color: {{ $pendingBalance > 0 ? '#b91c1c' : '#166534' }}; margin-top: 2px;">
                            Rs. {{ number_format($pendingBalance, 0) }}
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 2fr; padding: 5px 10px; font-size: 9.5px; align-items: center; background: #fafafa;">
                    <div>
                        <span style="font-weight: 800; text-transform: uppercase; color: #000000;">Cargo Count:</span>
                        <span style="font-weight: 700; color: #000000; margin-left: 4px;">{{ $bilties->count() }} Bilties • {{ $totalPackages }} Pkgs</span>
                    </div>
                    <div style="text-align: right;">
                        <span style="font-weight: 800; text-transform: uppercase; color: #000000;">Gate Settlement Note:</span>
                        <span style="color: #334155; margin-left: 4px;">
                            @if($manifest->notes)
                                {{ $manifest->notes }}
                            @elseif($pendingBalance <= 0)
                                Voucher payment fully settled. All cargo items received in good condition.
                            @else
                                Disbursed Rs. {{ number_format($totalPaid, 2) }} at arrival gate. Pending balance: Rs. {{ number_format($pendingBalance, 2) }}.
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        @else
            <!-- Case 2: Vendor Truck Coming (5 boxes: Total, Commission, Payable, Paid, Pending) -->
            <div style="border: 2px solid #000000; background: #ffffff; margin-bottom: 12px;">
                <div style="display: grid; grid-template-columns: repeat(5, 1fr); text-align: center; border-bottom: 1.5px solid #000000;">
                    <div style="padding: 7px 4px; border-right: 1.5px solid #000000;">
                        <div style="font-size: 10px; font-weight: 800; text-transform: uppercase; color: #475569; letter-spacing: 0.5px;">TOTAL</div>
                        <div style="font-size: 14px; font-weight: 800; font-family: ui-monospace, SFMono-Regular, monospace; color: #000000; margin-top: 2px;">
                            Rs. {{ number_format($voucherTotal, 2) }}
                        </div>
                    </div>
                    <div style="padding: 7px 4px; border-right: 1.5px solid #000000;">
                        <div style="font-size: 10px; font-weight: 800; text-transform: uppercase; color: #475569; letter-spacing: 0.5px;">COMSION ({{ $commRate }}%)</div>
                        <div style="font-size: 14px; font-weight: 800; font-family: ui-monospace, SFMono-Regular, monospace; color: #dc2626; margin-top: 2px;">
                            Rs. {{ number_format($commissionAmount, 2) }}
                        </div>
                    </div>
                    <div style="padding: 7px 4px; border-right: 1.5px solid #000000; background: #f8fafc;">
                        <div style="font-size: 10px; font-weight: 800; text-transform: uppercase; color: #000000; letter-spacing: 0.5px;">PAYABLE</div>
                        <div style="font-size: 14px; font-weight: 900; font-family: ui-monospace, SFMono-Regular, monospace; color: #000000; margin-top: 2px;">
                            Rs. {{ number_format($grossPayable, 2) }}
                        </div>
                    </div>
                    <div style="padding: 7px 4px; border-right: 1.5px solid #000000; background: #f0fdf4;">
                        <div style="font-size: 10px; font-weight: 800; text-transform: uppercase; color: #166534; letter-spacing: 0.5px;">PAID</div>
                        <div style="font-size: 14px; font-weight: 900; font-family: ui-monospace, SFMono-Regular, monospace; color: #166534; margin-top: 2px;">
                            Rs. {{ number_format($totalPaid, 2) }}
                        </div>
                    </div>
                    <div style="padding: 7px 4px; background: {{ $pendingBalance > 0 ? '#fef2f2' : '#f0fdf4' }};">
                        <div style="font-size: 10px; font-weight: 800; text-transform: uppercase; color: {{ $pendingBalance > 0 ? '#991b1b' : '#166534' }}; letter-spacing: 0.5px;">PENDING</div>
                        <div style="font-size: 14px; font-weight: 900; font-family: ui-monospace, SFMono-Regular, monospace; color: {{ $pendingBalance > 0 ? '#b91c1c' : '#166534' }}; margin-top: 2px;">
                            Rs. {{ number_format($pendingBalance, 2) }}
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 2fr; padding: 5px 10px; font-size: 9.5px; align-items: center; background: #fafafa;">
                    <div>
                        <span style="font-weight: 800; text-transform: uppercase; color: #000000;">Cargo Count:</span>
                        <span style="font-weight: 700; color: #000000; margin-left: 4px;">{{ $bilties->count() }} Bilties • {{ $totalPackages }} Pkgs</span>
                    </div>
                    <div style="text-align: right;">
                        <span style="font-weight: 800; text-transform: uppercase; color: #000000;">Gate Settlement Note:</span>
                        <span style="color: #334155; margin-left: 4px;">
                            @if($manifest->notes)
                                {{ $manifest->notes }}
                            @elseif($pendingBalance <= 0)
                                Voucher payment fully settled. All cargo items received in good condition.
                            @else
                                Disbursed Rs. {{ number_format($totalPaid, 2) }} at arrival gate. Pending balance: Rs. {{ number_format($pendingBalance, 2) }}.
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        @endif

        @php
            $topOnSpot = (float) ($manifest->driver_paid_amount ?? 0);
            $topLaterPayments = $manifest->vendorPayments->filter(fn($vp) => $vp->reference_no !== 'Spot Cash @ Gate');
        @endphp
        @if($topOnSpot > 0 || $topLaterPayments->isNotEmpty())
            <div style="border: 1px solid #cbd5e1; border-radius: 4px; padding: 6px 8px; margin-bottom: 10px; background: #f8fafc;">
                <div style="font-size: 9.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; color: #0f172a; margin-bottom: 4px;">
                    Paid Amount Breakdown (When &amp; Where Paid)
                </div>
                <table style="width: 100%; border-collapse: collapse; font-size: 9.5px;">
                    <thead>
                        <tr style="border-bottom: 1px solid #cbd5e1; color: #475569; text-align: left;">
                            <th style="padding: 2px 4px;">Date</th>
                            <th style="padding: 2px 4px;">Payment Type</th>
                            <th style="padding: 2px 4px;">Method / Ref</th>
                            <th style="padding: 2px 4px; text-align: right;">Amount (Rs.)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($topOnSpot > 0)
                            <tr style="border-bottom: 1px dashed #e2e8f0;">
                                <td style="padding: 2px 4px; font-family: monospace;">{{ $manifest->arrival_date ? $manifest->arrival_date->format('d-M-Y') : '—' }}</td>
                                <td style="padding: 2px 4px; font-weight: 700;">On-Spot Driver Cash (At Gate)</td>
                                <td style="padding: 2px 4px;">Cash</td>
                                <td style="padding: 2px 4px; text-align: right; font-family: monospace; font-weight: 700;">Rs. {{ number_format($topOnSpot, 2) }}</td>
                            </tr>
                        @endif
                        @foreach($topLaterPayments as $vp)
                            <tr style="border-bottom: 1px dashed #e2e8f0;">
                                <td style="padding: 2px 4px; font-family: monospace;">{{ $vp->payment_date ? $vp->payment_date->format('d-M-Y') : '—' }}</td>
                                <td style="padding: 2px 4px; font-weight: 700;">Subsequent Vendor Payout</td>
                                <td style="padding: 2px 4px;">{{ $vp->payment_method ?: 'Cash' }}{{ $vp->reference_no ? ' (' . $vp->reference_no . ')' : '' }}</td>
                                <td style="padding: 2px 4px; text-align: right; font-family: monospace; font-weight: 700;">Rs. {{ number_format((float) $vp->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <!-- Cargo Manifest Table -->
        <table class="manifest-table">
            <thead>
                <tr>
                    <th style="width: 25px;" class="text-center">#</th>
                    <th style="width: 85px;">Bilty #</th>
                    <th>Receiver Name</th>
                    <th style="width: 70px;" class="text-center">Packages</th>
                    <th>Cargo Item Name</th>
                    <th style="width: 85px;" class="text-right">Freight (Rs.)</th>
                    <th style="width: 95px;">Destination</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bilties as $idx => $bilty)
                    @php
                        $pkgs = (int) ($bilty->received_packages ?: $bilty->booked_packages);
                        $biltyFreight = (float) ($bilty->freight_amount ?? 0);
                    @endphp
                    <tr>
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="font-mono font-bold">
                            {{ $bilty->manual_bilty_no ? '#' . $bilty->manual_bilty_no : $bilty->code }}
                        </td>
                        <td class="font-bold">
                            {{ $bilty->receiver_name ?: ($bilty->party?->name ?? 'Walk-in Customer') }}
                            @if($bilty->receiver_phone)
                                <div style="font-size: 8.5px; font-weight: 500; color: #475569;">{{ $bilty->receiver_phone }}</div>
                            @endif
                        </td>
                        <td class="text-center font-bold font-mono">
                            {{ $pkgs }} Pkgs
                        </td>
                        <td>
                            {{ $bilty->item_name ?: 'General Goods' }}
                            @if($bilty->weight)
                                <span style="font-size: 8.5px; color: #475569;">({{ $bilty->weight }})</span>
                            @endif
                        </td>
                        <td class="text-right font-mono font-bold">
                            <div>Rs. {{ number_format($biltyFreight, 2) }}</div>
                            @if(!empty($bilty->is_pp) || $bilty->payment_type === 'paid')
                                <div style="font-size: 8px; color: #166534; font-weight: 800;">[PAID PP]</div>
                            @endif
                        </td>
                        <td class="font-bold">
                            {{ $settings['receiver_city'] ?? 'Gujranwala' }} Hub
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 20px; color: #64748b;">
                            No cargo bilties registered under this inward challan voucher.
                        </td>
                    </tr>
                @endforelse

                <!-- Totals Row -->
                <tr class="totals-row">
                    <td colspan="3" class="text-right" style="padding-right: 12px; font-size: 10px; text-transform: uppercase;">
                        Total Cargo Manifest Summary:
                    </td>
                    <td class="text-center font-mono font-bold" style="font-size: 11px;">
                        {{ $totalPackages }} Pkgs
                    </td>
                    <td class="font-bold" style="font-size: 10px;">
                        {{ $bilties->count() }} Total Consignment Bilties Handed Over
                    </td>
                    <td class="text-right font-mono font-bold" style="font-size: 11px;">
                        Rs. {{ number_format($voucherTotal, 2) }}
                    </td>
                    <td></td>
                </tr>
            </tbody>
        </table>

        <!-- Payments Transaction History By Date -->
        @php
            $onSpotPaid = (float) ($manifest->driver_paid_amount ?? 0);
            $vendorPaymentsList = $manifest->vendorPayments ?? collect();
            $vendorPaidTotal = (float) $vendorPaymentsList->sum('amount');
            $totalRentPayable = (float) ($manifest->driver_rent_amount ?? $manifest->total_truck_rent ?? 0);
            $remainingBalance = max(0.0, round($totalRentPayable - $onSpotPaid - $vendorPaidTotal, 2));
        @endphp
        <div style="margin-bottom: 14px; border: 1.5px solid #000000; padding: 8px 10px; background: #ffffff; page-break-inside: avoid;">
            <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; border-bottom: 1.5px solid #000000; padding-bottom: 4px; margin-bottom: 6px;">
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
                            <td style="border: 1px solid #000; padding: 4px 6px;">{{ $manifest->arrival_date ? \Carbon\Carbon::parse($manifest->arrival_date)->format('d-M-Y') : ($manifest->created_at ? $manifest->created_at->format('d-M-Y') : '-') }}</td>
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
                <span style="font-size: 11px; font-weight: 800; text-transform: uppercase;">Remaining Balance:</span>
                <span style="font-family: ui-monospace, monospace; font-size: 14px; font-weight: 800; color: {{ $remainingBalance <= 0 ? '#166534' : '#b91c1c' }};">
                    Rs. {{ number_format($remainingBalance, 2) }}
                </span>
            </div>
        </div>

        <!-- Driver Handover Acknowledgment Notice -->
        <div class="acknowledgment">
            <div>
                <strong>Gate Handover Declaration:</strong> The cargo count detailed above has been unloaded and verified at the destination gate.
                Gate cash advance/spot payment has been fully settled with the driver.
            </div>
            <div class="urdu-text" style="font-weight: 700; white-space: nowrap; margin-left: 12px;">
                میں تصدیق کرتا ہوں کہ درج بالا مالیت اور نگ وصول کر لیے ہیں اور نقد رقم گیٹ پر وصول پا لی ہے۔
            </div>
        </div>

        <!-- Signatures Grid -->
        <div class="signatures-grid">
            <div class="sig-box">
                <div>_________________________________________</div>
                <div style="margin-top: 5px;">Driver Signature & Thumb Impression (دستخط ڈرائیور مع انگوٹھا)</div>
                <div class="sig-sub">Name: {{ $manifest->driver_name ?? ($manifest->truck->driver_name ?? 'Driver') }} | Phone: {{ $manifest->driver_phone ?? ($manifest->truck->driver_phone ?? 'N/A') }}</div>
            </div>

            <div class="sig-box">
                <div>_________________________________________</div>
                <div style="margin-top: 5px;">Gate Supervisor Signature & Stamp (دستخط گیٹ سپروائزر / انچارج)</div>
                <div class="sig-sub">{{ $settings['brand_name'] ?? 'Demo Delivery Logistics' }} • {{ $settings['receiver_city'] ?? 'Gujranwala' }}</div>
            </div>
        </div>
    </div>
</body>
</html>
