<x-layouts.dashboard title="Smart Alerts">
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.18em] text-accent-500"><span class="w-2 h-2 rounded-full bg-accent-500"></span>Automation Center</div>
                <h1 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Smart Alerts</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Control threshold-based alerts and keep important operations visible.</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="hidden sm:inline-flex items-center gap-2 rounded-full border border-slate-200 dark:border-slate-800 bg-white/70 dark:bg-slate-900/70 px-3 py-2 text-xs text-slate-500 dark:text-slate-400"><i class="ri-notification-3-line text-accent-500"></i> {{ $alerts->total() }} total alerts</span>
                <form method="POST" action="{{ route('smart-alerts.read-all') }}">@csrf<button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-accent-500 hover:bg-accent-600 px-3.5 py-2.5 text-xs font-semibold text-white shadow-sm shadow-accent-500/20 transition-colors"><i class="ri-check-double-line text-sm"></i> Mark all read</button></form>
            </div>
        </div>

        @if(session('success'))<div class="flex items-center gap-3 rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-600 dark:text-emerald-400"><i class="ri-checkbox-circle-line text-lg"></i><span>{{ session('success') }}</span></div>@endif

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-slate-200/80 dark:border-slate-800 px-5 sm:px-6 py-4"><div><h2 class="text-sm font-bold text-slate-900 dark:text-white">Alert rules</h2><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Choose which automated checks are active.</p></div><span class="hidden sm:inline-flex rounded-lg bg-accent-500/10 px-2.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-accent-500">{{ $rules->count() }} rule{{ $rules->count() === 1 ? '' : 's' }}</span></div>
            @foreach($rules as $rule)
                <form method="POST" action="{{ route('smart-alerts.rules.update', $rule) }}" class="group flex flex-col xl:flex-row xl:items-center justify-between gap-5 px-5 sm:px-6 py-5 border-b last:border-0 border-slate-100 dark:border-slate-800 hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition-colors">
                    @csrf
                    <div class="flex items-start gap-3 min-w-0"><div class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-accent-500/10 text-accent-500"><i class="ri-shield-check-line text-xl"></i></div><div class="min-w-0"><h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ $rule->name }}</h3><p class="mt-1 max-w-xl text-xs leading-5 text-slate-500 dark:text-slate-400">{{ $rule->description }}</p></div></div>
                    <div class="flex flex-wrap items-end gap-4 xl:justify-end">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none"><input type="hidden" name="is_enabled" value="0"><input type="checkbox" name="is_enabled" value="1" class="peer sr-only" @checked($rule->is_enabled)><span class="relative h-6 w-11 rounded-full bg-slate-200 dark:bg-slate-700 transition-colors peer-checked:bg-accent-500 after:absolute after:left-1 after:top-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow-sm after:transition-transform peer-checked:after:translate-x-5"></span><span class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ $rule->is_enabled ? 'Enabled' : 'Disabled' }}</span></label>
                        <label class="block"><span class="mb-1.5 block text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Alert threshold</span><span class="flex h-10 w-44 items-center rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 focus-within:border-accent-500 focus-within:ring-2 focus-within:ring-accent-500/10"><span class="pl-3 text-xs font-bold text-slate-400">Rs.</span><input name="threshold_amount" type="number" min="0" step="0.01" value="{{ $rule->threshold_amount }}" class="w-full border-0 bg-transparent px-2 text-sm font-semibold text-slate-900 dark:text-white focus:outline-none focus:ring-0"></span></label>
                        <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-xl border border-accent-500/20 bg-accent-500/10 px-4 text-xs font-bold text-accent-600 dark:text-accent-400 hover:bg-accent-500 hover:text-white transition-colors"><i class="ri-save-3-line"></i> Save rule</button>
                    </div>
                </form>
            @endforeach
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-slate-200/80 dark:border-slate-800 px-5 sm:px-6 py-4"><div><h2 class="text-sm font-bold text-slate-900 dark:text-white">Alert history</h2><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Click an alert to mark it read and open its related record.</p></div><i class="ri-history-line text-lg text-slate-400"></i></div>
            @forelse($alerts as $alert)
                <a href="{{ route('smart-alerts.read', $alert) }}" class="block border-b last:border-0 border-slate-100 dark:border-slate-800 px-5 sm:px-6 py-4 hover:bg-slate-50 dark:hover:bg-slate-800/40 {{ $alert->read_at ? 'opacity-60' : '' }}"><div class="flex items-start gap-3"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $alert->severity === 'critical' ? 'bg-rose-500/10 text-rose-500' : 'bg-amber-500/10 text-amber-500' }}"><i class="ri-notification-{{ $alert->read_at ? 'line' : 'badge-line' }}"></i></span><div class="min-w-0 flex-1"><div class="flex flex-wrap items-center gap-2"><h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ $alert->title }}</h3>@if(!$alert->read_at)<span class="rounded-full bg-accent-500/10 px-2 py-0.5 text-[10px] font-bold text-accent-500">Unread</span>@endif</div><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $alert->message }}</p><time class="mt-2 block text-[10px] text-slate-400">{{ $alert->created_at->diffForHumans() }}</time></div><i class="ri-arrow-right-s-line mt-1 text-slate-400"></i></div></a>
            @empty
                <div class="px-5 sm:px-6 py-12 text-center"><div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400"><i class="ri-notification-off-line text-2xl"></i></div><p class="mt-3 text-sm font-semibold text-slate-700 dark:text-slate-300">No alerts yet</p><p class="mt-1 text-xs text-slate-500">Enabled rules will appear here when their conditions are met.</p></div>
            @endforelse
            @if($alerts->hasPages())<div class="border-t border-slate-100 dark:border-slate-800 px-5 sm:px-6 py-4">{{ $alerts->links() }}</div>@endif
        </section>
    </div>
</x-layouts.dashboard>
