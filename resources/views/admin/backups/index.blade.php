<x-layouts.admin title="Backup Database & Assets">
    <div
        x-data="{
            createModalOpen: false,
            deleteModalOpen: false,
            targetFileName: '',
            isSubmitting: false,
            backupType: 'all',

            confirmDelete(fileName) {
                this.targetFileName = fileName;
                this.deleteModalOpen = true;
            }
        }"
        class="space-y-6"
    >
        <!-- Top Header & Action -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs font-medium text-slate-400 mb-1">
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-[#00B7FF] transition-colors">Dashboard</a>
                    <span>/</span>
                    <span class="text-slate-700 font-semibold">Backup Database & Assets</span>
                </nav>
                <h1 class="text-2xl font-black tracking-tight text-slate-900">Backup Database & Assets</h1>
                <p class="text-xs text-slate-500 mt-0.5">Kelola pencadangan arsip ZIP database MySQL dan berkas aset media (Local Storage & Google Drive).</p>
            </div>

            <div class="flex items-center gap-2.5">
                <button
                    type="button"
                    @click="createModalOpen = true"
                    class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-[#00B7FF] hover:bg-[#009de0] rounded-xl shadow-xs hover:shadow-md hover:shadow-[#00B7FF]/25 transition-all cursor-pointer active:scale-[0.98]"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Buat Backup Baru
                </button>
            </div>
        </div>

        <!-- 4 KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Total Backup Files -->
            <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-[#00B7FF]/10 text-[#00B7FF] flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total File Arsip</p>
                    <p class="text-xl font-bold text-slate-900 mt-0.5">{{ $stats['total_count'] }} <span class="text-xs font-medium text-slate-400">File ZIP</span></p>
                </div>
            </div>

            <!-- Total Storage Size -->
            <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-500 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Kapasitas Penyimpanan</p>
                    <p class="text-xl font-bold text-slate-900 mt-0.5">{{ $stats['total_size'] }}</p>
                </div>
            </div>

            <!-- Latest Backup Time -->
            <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-sky-50 text-sky-500 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Backup Terakhir</p>
                    <p class="text-xl font-bold text-slate-900 mt-0.5">{{ $stats['latest_backup'] }}</p>
                </div>
            </div>

            <!-- Google Drive Status -->
            <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs flex items-center gap-4">
                @if ($storageStatuses['google_drive']['configured'])
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Google Drive</p>
                        <p class="text-sm font-bold text-emerald-600 mt-0.5 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            Terhubung
                        </p>
                    </div>
                @else
                    <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 00-9.78 2.096A4.001 4.001 0 003 15z"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Google Drive</p>
                        <p class="text-sm font-bold text-slate-500 mt-0.5 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-slate-300"></span>
                            Local Storage Saja
                        </p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Google Drive & Storage Integration Banner -->
        <x-card class="bg-gradient-to-r from-slate-50 to-sky-50/40 border-slate-200/80">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $storageStatuses['google_drive']['configured'] ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $storageStatuses['google_drive']['configured'] ? 'bg-emerald-600' : 'bg-slate-500' }}"></span>
                            Google Drive: {{ $storageStatuses['google_drive']['status_label'] }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-sky-800">
                            <span class="w-1.5 h-1.5 rounded-full bg-sky-600"></span>
                            Local Storage: Aktif (storage/app/backup)
                        </span>
                        @if ($storageStatuses['r2']['configured'])
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                R2: {{ $storageStatuses['r2']['bucket'] }}
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        {{ $storageStatuses['google_drive']['description'] }}
                    </p>
                </div>

                @if (! $storageStatuses['google_drive']['configured'])
                    <div class="shrink-0 p-3 bg-white/80 rounded-xl border border-slate-200 text-[11px] text-slate-600 space-y-1">
                        <p class="font-bold text-slate-800 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 text-[#00B7FF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Panduan Sinkronisasi Google Drive:
                        </p>
                        <p class="text-slate-500">Tambahkan variabel berikut pada file <code class="font-mono text-slate-800 bg-slate-100 px-1 py-0.5 rounded">.env</code>:</p>
                        <code class="block font-mono text-[10px] text-slate-700 bg-slate-100/80 p-1.5 rounded">GOOGLE_DRIVE_CLIENT_ID, SECRET, REFRESH_TOKEN, FOLDER_ID</code>
                    </div>
                @endif
            </div>
        </x-card>

        <!-- Backups List Table -->
        <x-card class="bg-white border-slate-100 p-0 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Daftar Berkas Arsip Backup (.zip)</h3>
                    <p class="text-xs text-slate-400">Seluruh file arsip yang tersimpan di disk backup lokal dan siap diunduh.</p>
                </div>
                <span class="text-xs font-semibold px-2.5 py-1 bg-slate-100 text-slate-700 rounded-lg">
                    {{ count($backups) }} Berkas Tersedia
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/75 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="px-5 py-3.5">Nama Berkas ZIP</th>
                            <th class="px-5 py-3.5">Ukuran</th>
                            <th class="px-5 py-3.5">Tanggal Dibuat</th>
                            <th class="px-5 py-3.5">Penyimpanan</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                        @forelse ($backups as $backup)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <!-- File Name -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 border border-amber-200/50">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="font-mono font-bold text-slate-900 flex items-center gap-1.5">
                                                {{ $backup['file_name'] }}
                                                <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-amber-100 text-amber-800">ZIP</span>
                                            </div>
                                            <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                                {{ $backup['relative_path'] }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Size -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-mono font-semibold bg-slate-100 text-slate-800">
                                        {{ $backup['size_formatted'] }}
                                    </span>
                                </td>

                                <!-- Created At -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="font-medium text-slate-900">{{ $backup['created_at_human'] }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">{{ $backup['created_at'] }}</div>
                                </td>

                                <!-- Destination Storage -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-sky-50 text-sky-700 border border-sky-200">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 00-9.78 2.096A4.001 4.001 0 003 15z"/></svg>
                                            Local Storage
                                        </span>
                                        @if ($storageStatuses['google_drive']['configured'])
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200" title="Sinkronisasi Google Drive Aktif">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                Drive Ready
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Actions -->
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <!-- Download Button -->
                                        <a
                                            href="{{ route('admin.backups.download', $backup['file_name']) }}"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-[#00B7FF] hover:bg-[#009de0] rounded-xl shadow-2xs hover:shadow-xs transition-all cursor-pointer"
                                            title="Unduh berkas arsip ZIP ke komputer"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            Download
                                        </a>

                                        <!-- Delete Button -->
                                        <button
                                            type="button"
                                            @click="confirmDelete('{{ $backup['file_name'] }}')"
                                            class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
                                            title="Hapus berkas backup"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center">
                                    <x-empty-state
                                        title="Belum Ada Berkas Backup"
                                        description="Belum ada arsip pencadangan data sistem yang dibuat. Klik tombol 'Buat Backup Baru' untuk memulai pencadangan pertama Anda."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <!-- Create Backup Modal -->
        <div
            x-show="createModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
            style="background-color: rgba(15, 23, 42, 0.45); backdrop-filter: blur(4px);"
        >
            <div
                @click.away="if (!isSubmitting) createModalOpen = false"
                class="bg-white rounded-2xl shadow-2xl border border-slate-100 w-full max-w-lg overflow-hidden animate-in fade-in zoom-in duration-150"
            >
                <form
                    method="POST"
                    action="{{ route('admin.backups.create') }}"
                    @submit="isSubmitting = true"
                >
                    @csrf

                    <!-- Modal Header -->
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-[#00B7FF]/10 text-[#00B7FF] flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Buat Pencadangan Baru</h3>
                                <p class="text-[11px] text-slate-400">Pilih cakupan data yang ingin di-backup ke file ZIP.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="createModalOpen = false"
                            :disabled="isSubmitting"
                            class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition-colors disabled:opacity-50"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 space-y-4 text-xs text-slate-700">
                        <p class="font-semibold text-slate-800">Pilih Jenis Backup:</p>

                        <!-- Option 1: Full Backup -->
                        <label
                            class="flex items-start gap-3 p-3.5 rounded-xl border transition-all cursor-pointer select-none"
                            :class="backupType === 'all' ? 'border-[#00B7FF] bg-[#00B7FF]/5 ring-1 ring-[#00B7FF]' : 'border-slate-200 hover:border-slate-300'"
                        >
                            <input
                                type="radio"
                                name="type"
                                value="all"
                                x-model="backupType"
                                class="mt-0.5 text-[#00B7FF] focus:ring-[#00B7FF]"
                            />
                            <div class="space-y-0.5">
                                <div class="font-bold text-slate-900 flex items-center gap-1.5">
                                    📦 Backup Lengkap (Database & Assets)
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-[#00B7FF] text-white">Rekomendasi</span>
                                </div>
                                <p class="text-[11px] text-slate-500 leading-relaxed">
                                    Mencakup dump seluruh database MySQL dan berkas unggahan publik (gambar media library, avatar, dll.) yang dikompresi menjadi satu file ZIP.
                                </p>
                            </div>
                        </label>

                        <!-- Option 2: Database Only -->
                        <label
                            class="flex items-start gap-3 p-3.5 rounded-xl border transition-all cursor-pointer select-none"
                            :class="backupType === 'db' ? 'border-[#00B7FF] bg-[#00B7FF]/5 ring-1 ring-[#00B7FF]' : 'border-slate-200 hover:border-slate-300'"
                        >
                            <input
                                type="radio"
                                name="type"
                                value="db"
                                x-model="backupType"
                                class="mt-0.5 text-[#00B7FF] focus:ring-[#00B7FF]"
                            />
                            <div class="space-y-0.5">
                                <div class="font-bold text-slate-900">
                                    🗄️ Hanya Database MySQL
                                </div>
                                <p class="text-[11px] text-slate-500 leading-relaxed">
                                    Hanya mengekspor skema dan seluruh baris tabel basis data ke dalam file SQL di dalam ZIP. Proses sangat cepat dan hemat ruang.
                                </p>
                            </div>
                        </label>

                        <!-- Option 3: Files Only -->
                        <label
                            class="flex items-start gap-3 p-3.5 rounded-xl border transition-all cursor-pointer select-none"
                            :class="backupType === 'files' ? 'border-[#00B7FF] bg-[#00B7FF]/5 ring-1 ring-[#00B7FF]' : 'border-slate-200 hover:border-slate-300'"
                        >
                            <input
                                type="radio"
                                name="type"
                                value="files"
                                x-model="backupType"
                                class="mt-0.5 text-[#00B7FF] focus:ring-[#00B7FF]"
                            />
                            <div class="space-y-0.5">
                                <div class="font-bold text-slate-900">
                                    🖼️ Hanya Berkas Assets & Media
                                </div>
                                <p class="text-[11px] text-slate-500 leading-relaxed">
                                    Hanya mengarsipkan folder berkas unggahan (<code class="font-mono">storage/app/public</code>) tanpa dump database.
                                </p>
                            </div>
                        </label>

                        <div class="p-3 bg-amber-50 rounded-xl border border-amber-200/60 text-[11px] text-amber-800 flex items-start gap-2">
                            <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>Proses backup berjalan di server dan mungkin membutuhkan waktu beberapa detik tergantung ukuran database dan media. File akan otomatis tersimpan di storage lokal dan dikirim ke Google Drive jika aktif.</span>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 flex items-center justify-end gap-3">
                        <button
                            type="button"
                            @click="createModalOpen = false"
                            :disabled="isSubmitting"
                            class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 transition-colors disabled:opacity-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="isSubmitting"
                            class="inline-flex items-center gap-2 px-5 py-2 text-xs font-semibold text-white bg-[#00B7FF] hover:bg-[#009de0] rounded-xl shadow-xs transition-all disabled:opacity-75 cursor-pointer"
                        >
                            <svg x-show="isSubmitting" class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-text="isSubmitting ? 'Memproses Backup...' : 'Mulai Pencadangan Sekarang'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div
            x-show="deleteModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            style="background-color: rgba(15, 23, 42, 0.45); backdrop-filter: blur(4px);"
        >
            <div
                @click.away="deleteModalOpen = false"
                class="bg-white rounded-2xl shadow-2xl border border-slate-100 w-full max-w-md p-6 animate-in fade-in zoom-in duration-150 space-y-4"
            >
                <div class="w-12 h-12 rounded-xl bg-rose-50 text-[#FF8383] flex items-center justify-center mx-auto">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>

                <div class="text-center">
                    <h3 class="text-base font-bold text-slate-900">Hapus Berkas Backup?</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                        Apakah Anda yakin ingin menghapus berkas arsip <code class="font-mono font-semibold text-slate-800" x-text="targetFileName"></code> dari server? File yang dihapus tidak dapat dipulihkan.
                    </p>
                </div>

                <form :action="`{{ url('admin/backups') }}/${targetFileName}`" method="POST" class="flex items-center justify-end gap-3 pt-2">
                    @csrf
                    @method('DELETE')
                    <button
                        type="button"
                        @click="deleteModalOpen = false"
                        class="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 rounded-xl hover:bg-slate-200 transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-4 py-2 text-xs font-semibold text-white bg-rose-600 rounded-xl hover:bg-rose-700 transition-all cursor-pointer shadow-xs"
                    >
                        Ya, Hapus File
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
