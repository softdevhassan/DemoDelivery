<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consolidated Freight Bill — {{ $party?->name ?? 'Party Statement' }}</title>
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
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .statement-title {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            margin-top: 3px;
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
            border: 1px solid #000000;
            padding: 10px 12px;
            margin-bottom: 12px;
        }
        .party-name {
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
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #000000;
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
        .footer-terms {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px dashed #000000;
            font-size: 9px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .sig-block {
            text-align: center;
            width: 160px;
            border-top: 1px solid #000000;
            padding-top: 4px;
            font-weight: 600;
            font-size: 9px;
        }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="page">

        <!-- Header -->
        <div class="header">
            <div>
                <div class="company-title">{{ $company['brand_name'] ?? 'Demo Delivery Logistics' }}</div>
                <div style="font-size: 10px; font-weight: 700; color: #334155;">CEO: {{ $company['ceo_name'] ?? 'Demo Administrator' }} • Co-Owner: {{ $company['co_owner_name'] ?? 'Demo Operations' }}</div>
                <div class="statement-title">Consolidated Cargo & Freight Bill</div>
                <div style="font-size: 9px; margin-top: 3px;">
                    Generated on: {{ $generatedAt->format('d-M-Y h:i A') }}
                </div>
            </div>
            <div class="contacts">
                <div><strong>Delivery Hub:</strong> {{ $company['office_address'] ?? 'Demo Logistics Hub, Main Commercial Road' }}</div>
                <div><strong>Helpline / Contacts:</strong> {{ $company['local_phone'] ?? '0300-0000000, 0311-0000000, 0322-0000000' }}</div>
            </div>
        </div>

        <!-- Meta Card -->
        <div class="meta-card">
            <div>
                @if(!empty($isSingleParty) && $party)
                    <div class="party-name">{{ $party->name }}</div>
                    <div class="meta-detail"><strong>Phone:</strong> {{ $party->phone ?? '—' }}</div>
                    <div class="meta-detail"><strong>Address:</strong> {{ $party->address ?? '—' }}</div>
                    <div class="meta-detail"><strong>Account Code:</strong> {{ $party->code ?? 'N/A' }}</div>
                @else
                    <div class="party-name">Consolidated Cargo & Delivery Register</div>
                    <div class="meta-detail"><strong>Scope:</strong> Multi-Consignee Combined Manifest & Bill</div>
                    <div class="meta-detail"><strong>Selected Consignments:</strong> {{ $bilties->count() }} Bilties across mixed customers</div>
                    <div class="meta-detail"><strong>Delivery Station:</strong> {{ $company['office_address'] ?? 'Gujranwala Hub' }}</div>
                @endif
            </div>
            <div class="summary-box">
                <div style="font-size: 9px; text-transform: uppercase;">Net Payable Due</div>
                <div class="summary-total">Rs. {{ number_format((float) $bilties->sum('balance_amount'), 2) }}</div>
                <div style="font-size: 9px; margin-top: 3px;">
                    Total Bilties: <strong>{{ $bilties->count() }}</strong> | Pkgs: <strong>{{ $bilties->sum('received_packages') }}</strong>
                </div>
            </div>
        </div>

        <!-- Bilties Itemized Table -->
        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 25px;">#</th>
                    <th style="width: 65px;">Bilty #</th>
                    <th style="width: 120px;">Party / Consignee</th>
                    <th style="width: 65px;">Date</th>
                    <th style="width: 70px;">Truck #</th>
                    <th>Cargo Description</th>
                    <th class="text-center" style="width: 40px;">Pkgs</th>
                    <th class="text-right" style="width: 55px;">Freight</th>
                    <th class="text-right" style="width: 45px;">Labour</th>
                    <th class="text-right" style="width: 45px;">Deliv</th>
                    <th class="text-right" style="width: 60px;">Net Total</th>
                    <th class="text-right" style="width: 50px;">Paid</th>
                    <th class="text-right" style="width: 60px;">Balance</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bilties as $index => $b)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="font-mono font-bold">#{{ $b->manual_bilty_no }}</td>
                        <td class="font-semibold">
                            <div>{{ $b->receiver_name }}</div>
                            @if($b->party && $b->party->name !== $b->receiver_name)
                                <div style="font-size: 8.5px; color: #64748b;">({{ $b->party->name }})</div>
                            @endif
                        </td>
                        <td class="font-mono">{{ $b->truckArrival?->arrival_date ? $b->truckArrival->arrival_date->format('d-M-y') : $b->created_at->format('d-M-y') }}</td>
                        <td class="font-bold">{{ $b->truckArrival?->truck?->truck_no ?? '—' }}</td>
                        <td>{{ $b->item_name }}</td>
                        <td class="text-center font-bold">{{ $b->received_packages }}</td>
                        <td class="text-right font-mono">{{ number_format((float) $b->freight_amount, 2) }}</td>
                        <td class="text-right font-mono">{{ number_format((float) $b->labour_amount, 2) }}</td>
                        <td class="text-right font-mono">{{ number_format((float) $b->other_charges, 2) }}</td>
                        <td class="text-right font-mono font-bold">{{ number_format((float) $b->net_amount, 2) }}</td>
                        <td class="text-right font-mono">{{ number_format((float) $b->paid_amount, 2) }}</td>
                        <td class="text-right font-mono font-bold" style="{{ $b->balance_amount > 0 ? 'color: #b91c1c;' : 'color: #15803d;' }}">
                            {{ number_format((float) $b->balance_amount, 2) }}
                        </td>
                    </tr>
                @endforeach
                <!-- Totals Row -->
                <tr style="background: #f1f5f9; font-weight: bold;">
                    <td colspan="6" style="text-align: right; text-transform: uppercase;">Totals:</td>
                    <td class="text-center font-bold">{{ $bilties->sum('received_packages') }}</td>
                    <td class="text-right font-mono">{{ number_format((float) $bilties->sum('freight_amount'), 2) }}</td>
                    <td class="text-right font-mono">{{ number_format((float) $bilties->sum('labour_amount'), 2) }}</td>
                    <td class="text-right font-mono">{{ number_format((float) $bilties->sum('other_charges'), 2) }}</td>
                    <td class="text-right font-mono">{{ number_format((float) $bilties->sum('net_amount'), 2) }}</td>
                    <td class="text-right font-mono" style="color: #15803d;">{{ number_format((float) $bilties->sum('paid_amount'), 2) }}</td>
                    <td class="text-right font-mono font-bold" style="color: #b91c1c; font-size: 11px;">
                        Rs. {{ number_format((float) $bilties->sum('balance_amount'), 2) }}
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Signatures & Notice -->
        <div class="footer-terms">
            <div style="max-width: 60%;">
                <strong>Terms & Notice:</strong> {{ $company['receipt_footer_notes'] ?? 'Goods once delivered and signed cannot be claimed. Please verify package counts at delivery.' }}
            </div>
            <div style="display: flex; gap: 30px;">
                <div class="sig-block">Customer Signature</div>
                <div class="sig-block">Authorized Cashier</div>
            </div>
        </div>
    </div>
</body>
</html>
