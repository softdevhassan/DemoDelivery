<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bilties Print (A4 2x2 Grid) — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@500;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        @page { size: A4 portrait; margin: 4mm; }
        body {
            font-family: 'Lexend', ui-sans-serif, system-ui, sans-serif;
            color: #0f172a;
            background: #e2e8f0;
            font-size: 9px;
            line-height: 1.25;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .sheet-container { width: 100%; max-width: 210mm; margin: 0 auto; }
        .a4-page {
            width: 202mm;
            height: 289mm;
            margin: 4mm auto;
            background: #ffffff;
            display: grid;
            grid-template-columns: 1fr 1fr;
            grid-template-rows: 1fr 1fr;
            position: relative;
        }
        .page-break { page-break-after: always; break-after: page; }
        .bilty-cell { padding: 3.5mm; height: 100%; overflow: hidden; }
        .bilty-cell.pos-0 { border-right: 1px dashed #94a3b8; border-bottom: 1px dashed #94a3b8; }
        .bilty-cell.pos-1 { border-bottom: 1px dashed #94a3b8; }
        .bilty-cell.pos-2 { border-right: 1px dashed #94a3b8; }

        .bilty-slip {
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            padding: 9px 11px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: #ffffff;
        }

        /* HEADER */
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            padding: 6px 8px;
            background: #14532d;
            color: #ffffff;
            border-radius: 5px;
        }
        .brand-left { display: flex; align-items: center; gap: 7px; }
        .brand-hex {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            background: #ffffff;
            color: #14532d;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .brand-name {
            font-size: 10.5px;
            font-weight: 800;
            color: #ffffff;
            text-transform: uppercase;
            line-height: 1.15;
        }
        .brand-pill {
            display: inline-block;
            margin-top: 2px;
            padding: 1px 5px;
            border-radius: 3px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.25);
            font-size: 6.5px;
            font-weight: 700;
            color: #e2e8f0;
            text-transform: uppercase;
        }
        .header-right { text-align: right; flex-shrink: 0; }
        .copy-pill {
            display: inline-block;
            background: #ffffff;
            color: #0f172a;
            font-size: 7px;
            font-weight: 800;
            text-transform: uppercase;
            padding: 1.5px 6px;
            border-radius: 3px;
            letter-spacing: 0.4px;
        }
        .bilty-num {
            font-family: 'Lexend', sans-serif;
            font-size: 15px;
            font-weight: 800;
            color: #ffffff;
            margin-top: 2px;
            line-height: 1.05;
        }
        .bilty-meta {
            font-family: 'JetBrains Mono', monospace;
            font-size: 7px;
            color: #cbd5e1;
            margin-top: 1.5px;
        }
        .header-sub {
            background: #f0fdf4;
            border-radius: 5px;
            padding: 4px 7px;
            margin-top: 5px;
            margin-bottom: 5px;
            padding-bottom: 5px;
            border-bottom: 1.5px solid #cbd5e1;
            font-size: 7.3px;
            color: #334155;
            line-height: 1.35;
        }

        /* CONSIGNEE CARD */
        .party-card {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 6px;
            padding: 6px 8px;
            margin-top: 6px;
        }
        .party-label {
            font-size: 7.2px;
            font-weight: 700;
            text-transform: uppercase;
            color: #475569;
            letter-spacing: 0.3px;
        }
        .customer-name {
            font-size: 14.5px;
            font-weight: 800;
            color: #14532d;
            text-transform: uppercase;
            line-height: 1.15;
            margin-top: 2px;
        }
        .party-sub {
            font-size: 7.8px;
            color: #334155;
            margin-top: 3px;
            display: flex;
            justify-content: space-between;
            gap: 4px;
        }

        /* CONSIGNMENT TABLE */
        .section-title {
            font-size: 8px;
            font-weight: 800;
            color: #14532d;
            margin-top: 6px;
            margin-bottom: 3px;
        }
        .goods-box {
            border: 1px solid #bbf7d0;
            border-radius: 6px;
            overflow: hidden;
        }
        .goods-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.8px;
        }
        .goods-table th {
            background: #dcfce7;
            color: #1e293b;
            font-weight: 700;
            text-align: left;
            padding: 3px 6px;
            border-bottom: 1px solid #bbf7d0;
        }
        .goods-table td {
            padding: 3.5px 6px;
            color: #0f172a;
            font-weight: 600;
        }
        .pkg-highlight {
            margin: 3px 6px 6px;
            padding: 4px 7px;
            border: 1px solid #94a3b8;
            border-radius: 5px;
            background: #ffffff;
            text-align: center;
            font-size: 11px;
            font-weight: 800;
            color: #14532d;
        }

        /* FINANCIALS ROW */
        .fin-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 7px;
            margin-top: 6px;
        }
        .grand-box {
            border: 1.5px solid #14532d;
            border-radius: 6px;
            padding: 6px 8px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .grand-label { font-size: 8px; font-weight: 800; color: #14532d; text-transform: uppercase; }
        .grand-val {
            font-family: 'Lexend', sans-serif;
            font-size: 16.5px;
            font-weight: 900;
            line-height: 1.1;
            margin: 3px 0;
        }
        .pay-pill {
            display: inline-block;
            font-size: 7px;
            font-weight: 800;
            text-transform: uppercase;
            padding: 2px 6px;
            border-radius: 4px;
            width: fit-content;
        }
        .pay-to_pay { background: #fee2e2; color: #b91c1c; }
        .pay-paid { background: #dcfce7; color: #166534; }
        .pay-monthly_credit { background: #dcfce7; color: #166534; }

        .charges-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 6px;
            padding: 5px 8px;
        }
        .charges-table { width: 100%; border-collapse: collapse; font-size: 7.5px; }
        .charges-table td { padding: 1px 0; }
        .charges-table .lbl { color: #475569; font-weight: 600; }
        .charges-table .val { text-align: right; font-family: 'JetBrains Mono', monospace; font-weight: 700; color: #0f172a; }
        .charges-table .net-row td {
            border-top: 1px solid #cbd5e1;
            padding-top: 2.5px;
            margin-top: 2px;
            font-weight: 900;
            color: #0f172a;
        }

        /* FOOTER */
        .sig-block {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin-top: 10px;
        }
        .sig-line {
            flex: 1;
            border-top: 1px dashed #64748b;
            text-align: center;
            font-size: 7px;
            font-weight: 600;
            color: #475569;
            padding-top: 2px;
        }
        .disclaimer {
            margin-top: 4px;
            background: #f1f5f9;
            border-radius: 3px;
            padding: 2.5px 5px;
            text-align: center;
            font-size: 6.5px;
            font-weight: 600;
            color: #334155;
        }

        @media print {
            body { background: #ffffff; }
            .a4-page { margin: 0; }
        }
    </style>
</head>
<body>
    @php
        $settings = \App\Services\SettingService::all();
        $brandName = $settings['brand_name'] ?? 'Demo Delivery Logistics Company';
        $phone = $settings['local_phone'] ?? '0300-0000000, 0311-0000000, 0322-0000000';
        $ceo = $settings['ceo_name'] ?? 'Demo Administrator';
        $coOwner = $settings['co_owner_name'] ?? 'Demo Operations';
        $address = $settings['office_address'] ?? 'Demo Logistics Hub, Main Commercial Road';
        $pages = $bilties->chunk(4);
    @endphp

    <div class="sheet-container">
        @foreach($pages as $pageBilties)
            <div class="a4-page {{ !$loop->last ? 'page-break' : '' }}">
                @foreach($pageBilties->values() as $cellIdx => $bilty)
                    <div class="bilty-cell pos-{{ $cellIdx }}">
                        <div class="bilty-slip">
                            <div>
                                <!-- 1. Header -->
                                <div class="header-top">
                                    <div class="brand-left">
                                        <div class="brand-hex">
                                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17h4V5H2v12h3"/><path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5"/><path d="M14 17h1"/><circle cx="7.5" cy="17.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>
                                        </div>
                                        <div>
                                            <div class="brand-name">{{ $brandName }}</div>
                                            <span class="brand-pill">Demo Logistics • Govt. Licensed</span>
                                        </div>
                                    </div>
                                    <div class="header-right">
                                        <span class="copy-pill">{{ $bilty->copy_title ?? 'CONSIGNMENT BILTY' }}</span>
                                        <div class="bilty-num">Bilty #: {{ $bilty->manual_bilty_no }}</div>
                                        <div class="bilty-meta">{{ $bilty->code }} • {{ $bilty->created_at ? $bilty->created_at->format('d-M-Y') : date('d-M-Y') }}</div>
                                    </div>
                                </div>
                                <div class="header-sub">
                                    <div>CEO: <strong>{{ $ceo }}</strong> • Co-Owner: <strong>{{ $coOwner }}</strong></div>
                                    <div>Helpline: <strong>{{ $phone }}</strong></div>
                                    <div>Address: {{ $address }}</div>
                                </div>

                                <!-- 2. Consignee Card -->
                                <div class="party-card">
                                    <div class="party-label">Consignee / Party Details</div>
                                    <div class="customer-name">{{ $bilty->receiver_name }}</div>
                                    <div class="party-sub">
                                        <span>Party / Phone: <strong>{{ $bilty->party->name ?? ($bilty->receiver_phone ?: 'Walk-in Customer') }}</strong></span>
                                        <span>Origin: <strong>{{ $bilty->truckArrival->origin_station ?? '—' }}</strong> • Truck: <strong>{{ $bilty->truckArrival->truck_no ?? ($bilty->truckArrival->truck->truck_no ?? '-') }}</strong></span>
                                    </div>
                                </div>

                                <!-- 3. Consignment / Package Details -->
                                <div class="section-title">Consignment / Package Details</div>
                                <div class="goods-box">
                                    <table class="goods-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 12%;">S.No.</th>
                                                <th style="width: 44%;">Description of Goods</th>
                                                <th style="width: 24%;">Packages</th>
                                                <th style="width: 20%;">Weight</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>01</td>
                                                <td>{{ $bilty->item_name }}</td>
                                                <td>{{ $bilty->received_packages }} / {{ $bilty->booked_packages }} Pkgs</td>
                                                <td>{{ $bilty->weight ?: 'Standard' }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <div class="pkg-highlight">
                                        {{ $bilty->received_packages }} / {{ $bilty->booked_packages }} Pkgs — {{ $bilty->item_name }}
                                    </div>
                                </div>

                                <!-- 4. Grand Total + Charges -->
                                <div class="fin-grid">
                                    <div class="grand-box">
                                        <div class="grand-label">Grand Total</div>
                                        <div class="grand-val" style="color: {{ (float)$bilty->balance_amount > 0 ? '#dc2626' : '#16a34a' }};">
                                            Rs. {{ number_format((float) $bilty->balance_amount, 2) }}
                                        </div>
                                        <span class="pay-pill pay-{{ $bilty->payment_type }}">
                                            @if($bilty->payment_type === 'paid' || $bilty->is_pp) Paid
                                            @elseif($bilty->payment_type === 'monthly_credit') Party Account
                                            @else To-Pay @endif
                                        </span>
                                    </div>
                                    <div class="charges-box">
                                        <table class="charges-table">
                                            <tr>
                                                <td class="lbl">Freight Charges:</td>
                                                <td class="val">{{ $bilty->is_pp ? 'PP' : 'Rs. ' . number_format((float) $bilty->freight_amount, 2) }}</td>
                                            </tr>
                                            <tr>
                                                <td class="lbl">Labour / Loading:</td>
                                                <td class="val">Rs. {{ number_format((float) $bilty->labour_amount, 2) }}</td>
                                            </tr>
                                            <tr>
                                                <td class="lbl">Service Charges:</td>
                                                <td class="val">Rs. {{ number_format((float) $bilty->other_charges, 2) }}</td>
                                            </tr>
                                            <tr class="net-row">
                                                <td class="lbl" style="color: #0f172a;">Net Payable:</td>
                                                <td class="val">Rs. {{ number_format((float) $bilty->net_amount, 2) }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <!-- 5. Expanding Ruled Notes (Left) + Booking Clerk Sign (Right) & Footer -->
                            <div style="flex-grow: 1; display: flex; flex-direction: column; justify-content: flex-end; margin-top: 6px;">
                                <div style="flex-grow: 1; display: grid; grid-template-columns: 1fr 1fr; margin-bottom: 5px;">
                                    <div style="border-right: 1px solid #94a3b8; display: flex; flex-direction: column; justify-content: space-evenly; padding-right: 8px;">
                                        @for($r = 0; $r < 4; $r++)
                                            <div style="border-bottom: 1px solid #cbd5e1; height: 14px;"></div>
                                        @endfor
                                    </div>
                                    <div style="display: flex; flex-direction: column; justify-content: flex-end; padding-left: 10px; padding-bottom: 2px;">
                                        <div class="sig-line" style="flex: 0 0 auto;">Booking Clerk Sign</div>
                                    </div>
                                </div>
                                <div style="background: #14532d; color: #ffffff; border-radius: 4px; padding: 3.5px 7px; text-align: center; font-size: 7.5px; font-weight: 700; letter-spacing: 0.3px;">
                                    <div>DAILY SERVICE: ALL PAKISTAN CITIES</div>
                                    <div style="font-size: 7px; font-weight: 600; color: #e2e8f0; margin-top: 1px;">Complaints Cell: 0300-0000000</div>
                                </div>
                                <div class="disclaimer">
                                    <strong>Terms &amp; Conditions:</strong> Company is responsible for records/claims for 15 days only; no complaints will be entertained afterwards.
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</body>
</html>
