<x-layouts.admin title="Audit Activity Log">
    <div
        x-data="{
            detailModalOpen: false,
            clearModalOpen: false,
            loadingDetail: false,
            activeLog: null,

            openDetail(id) {
                this.loadingDetail = true;
                this.detailModalOpen = true;
                this.activeLog = null;

                fetch(`{{ url('admin/activity-logs') }}/${id}`)
                    .then(res => res.json())
                    .then(data => {
                        this.activeLog = data;
                        this.loadingDetail = false;
                    })
                    .catch(err => {
                        console.error(err);
                        this.loadingDetail = false;
                    });
            }
        }"
        class="space-y-6"
    >
        <!-- Top Header & Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs font-medium text-slate-400 mb-1">
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-[#00B7FF] transition-colors">Dashboard</a>
                    <span>/</span>
                    <span class="text-slate-700 font-semibold">Audit Activity Log</span>
                </nav>
                <h1 class="text-2xl font-black tracking-tight text-slate-900">Audit Activity Log</h1>
                <p class="text-xs text-slate-500 mt-0.5">Rekaman jejak aktivitas sistem, perubahan data model, serta riwayat otentikasi admin.</p>
            </div>

            @hasrole('super-admin')
                <div class="flex items-center gap-2.5">
                    <button
                        type="button"
                        @click="clearModalOpen = true"
                        class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-rose-600 bg-rose-50 border border-rose-200 rounded-xl hover:bg-rose-100 hover:border-rose-300 transition-all shadow-xs cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        Bersihkan Seluruh Log
                    </button>
                </div>
            @endhasrole
        </div>

        <!-- 4 KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Total Activities -->
            <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-[#00B7FF]/10 text-[#00B7FF] flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Aktivitas</p>
                    <p class="text-xl font-bold text-slate-900 mt-0.5">{{ number_format($stats['total']) }}</p>
                </div>
            </div>

            <!-- Login / Logout -->
            <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-500 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Sesi Masuk & Keluar</p>
                    <p class="text-xl font-bold text-slate-900 mt-0.5">{{ number_format($stats['auth']) }}</p>
                </div>
            </div>

            <!-- Create & Update Data -->
            <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-sky-50 text-sky-500 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Perubahan Data (CRUD)</p>
                    <p class="text-xl font-bold text-slate-900 mt-0.5">{{ number_format($stats['crud']) }}</p>
                </div>
            </div>

            <!-- Deletions -->
            <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-rose-50 text-[#FF8383] flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Penghapusan Data</p>
                    <p class="text-xl font-bold text-slate-900 mt-0.5">{{ number_format($stats['delete']) }}</p>
                </div>
            </div>
        </div>

        <!-- Filter Toolbar -->
        <x-card class="bg-white border-slate-100">
            <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                    <!-- Keyword Search -->
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Pencarian</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input
                                type="text"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Cari deskripsi, pelaku, modul..."
                                class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all"
                            />
                        </div>
                    </div>

                    <!-- Event Filter -->
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Tindakan / Event</label>
                        <select
                            name="event"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all"
                        >
                            <option value="">Semua Tindakan</option>
                            <option value="login" @selected(request('event') === 'login')>Login</option>
                            <option value="logout" @selected(request('event') === 'logout')>Logout</option>
                            <option value="created" @selected(request('event') === 'created')>Created (Tambah)</option>
                            <option value="updated" @selected(request('event') === 'updated')>Updated (Ubah)</option>
                            <option value="deleted" @selected(request('event') === 'deleted')>Deleted (Hapus)</option>
                        </select>
                    </div>

                    <!-- Log Name / Modul Filter -->
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Modul Sistem</label>
                        <select
                            name="log_name"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all"
                        >
                            <option value="">Semua Modul</option>
                            @foreach ($logNames as $name)
                                <option value="{{ $name }}" @selected(request('log_name') === $name)>
                                    {{ strtoupper($name) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Date From -->
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Dari Tanggal</label>
                        <input
                            type="date"
                            name="date_from"
                            value="{{ request('date_from') }}"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all"
                        />
                    </div>

                    <!-- Date To -->
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Sampai Tanggal</label>
                        <input
                            type="date"
                            name="date_to"
                            value="{{ request('date_to') }}"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all"
                        />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-1 border-t border-slate-100">
                    <a
                        href="{{ route('admin.activity-logs.index') }}"
                        class="px-3.5 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer"
                    >
                        Reset Filter
                    </a>
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-[#00B7FF] hover:bg-[#009de0] rounded-xl shadow-xs hover:shadow-md hover:shadow-[#00B7FF]/25 transition-all cursor-pointer active:scale-[0.98]"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        Terapkan Filter
                    </button>
                </div>
            </form>
        </x-card>

        <!-- Activity Table -->
        <x-card class="bg-white border-slate-100 p-0 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/75 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="px-5 py-3.5">Waktu</th>
                            <th class="px-5 py-3.5">Pelaku</th>
                            <th class="px-5 py-3.5">Aksi / Event</th>
                            <th class="px-5 py-3.5">Modul</th>
                            <th class="px-5 py-3.5">Deskripsi Kegiatan</th>
                            <th class="px-5 py-3.5 text-right">Rincian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                        @forelse ($activities as $activity)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <!-- Timestamp -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="font-medium text-slate-900">{{ $activity->created_at->diffForHumans() }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">{{ format_datetime($activity->created_at) }}</div>
                                </td>

                                <!-- Causer / Pelaku -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if ($activity->causer)
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 overflow-hidden flex items-center justify-center shrink-0">
                                                @if ($activity->causer->avatar_url)
                                                    <img src="{{ $activity->causer->avatar_url }}" alt="{{ $activity->causer->name }}" class="w-full h-full object-cover">
                                                @else
                                                    <span class="text-xs font-bold text-slate-600">{{ strtoupper(substr($activity->causer->name, 0, 2)) }}</span>
                                                @endif
                                            </div>
                                            <div>
                                                <div class="font-semibold text-slate-900">{{ $activity->causer->name }}</div>
                                                <div class="text-[11px] text-slate-400">{{ $activity->causer->email }}</div>
                                            </div>
                                        </div>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                            <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/></svg>
                                            Sistem Otomatis
                                        </span>
                                    @endif
                                </td>

                                <!-- Event Badge -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @php
                                        $event = $activity->event ?? 'unknown';
                                    @endphp
                                    @if ($event === 'created' || $event === 'login')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            {{ strtoupper($event) }}
                                        </span>
                                    @elseif ($event === 'updated')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-[#00B7FF] border border-sky-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#00B7FF]"></span>
                                            UPDATED
                                        </span>
                                    @elseif ($event === 'deleted' || $event === 'logout')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-[#FF8383] border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#FF8383]"></span>
                                            {{ strtoupper($event) }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            {{ strtoupper($event) }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Log Name / Modul -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="inline-block px-2 py-0.5 text-[11px] font-mono font-bold uppercase rounded bg-slate-100 text-slate-700">
                                        {{ $activity->log_name ?? 'DEFAULT' }}
                                    </span>
                                </td>

                                <!-- Description -->
                                <td class="px-5 py-3.5 max-w-md">
                                    <div class="font-medium text-slate-800 line-clamp-2">
                                        {{ $activity->description }}
                                    </div>
                                    @if ($activity->subject_type)
                                        <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                            Subjek: {{ class_basename($activity->subject_type) }} #{{ $activity->subject_id }}
                                        </div>
                                    @endif
                                </td>

                                <!-- Action (Detail) -->
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openDetail({{ $activity->id }})"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-slate-600 bg-white border border-slate-200 rounded-lg hover:text-[#00B7FF] hover:border-[#00B7FF]/40 hover:bg-[#00B7FF]/5 transition-all cursor-pointer shadow-2xs"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        Rincian
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <x-empty-state
                                        title="Belum Ada Log Aktivitas"
                                        description="Tidak ada catatan rekaman aktivitas yang sesuai dengan filter pencarian Anda."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if ($activities->hasPages())
                <div class="px-5 py-4 border-t border-slate-100">
                    {{ $activities->links() }}
                </div>
            @endif
        </x-card>

        <!-- Detail Inspection Modal (Alpine.js) -->
        <div
            x-show="detailModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 overflow-y-auto"
            style="background-color: rgba(15, 23, 42, 0.45); backdrop-filter: blur(4px);"
        >
            <div
                @click.away="detailModalOpen = false"
                class="bg-white rounded-2xl shadow-2xl border border-slate-100 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden animate-in fade-in zoom-in duration-150"
            >
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-[#00B7FF]/10 text-[#00B7FF] flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Rincian Audit Log Aktivitas</h3>
                            <p class="text-[11px] text-slate-400" x-text="activeLog ? `Log ID: #${activeLog.id} • ${activeLog.created_at}` : 'Memuat data...'"></p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="detailModalOpen = false"
                        class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition-colors"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 overflow-y-auto space-y-5 text-xs text-slate-700">
                    <!-- Loading state -->
                    <template x-if="loadingDetail">
                        <div class="py-12 flex flex-col items-center justify-center gap-3">
                            <div class="w-8 h-8 border-3 border-[#00B7FF] border-t-transparent rounded-full animate-spin"></div>
                            <span class="text-xs text-slate-500 font-medium">Mengambil rincian log...</span>
                        </div>
                    </template>

                    <!-- Content State -->
                    <template x-if="!loadingDetail && activeLog">
                        <div class="space-y-5">
                            <!-- Main Info Summary -->
                            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-2.5">
                                <div class="text-sm font-bold text-slate-900" x-text="activeLog.description"></div>
                                <div class="grid grid-cols-2 gap-2 text-[11px] pt-2 border-t border-slate-200/60">
                                    <div>
                                        <span class="text-slate-400">Modul:</span>
                                        <span class="font-mono font-semibold text-slate-800 uppercase ml-1" x-text="activeLog.log_name"></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400">Tindakan:</span>
                                        <span class="font-semibold text-slate-800 uppercase ml-1" x-text="activeLog.event"></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400">Pelaku:</span>
                                        <span class="font-semibold text-slate-800 ml-1" x-text="activeLog.causer ? activeLog.causer.name : 'Sistem'"></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400">Waktu:</span>
                                        <span class="font-semibold text-slate-800 ml-1" x-text="activeLog.created_at_human"></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Network & Client Info (if present in custom_properties) -->
                            <template x-if="activeLog.custom_properties && (activeLog.custom_properties.ip || activeLog.custom_properties.user_agent)">
                                <div class="p-3.5 bg-sky-50/50 rounded-xl border border-sky-100 text-[11px] space-y-1">
                                    <p class="font-bold text-sky-900 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                        Informasi Jaringan & Klien
                                    </p>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1 text-sky-800 pt-1">
                                        <div>
                                            <span class="font-medium">IP Address:</span>
                                            <span class="font-mono ml-1" x-text="activeLog.custom_properties.ip || '-'"></span>
                                        </div>
                                        <div>
                                            <span class="font-medium">Guard:</span>
                                            <span class="ml-1" x-text="activeLog.custom_properties.guard || 'web'"></span>
                                        </div>
                                    </div>
                                    <div class="text-sky-800 truncate" :title="activeLog.custom_properties.user_agent">
                                        <span class="font-medium">User-Agent:</span>
                                        <span class="ml-1 text-[10px] text-sky-700" x-text="activeLog.custom_properties.user_agent"></span>
                                    </div>
                                </div>
                            </template>

                            <!-- Diff: New vs Old Attributes -->
                            <template x-if="Object.keys(activeLog.new_attributes || {}).length > 0 || Object.keys(activeLog.old_attributes || {}).length > 0">
                                <div class="space-y-3">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-[#00B7FF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                        Perubahan Nilai Atribut (Data Diff)
                                    </h4>

                                    <div class="rounded-xl border border-slate-200 overflow-hidden">
                                        <table class="w-full text-left text-xs">
                                            <thead>
                                                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold text-slate-500">
                                                    <th class="px-3 py-2">Atribut</th>
                                                    <th class="px-3 py-2 text-rose-600 bg-rose-50/50">Sebelumnya (Old)</th>
                                                    <th class="px-3 py-2 text-emerald-600 bg-emerald-50/50">Sesudahnya (New)</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                <template x-for="attr in Object.keys(activeLog.new_attributes || {})" :key="attr">
                                                    <tr>
                                                        <td class="px-3 py-2 font-mono font-semibold text-slate-700" x-text="attr"></td>
                                                        <td class="px-3 py-2 font-mono text-[11px] text-rose-700 bg-rose-50/20 break-all" x-text="activeLog.old_attributes ? JSON.stringify(activeLog.old_attributes[attr]) : '-'"></td>
                                                        <td class="px-3 py-2 font-mono text-[11px] text-emerald-700 bg-emerald-50/20 break-all" x-text="JSON.stringify(activeLog.new_attributes[attr])"></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </template>

                            <!-- Raw Custom Properties / JSON payload -->
                            <template x-if="Object.keys(activeLog.custom_properties || {}).length > 0">
                                <div class="space-y-1.5">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800">Data Properti Tambahan:</h4>
                                    <pre class="p-3 bg-slate-900 text-slate-200 rounded-xl text-[11px] font-mono overflow-x-auto max-h-48" x-text="JSON.stringify(activeLog.custom_properties, null, 2)"></pre>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-3 border-t border-slate-100 bg-slate-50/50 flex justify-end">
                    <button
                        type="button"
                        @click="detailModalOpen = false"
                        class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 transition-colors cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- Clear Logs Confirmation Modal -->
        @hasrole('super-admin')
            <div
                x-show="clearModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                style="background-color: rgba(15, 23, 42, 0.45); backdrop-filter: blur(4px);"
            >
                <div
                    @click.away="clearModalOpen = false"
                    class="bg-white rounded-2xl shadow-2xl border border-slate-100 w-full max-w-md p-6 animate-in fade-in zoom-in duration-150 space-y-4"
                >
                    <div class="w-12 h-12 rounded-xl bg-rose-50 text-[#FF8383] flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>

                    <div class="text-center">
                        <h3 class="text-base font-bold text-slate-900">Bersihkan Seluruh Log Aktivitas?</h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Tindakan ini akan mengosongkan seluruh riwayat log aktivitas yang tersimpan di dalam basis data. Data yang telah dihapus tidak dapat dikembalikan.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.activity-logs.clear') }}" class="flex items-center justify-end gap-3 pt-2">
                        @csrf
                        @method('DELETE')
                        <button
                            type="button"
                            @click="clearModalOpen = false"
                            class="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 rounded-xl hover:bg-slate-200 transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 text-xs font-semibold text-white bg-rose-600 rounded-xl hover:bg-rose-700 transition-all cursor-pointer shadow-xs"
                        >
                            Ya, Bersihkan Sekarang
                        </button>
                    </form>
                </div>
            </div>
        @endhasrole
    </div>
</x-layouts.admin>
