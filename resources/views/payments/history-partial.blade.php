{{-- resources/views/payments/history-partial.blade.php --}}
<div class="space-y-4">
    <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-between text-xs">
        <div>
            <div class="font-bold text-slate-900 dark:text-slate-100 font-mono">
                Bilty #{{ $bilty->manual_bilty_no }}
            </div>
            <div class="text-slate-500 mt-0.5">
                Receiver: {{ $bilty->receiver_name }}
            </div>
        </div>
        <div class="text-right">
            <div class="text-slate-500">Net: Rs {{ number_format((float) $bilty->net_amount, 2) }}</div>
            <div class="font-bold text-emerald-600 dark:text-emerald-400">Paid: Rs {{ number_format((float) $bilty->paid_amount, 2) }}</div>
            <div class="font-bold text-rose-600 dark:text-rose-400">Balance: Rs {{ number_format((float) $bilty->balance_amount, 2) }}</div>
        </div>
    </div>

    <div class="divide-y divide-slate-100 dark:divide-slate-800 border border-slate-200 dark:border-slate-800 rounded-lg overflow-hidden">
        @forelse($payments as $payment)
            <div class="p-3 flex items-center justify-between text-xs hover:bg-slate-50 dark:hover:bg-slate-800/50 transition">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-emerald-600 dark:text-emerald-400 font-mono text-sm">
                            Rs {{ number_format((float) $payment->amount, 2) }}
                        </span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-medium uppercase bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                            {{ str_replace('_', ' ', $payment->payment_method) }}
                        </span>
                    </div>
                    <div class="text-[11px] text-slate-500 mt-1">
                        {{ $payment->payment_date ? $payment->payment_date->format('d-M-Y') : '—' }} •
                        Collected by: <strong class="text-slate-700 dark:text-slate-300">{{ $payment->deliveryStaff?->name ?? 'Office / Cashier' }}</strong>
                    </div>
                    @if($payment->transaction_ref || $payment->notes)
                        <div class="text-[11px] text-slate-400 mt-0.5">
                            @if($payment->transaction_ref) Ref: {{ $payment->transaction_ref }} @endif
                            @if($payment->notes) ({{ $payment->notes }}) @endif
                        </div>
                    @endif
                </div>
                <div class="text-right">
                    <span class="text-[10px] text-slate-500">Cashier: {{ $payment->receivedByUser?->name ?? 'System' }}</span>
                </div>
            </div>
        @empty
            <div class="p-6 text-center text-slate-400 text-xs">
                No installment payments recorded for this bilty yet.
            </div>
        @endforelse
    </div>
</div>
