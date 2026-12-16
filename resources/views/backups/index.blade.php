<x-layouts.dashboard title="Manual Database Backups">
    <x-slot:header>
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                Manual Database Backups
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Take on-demand manual ZIP backups, restore snapshots, or upload archives. Automated background backups are stored separately in your configured directory.
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <form method="POST" action="{{ route('backups.create') }}" class="inline shrink-0">
                @csrf
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-semibold text-xs transition-colors whitespace-nowrap shrink-0"
                >
                    <i class="ri-database-2-line text-base"></i>
                    <span class="whitespace-nowrap">Take Backup Now</span>
                </button>
            </form>
        </div>
    </x-slot:header>

    <!-- Metrics Cards (Zero box-shadow, crisp 1px borders) -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Backups</span>
                <div class="w-8 h-8 rounded-lg bg-accent-500/10 text-accent-500 flex items-center justify-center">
                    <i class="ri-folder-zip-line text-lg"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                {{ number_format($stats['total_count']) }}
            </p>
        </div>

        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Disk Used</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-500 flex items-center justify-center">
                    <i class="ri-hard-drive-2-line text-lg"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-600 dark:text-emerald-400">
                {{ $stats['total_size_formatted'] }}
            </p>
        </div>

        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Latest Backup</span>
                <div class="w-8 h-8 rounded-lg bg-sky-500/10 text-sky-500 flex items-center justify-center">
                    <i class="ri-time-line text-lg"></i>
                </div>
            </div>
            <p class="mt-2 text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100 truncate" title="{{ $stats['latest_backup'] ?? 'None' }}">
                {{ $stats['latest_backup'] ? \Carbon\Carbon::parse($stats['latest_backup'])->diffForHumans() : 'No backups yet' }}
            </p>
        </div>

        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Database</span>
                <div class="w-8 h-8 rounded-lg bg-purple-500/10 text-purple-500 flex items-center justify-center">
                    <i class="ri-server-line text-lg"></i>
                </div>
            </div>
            <p class="mt-2 text-base font-bold font-mono tracking-tight text-purple-600 dark:text-purple-400 truncate">
                {{ $stats['database_name'] }}
            </p>
        </div>
    </div>

    <!-- Upload & Restore Toolbars -->
    <div x-data="{ uploadOpen: false, restoreUploadOpen: false }" class="space-y-4">
        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Manual Tools:</span>
                <button
                    type="button"
                    @click="uploadOpen = !uploadOpen; restoreUploadOpen = false"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-semibold transition-colors"
                >
                    <i class="ri-upload-2-line text-sm"></i>
                    <span>Upload Backup</span>
                </button>

                <button
                    type="button"
                    @click="restoreUploadOpen = !restoreUploadOpen; uploadOpen = false"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-400 hover:bg-amber-500/20 text-xs font-semibold transition-colors"
                >
                    <i class="ri-refresh-line text-sm"></i>
                    <span>Upload & Restore</span>
                </button>
            </div>

            <span class="text-[11px] text-slate-400 font-mono">
                ZIP Archive (SQL + Uploads) • Pure PHP Dumper
            </span>
        </div>

        <!-- Upload Only Drawer -->
        <div x-show="uploadOpen" x-cloak class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/75 dark:bg-slate-950/75">
            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 mb-1">
                Upload Backup Archive (.zip, .sql, or .sql.gz)
            </h3>
            <p class="text-xs text-slate-500 mb-3">
                Upload a backup file into storage for safekeeping or future restoration.
            </p>
            <form method="POST" action="{{ route('backups.upload') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                @csrf
                <input
                    type="file"
                    name="backup_file"
                    accept=".zip,.sql,.gz"
                    required
                    class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border file:border-slate-200 dark:file:border-slate-800 file:text-xs file:font-semibold file:bg-white dark:file:bg-slate-900 file:text-slate-700 dark:file:text-slate-300 hover:file:bg-slate-100 cursor-pointer"
                >
                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-semibold text-xs transition-colors"
                    >
                        Upload
                    </button>
                    <button
                        type="button"
                        @click="uploadOpen = false"
                        class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:text-slate-700 transition-colors"
                    >
                        Close
                    </button>
                </div>
            </form>
        </div>

        <!-- Upload & Immediate Restore Drawer -->
        <div x-show="restoreUploadOpen" x-cloak class="p-5 rounded-2xl border border-rose-500/30 bg-rose-500/5">
            <div class="flex items-start gap-3 mb-3">
                <i class="ri-alert-line text-lg text-rose-500 shrink-0 mt-0.5"></i>
                <div>
                    <h3 class="text-sm font-bold text-rose-700 dark:text-rose-400">
                        Upload & Immediate Restore (Dangerous)
                    </h3>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Uploading will immediately restore the database snapshot and unpack uploaded files into public/uploads. Ensure you take a fresh backup first.
                    </p>
                </div>
            </div>

            <form
                method="POST"
                action="{{ route('backups.upload-and-restore') }}"
                enctype="multipart/form-data"
                onsubmit="return confirm('DANGER: This will immediately replace all current database tables and restore files with the contents of the uploaded backup. Are you absolutely certain you want to proceed?');"
                class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3"
            >
                @csrf
                <input
                    type="file"
                    name="backup_file"
                    accept=".zip,.sql,.gz"
                    required
                    class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border file:border-slate-200 dark:file:border-slate-800 file:text-xs file:font-semibold file:bg-white dark:file:bg-slate-900 file:text-slate-700 dark:file:text-slate-300 hover:file:bg-slate-100 cursor-pointer"
                >
                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs transition-colors"
                    >
                        Upload & Execute Restore
                    </button>
                    <button
                        type="button"
                        @click="restoreUploadOpen = false"
                        class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:text-slate-700 transition-colors"
                    >
                        Close
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Backups Table -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/50">
                        <th class="py-3 px-4 font-semibold text-slate-600 dark:text-slate-400">Backup File</th>
                        <th class="py-3 px-4 font-semibold text-slate-600 dark:text-slate-400">Contents / Manifest</th>
                        <th class="py-3 px-4 font-semibold text-slate-600 dark:text-slate-400">File Size</th>
                        <th class="py-3 px-4 font-semibold text-slate-600 dark:text-slate-400">Created At</th>
                        <th class="py-3 px-4 font-semibold text-slate-600 dark:text-slate-400 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    @forelse ($backups as $b)
                        <tr class="hover:bg-slate-50/75 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg @if($b['extension'] === 'zip') bg-emerald-500/10 text-emerald-500 border border-emerald-500/20 @else bg-accent-500/10 text-accent-500 border border-accent-500/20 @endif flex items-center justify-center shrink-0">
                                        @if($b['extension'] === 'zip')
                                            <i class="ri-folder-zip-line text-base"></i>
                                        @else
                                            <i class="ri-file-code-line text-base"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <span class="font-mono font-semibold text-slate-900 dark:text-slate-100 block">
                                            {{ $b['filename'] }}
                                        </span>
                                        <span class="text-[11px] text-slate-400">
                                            @if($b['extension'] === 'zip')
                                                ZIP Archive (SQL + Uploads)
                                            @elseif($b['extension'] === 'gz')
                                                GZ Compressed SQL
                                            @else
                                                SQL Dump
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                @if(!empty($b['manifest']))
                                    <div class="inline-flex items-center gap-2">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-mono text-[11px]">
                                            <i class="ri-table-line text-[11px] text-slate-400"></i>
                                            {{ $b['manifest']['tables_count'] ?? 0 }} tables
                                        </span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-mono text-[11px]">
                                            <i class="ri-database-line text-[11px] text-slate-400"></i>
                                            {{ number_format($b['manifest']['rows_count'] ?? 0) }} rows
                                        </span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 font-mono text-[11px]">
                                            <i class="ri-file-upload-line text-[11px] text-emerald-500"></i>
                                            {{ $b['manifest']['uploaded_files_count'] ?? 0 }} uploads
                                        </span>
                                    </div>
                                @else
                                    <span class="text-slate-400 text-xs italic">Legacy SQL</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 font-mono font-semibold text-slate-700 dark:text-slate-300">
                                {{ $b['size_formatted'] }}
                            </td>

                            <td class="py-3.5 px-4">
                                <span class="font-mono text-slate-700 dark:text-slate-300 block">
                                    {{ $b['created_at'] }}
                                </span>
                                <span class="text-[11px] text-slate-400">
                                    {{ $b['relative_time'] }}
                                </span>
                            </td>

                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <!-- Download Button -->
                                    <a
                                        href="{{ route('backups.download', $b['filename']) }}"
                                        class="p-1.5 rounded-lg text-slate-500 hover:text-accent-500 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                                        title="Download Backup"
                                    >
                                        <i class="ri-download-2-line text-sm"></i>
                                    </a>

                                    <!-- Restore Button -->
                                    <form
                                        method="POST"
                                        action="{{ route('backups.restore', $b['filename']) }}"
                                        onsubmit="return confirm('Restore database and files from backup \'{{ $b['filename'] }}\'? All existing data will be overwritten with the snapshot.');"
                                        class="inline"
                                    >
                                        @csrf
                                        <button
                                            type="submit"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-amber-500 hover:bg-amber-50 dark:hover:bg-amber-950/30 transition-colors"
                                            title="Restore Database & Files"
                                        >
                                            <i class="ri-history-line text-sm"></i>
                                        </button>
                                    </form>

                                    <!-- Delete Button -->
                                    <form
                                        method="POST"
                                        action="{{ route('backups.destroy', $b['filename']) }}"
                                        onsubmit="return confirm('Delete backup file \'{{ $b['filename'] }}\'? This cannot be undone.');"
                                        class="inline"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors"
                                            title="Delete File"
                                        >
                                            <i class="ri-delete-bin-line text-sm"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400 dark:text-slate-500">
                                <i class="ri-database-2-line text-3xl mb-2 block text-slate-300 dark:text-slate-700"></i>
                                <span>No database backups found in storage. Click "Take Backup Now" to create your first snapshot.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.dashboard>
