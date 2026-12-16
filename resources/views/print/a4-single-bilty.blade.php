@php
    $settings = \App\Services\SettingService::all();
    $brandName = $settings['brand_name'] ?? 'Demo Delivery Logistics';
    $accentHex = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings['default_accent'] ?? '')) ? $settings['default_accent'] : '#2563eb';
    $ceoName = $settings['ceo_name'] ?? 'Demo Administrator';
    $coOwnerName = $settings['co_owner_name'] ?? 'Demo Operations';
    $localPhone = $settings['local_phone'] ?? '0300-0000000, 0311-0000000, 0322-0000000';
    $officeAddress = $settings['office_address'] ?? 'Demo Logistics Hub, Main Commercial Road';
    $destinationHub = 'Purana Lari Adda / Demo Logistics Hub, Main Commercial Road';
    $footerTerms = $settings['receipt_footer_notes'] ?? 'Goods once delivered and signed cannot be claimed. Please inspect package counts and condition before signing.';
    $printedAt = now()->format('d M Y, h:i A');
    $printedBy = auth()->user()?->name ?? 'Admin Desk';
    $printCount = (int) ($bilty->print_count ?? 1);
    $showDuplicateNotice = (isset($isReprint) && $isReprint);

    // Delivery boy safe resolution (handles models, collections, and nulls)
    $deliveryPerson = null;
    if ($bilty->deliveryStaff) {
        $deliveryPerson = is_iterable($bilty->deliveryStaff)
            ? ($bilty->deliveryStaff->first()?->name ?? null)
            : ($bilty->deliveryStaff->name ?? null);
    }
    if (!$deliveryPerson && $bilty->deliveryAssignments) {
        $firstAssign = is_iterable($bilty->deliveryAssignments) ? $bilty->deliveryAssignments->first() : $bilty->deliveryAssignments;
        if ($firstAssign) {
            $staffCollection = $firstAssign->staff;
            if (is_iterable($staffCollection)) {
                $deliveryPerson = $staffCollection->first()?->name ?? null;
            } elseif (is_object($staffCollection)) {
                $deliveryPerson = $staffCollection->name ?? null;
            }
        }
    }
    $deliveryPerson = $deliveryPerson ?: 'Counter Delivery / Direct Pickup';

    // Party balance resolution with audited fallback calculation
    if (!isset($previousBalance) || $previousBalance === null) {
        $previousBalance = $bilty->party ? max(0.0, (float)($bilty->party->current_balance ?? $bilty->party->balance ?? 0.0) - (float)$bilty->balance_amount) : 0.0;
    } else {
        $previousBalance = (float) $previousBalance;
    }

    if (!isset($totalBalanceDue) || $totalBalanceDue === null) {
        $totalBalanceDue = round((float) $bilty->balance_amount + $previousBalance, 2);
    } else {
        $totalBalanceDue = (float) $totalBalanceDue;
    }

    // Both copies (Sender & Consignee copy) on the single A4 sheet
    $copies = [
        [
            'role' => 'Sender Copy',
            'sub' => 'Consignor / Adda Booking Copy',
            'badge' => 'SENDER COPY',
        ],
        [
            'role' => 'Consignee Copy',
            'sub' => 'Consignee / Customer Delivery Copy',
            'badge' => 'CONSIGNEE COPY',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consignment Bilty #{{ $bilty->manual_bilty_no }} — {{ $brandName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent: {{ $accentHex }};
            --accent-soft: color-mix(in srgb, {{ $accentHex }} 10%, #ffffff);
            --accent-border: color-mix(in srgb, {{ $accentHex }} 40%, #cbd5e1);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        @page {
            size: A4 portrait;
            margin: 5mm 8mm;
        }

        body {
            font-family: 'Lexend', ui-sans-serif, system-ui, -apple-system, sans-serif;
            font-size: 10px;
            color: #0f172a;
            background: #ffffff;
            line-height: 1.3;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .page-wrapper {
            width: 100%;
            max-width: 194mm;
            margin: 0 auto;
        }

        .single-bilty-container {
            width: 100%;
            max-width: 194mm;
            margin: 0 auto;
            border: 1.5px solid #0f172a;
            border-radius: 5px;
            padding: 8px 10px;
            background: #ffffff;
            position: relative;
            overflow: hidden;
            page-break-inside: avoid;
        }

        .cut-line-divider {
            width: 100%;
            max-width: 194mm;
            margin: 4mm auto;
            border-top: 1.5px dashed #94a3b8;
            text-align: center;
            position: relative;
            height: 0;
        }

        .cut-line-divider span {
            position: relative;
            top: -7px;
            background: #ffffff;
            padding: 0 8px;
            font-size: 7.5px;
            font-weight: 700;
            color: #64748b;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        @if($showDuplicateNotice)
        /* Watermark across document for duplicates */
        .duplicate-watermark {
            position: absolute;
            top: 45%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-28deg);
            font-size: 46px;
            font-weight: 800;
            color: rgba(220, 38, 38, 0.07);
            letter-spacing: 6px;
            text-transform: uppercase;
            pointer-events: none;
            white-space: nowrap;
            z-index: 1;
        }
        @endif

        /* Duplicate Header Alert Pill */
        .duplicate-pill-banner {
            background: #fef2f2;
            border: 1px dashed #dc2626;
            color: #b91c1c;
            padding: 2.5px 8px;
            border-radius: 4px;
            font-size: 9.5px;
            font-weight: 800;
            text-align: center;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        /* 1. Header Section */
        .brand-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 1.5px solid #0f172a;
            padding-bottom: 6px;
            margin-bottom: 6px;
            gap: 10px;
        }

        .brand-left {
            flex: 1;
        }

        .brand-title {
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            line-height: 1.15;
        }

        .brand-ownership {
            font-size: 9px;
            font-weight: 700;
            color: var(--accent);
            margin-top: 1px;
        }

        .brand-address {
            font-size: 8.5px;
            font-weight: 500;
            color: #334155;
            margin-top: 1px;
        }

        .brand-contact {
            font-size: 8.5px;
            font-weight: 600;
            color: #0f172a;
            margin-top: 1px;
        }

        .doc-badge-right {
            text-align: right;
            min-width: 170px;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }

        .doc-type-pill {
            display: inline-block;
            background: #0f172a;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 3px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 3px;
        }

        .bilty-number-display {
            font-family: 'JetBrains Mono', monospace;
            font-size: 17px;
            font-weight: 800;
            color: var(--accent);
            line-height: 1.1;
        }

        .bilty-meta-sub {
            font-family: 'JetBrains Mono', monospace;
            font-size: 8.5px;
            font-weight: 600;
            color: #475569;
            margin-top: 1px;
        }

        /* 2. Quick Route & Payment Strip */
        .route-strip {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--accent-soft);
            border: 1px solid var(--accent-border);
            border-radius: 4px;
            padding: 3.5px 8px;
            margin-bottom: 6px;
            font-size: 10px;
        }

        .route-path {
            font-weight: 800;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .route-arrow {
            color: var(--accent);
            font-size: 11px;
        }

        .payment-status-badge {
            font-size: 9px;
            font-weight: 800;
            padding: 1.5px 6px;
            border-radius: 3px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border: 1px solid transparent;
        }

        .pay-paid-badge {
            background: #f0fdf4;
            color: #15803d;
            border-color: #86efac;
        }

        .pay-to_pay-badge {
            background: #fef2f2;
            color: #b91c1c;
            border-color: #fca5a5;
        }

        .pay-monthly_credit-badge {
            background: #eff6ff;
            color: #1d4ed8;
            border-color: #bfdbfe;
        }

        /* 3. 2-Column Info Grid */
        .two-column-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 6px;
        }

        .info-card {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 5px 8px;
            background: #f8fafc;
        }

        .card-heading {
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: var(--accent);
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 2px;
            margin-bottom: 4px;
            display: flex;
            justify-content: space-between;
        }

        .info-row {
            display: flex;
            font-size: 9.5px;
            line-height: 1.3;
            margin-bottom: 1.5px;
        }

        .info-label {
            width: 72px;
            font-weight: 600;
            color: #475569;
            flex-shrink: 0;
            font-size: 9px;
        }

        .info-value {
            font-weight: 700;
            color: #0f172a;
            word-break: break-word;
            flex: 1;
        }

        /* 4. Cargo Breakdown Table */
        .cargo-table-wrap {
            margin-bottom: 6px;
        }

        .cargo-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5px;
        }

        .cargo-table th {
            background: #0f172a;
            color: #ffffff;
            font-weight: 700;
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 3.5px 6px;
            text-align: left;
            border: 1px solid #0f172a;
        }

        .cargo-table td {
            padding: 4px 6px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
            font-weight: 600;
        }

        .cargo-table tr:nth-child(even) {
            background: #f8fafc;
        }

        .shortage-callout {
            background: #fef2f2;
            border: 1px solid #f87171;
            color: #b91c1c;
            padding: 3px 6px;
            border-radius: 3px;
            font-size: 8.5px;
            font-weight: 800;
            margin-top: 3px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* 5. Financial Summary & QR Box */
        .finance-summary-grid {
            display: grid;
            grid-template-columns: 1.05fr 1.05fr;
            gap: 8px;
            margin-bottom: 6px;
        }

        .finance-left {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 8px;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .verification-block {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .qr-wrapper {
            flex-shrink: 0;
            background: #ffffff;
            padding: 2px;
            border: 1px solid #e2e8f0;
            border-radius: 3px;
        }

        .verification-info {
            font-size: 8.5px;
            line-height: 1.3;
        }

        .station-hub-box {
            margin-top: 4px;
            padding-top: 4px;
            border-top: 1px dashed #cbd5e1;
            font-size: 8px;
            color: #334155;
            line-height: 1.25;
        }

        .charges-box {
            border: 1.5px solid #0f172a;
            border-radius: 4px;
            padding: 5px 8px;
            background: #f8fafc;
        }

        .charges-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5px;
        }

        .charges-table td {
            padding: 1.5px 2px;
            line-height: 1.25;
        }

        .charges-table td.c-label {
            color: #475569;
            font-weight: 600;
        }

        .charges-table td.c-val {
            text-align: right;
            font-family: 'JetBrains Mono', monospace;
            font-weight: 700;
            color: #0f172a;
        }

        .charges-table tr.payable-row {
            border-top: 1.5px solid var(--accent);
            border-bottom: 1.5px solid var(--accent);
            background: var(--accent-soft);
        }

        .charges-table tr.payable-row td {
            padding: 3.5px 2px;
            font-size: 11px;
            font-weight: 800;
            color: #0f172a;
        }

        .charges-table tr.payable-row td.c-val {
            color: var(--accent);
            font-size: 12px;
        }

        /* 6. Terms & Instructions */
        .terms-section {
            border: 1px solid #e2e8f0;
            background: #fafafa;
            border-radius: 4px;
            padding: 4px 6px;
            margin-bottom: 6px;
            font-size: 8px;
            color: #475569;
            line-height: 1.25;
        }

        .terms-title {
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #0f172a;
            margin-bottom: 1px;
        }

        /* 7. Signatures Grid */
        .signatures-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-top: 6px;
            padding-top: 6px;
            border-top: 1px dashed #cbd5e1;
        }

        .sig-cell {
            text-align: center;
        }

        .sig-line {
            border-top: 1.2px solid #0f172a;
            margin-top: 18px;
            padding-top: 2px;
            font-size: 8.5px;
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .sig-sub {
            font-size: 7.5px;
            color: #64748b;
            margin-top: 1px;
        }

        /* 8. Official Document Footer */
        .doc-footer-line {
            margin-top: 6px;
            padding-top: 4px;
            border-top: 1px solid #cbd5e1;
            font-size: 7.5px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .credit-link {
            color: #334155;
            text-decoration: none;
            font-weight: 600;
        }

        @media print {
            body {
                background: #ffffff;
            }
            .page-wrapper {
                margin: 0;
                width: 100%;
                max-width: 100%;
            }
            .single-bilty-container {
                border-color: #0f172a;
                margin: 0 auto;
                width: 100%;
                max-width: 100%;
                box-shadow: none;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

    <div class="page-wrapper">
        @foreach($copies as $copyIndex => $copy)
            <div class="single-bilty-container">

                @if($showDuplicateNotice)
                    <div class="duplicate-watermark">RE-PRINT COPY</div>
                    <div class="duplicate-pill-banner">
                        <span>⚠️ RE-PRINT / DUPLICATE COPY — Printed: {{ $printCount }} Times</span>
                    </div>
                @endif

                <!-- 1. Header (Brand Letterhead & Document Numbers) -->
                <div class="brand-header">
                    <div class="brand-left">
                        <div class="brand-title">{{ $brandName }}</div>
                        <div class="brand-ownership">CEO: {{ $ceoName }} • Co-Owner: {{ $coOwnerName }}</div>
                        <div class="brand-address">{{ $officeAddress }}</div>
                        <div class="brand-contact">📞 Helpline: <strong>0300-0000000</strong> • Complaints Cell: <strong>0311-0000000</strong></div>
                    </div>

                    <div class="doc-badge-right">
                        <span class="doc-type-pill">{{ $copy['badge'] }}</span>
                        <div class="bilty-number-display">Bilty #{{ $bilty->manual_bilty_no }}</div>
                        <div class="bilty-meta-sub">Code: {{ $bilty->code }} • {{ $copy['sub'] }}</div>
                        <div class="bilty-meta-sub">{{ $bilty->created_at ? $bilty->created_at->format('d-M-Y h:i A') : now()->format('d-M-Y h:i A') }}</div>
                    </div>
                </div>

                <!-- 2. Route & Payment Strip -->
                <div class="route-strip">
                    <div class="route-path">
                        <span>{{ $bilty->truckArrival->origin_station ?? ($settings['sender_city'] ?? 'Lahore') }}</span>
                        <span class="route-arrow">➔</span>
                        <span>{{ $settings['receiver_city'] ?? 'Gujranwala' }} (Main Adda Terminal)</span>
                    </div>
                    <div>
                        @if($bilty->is_pp)
                            <span class="payment-status-badge pay-paid-badge">PP (Paid at Lahore Origin)</span>
                        @elseif($bilty->payment_type === 'to_pay')
                            <span class="payment-status-badge pay-to_pay-badge">TO-PAY (Payable at Gujranwala)</span>
                        @elseif($bilty->payment_type === 'paid')
                            <span class="payment-status-badge pay-paid-badge">PAID (Settled at Booking)</span>
                        @else
                            <span class="payment-status-badge pay-monthly_credit-badge">MONTHLY CREDIT (Party Ledger)</span>
                        @endif
                    </div>
                </div>

                <!-- 3. 2-Column Consignor / Consignee Info Grid -->
                <div class="two-column-grid">
                    <!-- Left: Consignor (Sender) -->
                    <div class="info-card">
                        <div class="card-heading">
                            <span>Origin &amp; Dispatch</span>
                            <span style="font-size: 8px; color: #64748b;">Origin Station</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Origin City:</span>
                            <span class="info-value">{{ $bilty->truckArrival->origin_station ?? 'Lahore' }}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Truck #:</span>
                            <span class="info-value">{{ $bilty->truckArrival->truck_no ?? ($bilty->truckArrival->truck->truck_no ?? '-') }}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Challan #:</span>
                            <span class="info-value">{{ $bilty->truckArrival->challan_no ?? '-' }}</span>
                        </div>
                    </div>

                    <!-- Right: Consignee (Receiver) -->
                    <div class="info-card">
                        <div class="card-heading">
                            <span>Consignee (Receiver)</span>
                            <span style="font-size: 8px; color: #64748b;">Destination</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Receiver Name:</span>
                            <span class="info-value" style="font-size: 11.5px; font-weight: 800; color: #000; text-transform: uppercase;">{{ $bilty->receiver_name }}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Phone #:</span>
                            <span class="info-value">{{ $bilty->receiver_phone ?: ($bilty->party->phone ?? 'Walk-in Customer') }}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Party/Ledger:</span>
                            <span class="info-value" style="font-size: 10.5px; font-weight: 700;">{{ $bilty->party->name ?? 'Walk-in / Cash Customer' }}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Delivery Staff:</span>
                            <span class="info-value">{{ $deliveryPerson }}</span>
                        </div>
                    </div>
                </div>

                <!-- 4. Cargo Breakdown Table -->
                <div class="cargo-table-wrap">
                    <table class="cargo-table">
                        <thead>
                            <tr>
                                <th style="width: 25%;">Packages (نَگ / Pkgs)</th>
                                <th style="width: 40%;">Description / Item Name</th>
                                <th style="width: 15%;">Weight</th>
                                <th style="width: 20%; text-align: right;">Payment Terms</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <strong>{{ $bilty->received_packages }} Pkgs Received</strong>
                                    <span style="color: #64748b; font-size: 8.5px; display: block;">Booked: {{ $bilty->booked_packages }} Pkgs</span>
                                </td>
                                <td>
                                    <strong style="font-size: 10px;">{{ $bilty->item_name }}</strong>
                                    @if(!empty($bilty->receiver_address))
                                        <div style="font-size: 8px; color: #475569; margin-top: 1px;">
                                            Destination Address: {{ $bilty->receiver_address }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span>{{ $bilty->weight ?: 'Standard' }}</span>
                                </td>
                                <td style="text-align: right;">
                                    @if($bilty->is_pp)
                                        <strong style="color: #16a34a;">PP (Paid at Lahore)</strong>
                                    @elseif($bilty->payment_type === 'to_pay')
                                        <strong style="color: #dc2626;">To-Pay</strong>
                                    @elseif($bilty->payment_type === 'paid')
                                        <strong style="color: #16a34a;">Paid</strong>
                                    @else
                                        <strong style="color: #2563eb;">Party Account</strong>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    @if((int)$bilty->shortage_packages > 0)
                        <div class="shortage-callout">
                            <span>⚠️ <strong>SHORTAGE ALERT:</strong> {{ (int)$bilty->shortage_packages }} Package(s) missing from booked quantity. Please record shortage on arrival challan!</span>
                        </div>
                    @endif
                </div>

                <!-- 5. Financial Summary & QR Verification Grid -->
                <div class="finance-summary-grid">
                    <!-- Left: QR Code & Hub Address -->
                    <div class="finance-left">
                        <div class="verification-block">
                            <div class="qr-wrapper">
                                {!! \App\Services\QrCodeService::generateSvg(url('/bilties/' . $bilty->code), 64, 1) !!}
                            </div>
                            <div class="verification-info">
                                <div style="font-weight: 800; color: #0f172a; text-transform: uppercase;">Consignment Verification</div>
                                <div style="font-size: 8px; color: #475569; margin-top: 1px;">Scan QR to verify authentic bilty status on portal.</div>
                                <div style="font-family: 'JetBrains Mono', monospace; font-size: 8.5px; font-weight: 700; color: var(--accent); margin-top: 2px;">
                                    REF: {{ $bilty->code }}
                                </div>
                            </div>
                        </div>

                        <div class="station-hub-box">
                            <strong>Delivery Station:</strong> {{ $destinationHub }}<br>
                            <strong>Working Hours:</strong> 8:00 AM – 9:00 PM (Monday – Sunday)
                        </div>
                    </div>

                    <!-- Right: Itemized Financial Box (Strictly audited calculations) -->
                    <div class="charges-box">
                        <table class="charges-table">
                            <tr>
                                <td class="c-label">Total Freight:</td>
                                <td class="c-val">
                                    @if($bilty->is_pp)
                                        <span style="color: #16a34a; font-weight: 800;">PP (Paid at Lahore)</span>
                                    @else
                                        Rs {{ number_format((float) $bilty->freight_amount, 2) }}
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="c-label">Labour Charges (Hamali):</td>
                                <td class="c-val">Rs {{ number_format((float) $bilty->labour_amount, 2) }}</td>
                            </tr>
                            @if((float) $bilty->other_charges > 0)
                            <tr>
                                <td class="c-label">Service Charges (Station):</td>
                                <td class="c-val">Rs {{ number_format((float) $bilty->other_charges, 2) }}</td>
                            </tr>
                            @endif
                            <tr style="border-top: 1px dashed #cbd5e1;">
                                <td class="c-label" style="font-size: 9px; font-weight: 700;">Gross Freight / Net Amount:</td>
                                <td class="c-val" style="font-size: 9px;">Rs {{ number_format((float) $bilty->net_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="c-label" style="color: #16a34a; font-size: 9px; font-weight: 600;">Paid Amount:</td>
                                <td class="c-val" style="color: #16a34a; font-size: 9px;">Rs {{ number_format((float) $bilty->paid_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="c-label" style="font-size: 9px;">Current Bilty Balance:</td>
                                <td class="c-val" style="font-size: 9px;">Rs {{ number_format((float) $bilty->balance_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="c-label" style="font-size: 9px; color: #475569;">Customer Previous Ledger Balance:</td>
                                <td class="c-val" style="font-size: 9px; color: #475569;">Rs {{ number_format((float) ($previousBalance ?? 0), 2) }}</td>
                            </tr>
                            <tr class="payable-row" style="background: #fef2f2; border-top: 1.5px solid #dc2626; border-bottom: 1.5px solid #dc2626;">
                                <td class="c-label" style="font-weight: 800; color: #991b1b; font-size: 10px;">TOTAL BALANCE DUE:</td>
                                <td class="c-val" style="font-weight: 900; color: #b91c1c; font-size: 12.5px;">Rs {{ number_format((float) ($totalBalanceDue ?? $bilty->balance_amount), 2) }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- 6. Terms & Conditions -->
                <div class="terms-section">
                    <div class="terms-title">Standard Consignment Terms & Conditions:</div>
                    <div>
                        1. {{ $footerTerms }}
                        2. Fragile items, liquids, and uninspected cartons are carried strictly at owner's risk unless verified prior to departure.
                        3. Unclaimed consignments will incur standard warehouse storage demurrage after 7 days from arrival notification.
                    </div>
                </div>

                <!-- 7. Signatures -->
                <div class="signatures-grid">
                    <div class="sig-cell">
                        <div class="sig-line">Booking Clerk</div>
                        <div class="sig-sub">Terminal Desk Authorized</div>
                    </div>
                    <div class="sig-cell">
                        <div class="sig-line">Driver / Vehicle Handover</div>
                        <div class="sig-sub">Vehicle Goods In-Charge</div>
                    </div>
                    <div class="sig-cell">
                        <div class="sig-line">Receiver Sign & Stamp</div>
                        <div class="sig-sub">Goods Received in Good Order</div>
                    </div>
                </div>

                <!-- 8. Single Clean Footer Line (Print Timestamp + User + Developer Credit) -->
                <div class="doc-footer-line">
                    <span>Printed on {{ $printedAt }} by {{ $printedBy }} (Copy #{{ $printCount }} • {{ $copy['role'] }})</span>
                    <span>{{ $brandName }}</span>
                    <span>Software Developed by <a href="https://softdevhassan.com" target="_blank" rel="noopener" class="credit-link">SoftDevHassan</a></span>
                </div>

            </div>

            @if(!$loop->last)
                <div class="cut-line-divider">
                    <span>✂ CUT HERE — SENDER COPY (TOP) / CONSIGNEE COPY (BOTTOM) ✂</span>
                </div>
            @endif
        @endforeach
    </div>

</body>
</html>
