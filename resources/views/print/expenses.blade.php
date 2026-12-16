<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Operating Expenses Statement ({{ $fromDate }} to {{ $toDate }})</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        @page { size: A4 portrait; margin: 10mm; }
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 11px;
            color: #000;
            background: #fff;
            line-height: 1.4;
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
        .report-title {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            text-align: right;
        }
        .category-summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 15px;
        }
        .cat-box {
            border: 1px solid #ccc;
            padding: 6px 10px;
            border-radius: 4px;
            background: #f8fafc;
        }
        .cat-title {
            font-size: 9px;
            text-transform: uppercase;
            color: #555;
            font-weight: bold;
        }
        .cat-amount {
            font-size: 12px;
            font-weight: bold;
            font-family: monospace;
            margin-top: 2px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 6px 8px;
        }
        th {
            background: #f1f5f9;
            text-transform: uppercase;
            font-weight: bold;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-mono { font-family: monospace; }
        .total-row {
            background: #f8fafc;
            font-weight: bold;
            font-size: 11px;
        }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 15px; text-align: right;">
        <button onclick="window.print()" style="padding: 6px 14px; background: #000; color: #fff; border: 0; cursor: pointer; border-radius: 4px; font-weight: bold;">
            🖨 Print Statement
        </button>
    </div>

    <div class="header">
        <div>
            <h1 class="company-title">DEMO DELIVERY LOGISTICS</h1>
            <p class="sub-title">Demo Logistics Hub, Main Commercial Road</p>
            <p class="sub-title">CEO: Demo Administrator • Co-Owner: Demo Operations • Tel: 0300-0000000, 0311-0000000, 0322-0000000</p>
        </div>
        <div style="text-align: right;">
            <div class="report-title">OPERATING EXPENSES STATEMENT</div>
            <p style="font-size: 10px; margin-top: 4px;">Period: {{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }} to {{ \Carbon\Carbon::parse($toDate)->format('d M Y') }}</p>
            <p style="font-size: 9px; color: #555;">Generated: {{ date('d-M-Y h:i A') }}</p>
        </div>
    </div>

    <!-- Category Summary Breakdown -->
    <div class="category-summary">
        @foreach($byCategory as $categoryName => $catTotal)
            <div class="cat-box">
                <span class="cat-title">{{ $categoryName }}</span>
                <div class="cat-amount">Rs. {{ number_format((float)$catTotal, 2) }}</div>
            </div>
        @endforeach
    </div>

    <!-- Expenses Detail Table -->
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">#</th>
                <th style="width: 80px;">Code</th>
                <th style="width: 75px;">Date</th>
                <th>Category</th>
                <th>Account (COA)</th>
                <th>Paid To</th>
                <th>Paid From</th>
                <th>Description</th>
                <th class="text-right" style="width: 85px;">Amount (Rs.)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($expenses as $idx => $exp)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="font-mono font-bold">{{ $exp->code }}</td>
                    <td>{{ $exp->expense_date ? $exp->expense_date->format('d-M-Y') : '—' }}</td>
                    <td><strong>{{ $exp->category }}</strong></td>
                    <td class="font-mono">[{{ $exp->expenseAccount->code }}] {{ $exp->expenseAccount->name }}</td>
                    <td>{{ $exp->paid_to ?? '—' }}</td>
                    <td>{{ $exp->paymentAccount->name ?? 'Cash Counter' }}</td>
                    <td>{{ $exp->notes ?? '—' }}</td>
                    <td class="text-right font-mono font-bold">{{ number_format((float)$exp->amount, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 20px;">No expenses found for this period.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="8" class="text-right" style="text-transform: uppercase;">Grand Total Expenses:</td>
                <td class="text-right font-mono" style="font-size: 12px; color: #b91c1c;">Rs. {{ number_format($totalAmount, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div style="display: flex; justify-content: space-between; margin-top: 40px; text-align: center;">
        <div style="border-top: 1px solid #000; width: 180px; padding-top: 4px; font-weight: bold; text-transform: uppercase; font-size: 10px;">
            Prepared By
        </div>
        <div style="border-top: 1px solid #000; width: 180px; padding-top: 4px; font-weight: bold; text-transform: uppercase; font-size: 10px;">
            Accountant
        </div>
        <div style="border-top: 1px solid #000; width: 180px; padding-top: 4px; font-weight: bold; text-transform: uppercase; font-size: 10px;">
            CEO / Owner Signature
        </div>
    </div>
</body>
</html>

