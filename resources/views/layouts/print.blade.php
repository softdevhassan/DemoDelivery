<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $title ?? 'Print Document' }} — Demo Delivery</title>

    @vite(['resources/css/app.css'])

    <style>
        @media print {
            body {
                background-color: #ffffff !important;
                color: #000000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print {
                display: none !important;
            }
            @page {
                margin: 10mm;
            }
        }
    </style>
</head>
<body class="bg-white text-slate-900 font-sans antialiased p-4 sm:p-8 min-h-screen">
    <!-- Non-Print Header Toolbar -->
    <div class="no-print mb-6 flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50">
        <div class="flex items-center gap-2">
            <span class="font-bold text-sm tracking-tight">Document Preview</span>
            <span class="text-xs text-slate-400">| {{ $title ?? 'Print View' }}</span>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick="window.print()"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 text-white hover:bg-slate-800 text-xs font-medium cursor-pointer"
            >
                <i class="ri-printer-line"></i>
                <span>Print Document</span>
            </button>
            <button
                type="button"
                onclick="window.history.back()"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-medium cursor-pointer"
            >
                <i class="ri-arrow-left-line"></i>
                <span>Back</span>
            </button>
        </div>
    </div>

    <!-- Print Document Content Container -->
    <div class="max-w-4xl mx-auto">
        {!! $slot !!}
    </div>

    @if (request()->has('autoprint'))
        <script>
            window.addEventListener('load', () => {
                setTimeout(() => window.print(), 300);
            });
        </script>
    @endif
</body>
</html>
