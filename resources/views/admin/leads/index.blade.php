<x-layouts.admin title="Laporan Leads">
    <div
        x-data="{
            detailModalOpen: false,
            deleteModalOpen: false,
            activeLead: null,
            deleteUrl: '',
            deleteName: '',
            openDetail(lead) {
                this.activeLead = lead;
                this.detailModalOpen = true;
            },
            confirmDelete(url, name) {
                this.deleteUrl = url;
                this.deleteName = name;
                this.deleteModalOpen = true;
            }
        }"
        class="space-y-6"
    >
        <!-- Page Header -->
        <x-page-header
            title="Laporan Leads & Prospek"
            description="Pantau seluruh kontak penawaran, konsultasi, dan calon pelanggan yang masuk dari website secara terstruktur."
        >
            <x-slot:actions>
                <div class="flex items-center gap-2">
                    <a
                        href="{{ route('admin.leads.export') }}"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold bg-white text-slate-700 border border-slate-200/80 shadow-xs hover:bg-slate-50 transition-all"
                    >
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Ekspor Data (CSV)
                    </a>
                </div>
            </x-slot:actions>
        </x-page-header>

        <!-- KPI Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Total Leads -->
            <x-card class="relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Leads</p>
                        <h3 class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['total']) }}</h3>
                        <p class="text-[11px] text-slate-400 mt-1">Seluruh kontak masuk</p>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-sky-50 text-[#00B7FF] flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                </div>
                <div class="absolute bottom-0 inset-x-0 h-1 bg-[#00B7FF]"></div>
            </x-card>

            <!-- New Leads -->
            <x-card class="relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Leads Baru</p>
                        <h3 class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['new']) }}</h3>
                        <p class="text-[11px] text-sky-600 font-semibold mt-1">Perlu ditindaklanjuti</p>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-sky-100/60 text-sky-600 flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                    </div>
                </div>
                <div class="absolute bottom-0 inset-x-0 h-1 bg-sky-500"></div>
            </x-card>

            <!-- In Progress Leads -->
            <x-card class="relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Sedang Diproses</p>
                        <h3 class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['in_progress']) }}</h3>
                        <p class="text-[11px] text-amber-600 font-semibold mt-1">Tahap follow-up</p>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                        </svg>
                    </div>
                </div>
                <div class="absolute bottom-0 inset-x-0 h-1 bg-amber-500"></div>
            </x-card>

            <!-- Converted Leads -->
            <x-card class="relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Terkonversi</p>
                        <h3 class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['converted']) }}</h3>
                        <p class="text-[11px] text-emerald-600 font-semibold mt-1">Klien berhasil didapat</p>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="absolute bottom-0 inset-x-0 h-1 bg-emerald-500"></div>
            </x-card>
        </div>

        <!-- Filter & Search Bar -->
        <x-card :padding="false">
            <div class="p-4 sm:p-5 border-b border-slate-100">
                <form action="{{ route('admin.leads.index') }}" method="GET" class="flex flex-col sm:flex-row items-center gap-3">
                    <!-- Search Input -->
                    <div class="relative grow w-full sm:w-auto">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Cari nama, email, telepon, atau instansi..."
                            class="w-full pl-10 pr-4 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200/80 text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#00B7FF]/30 focus:border-[#00B7FF]"
                        />
                    </div>

                    <!-- Status Filter -->
                    <div class="w-full sm:w-48 shrink-0">
                        <select
                            name="status"
                            class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200/80 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#00B7FF]/30"
                        >
                            <option value="">Semua Status</option>
                            @foreach ($statuses as $stKey => $stVal)
                                <option value="{{ $stKey }}" {{ request('status') === $stKey ? 'selected' : '' }}>
                                    {{ $stVal['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Source Filter -->
                    <div class="w-full sm:w-48 shrink-0">
                        <select
                            name="source"
                            class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200/80 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#00B7FF]/30"
                        >
                            <option value="">Semua Sumber</option>
                            @foreach ($sources as $src)
                                <option value="{{ $src }}" {{ request('source') === $src ? 'selected' : '' }}>
                                    {{ $src }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center gap-2 w-full sm:w-auto shrink-0">
                        <button
                            type="submit"
                            class="px-4 py-2 rounded-xl text-xs font-semibold bg-gradient-to-r from-[#00B7FF] to-[#0096D6] text-white hover:opacity-90 transition-all shadow-xs cursor-pointer flex items-center justify-center gap-1.5 w-full sm:w-auto"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                            Filter
                        </button>
                        @if (request()->hasAny(['search', 'status', 'source']))
                            <a
                                href="{{ route('admin.leads.index') }}"
                                class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Leads Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 bg-slate-50/70 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="px-5 py-3.5">Prospek / Kontak</th>
                            <th class="px-5 py-3.5">Perusahaan & Sumber</th>
                            <th class="px-5 py-3.5">Kebutuhan / Pesan</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Waktu Masuk</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($leads as $lead)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <!-- Contact Name & Details -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="font-bold text-slate-900 text-sm">{{ $lead->name }}</div>
                                    <div class="flex items-center gap-2 text-[11px] text-slate-400 mt-0.5">
                                        <span>{{ $lead->email }}</span>
                                        @if ($lead->phone)
                                            <span>•</span>
                                            <span>{{ $lead->phone }}</span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Company & Source -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">{{ $lead->company ?: '-' }}</div>
                                    <div class="inline-flex items-center gap-1 text-[10px] text-slate-500 mt-0.5 px-2 py-0.5 rounded-md bg-slate-100">
                                        {{ $lead->source }}
                                    </div>
                                </td>

                                <!-- Subject & Message Snippet -->
                                <td class="px-5 py-3.5 max-w-xs">
                                    <div class="font-semibold text-slate-800 truncate" title="{{ $lead->subject }}">
                                        {{ $lead->subject ?: 'Tanpa Judul' }}
                                    </div>
                                    <div class="text-[11px] text-slate-400 truncate mt-0.5" title="{{ $lead->message }}">
                                        {{ $lead->message ?: '-' }}
                                    </div>
                                </td>

                                <!-- Status Badge -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $lead->status_meta['bg'] }}">
                                        {{ $lead->status_meta['label'] }}
                                    </span>
                                </td>

                                <!-- Created Timestamp -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="font-medium text-slate-900">{{ $lead->created_at->diffForHumans() }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ format_datetime($lead->created_at) }}</div>
                                </td>

                                <!-- Actions -->
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <!-- Open Detail & Follow Up Modal -->
                                        <button
                                            type="button"
                                            @click="openDetail({{ json_encode($lead) }})"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-[#00B7FF] hover:bg-[#00B7FF]/10 transition-colors cursor-pointer"
                                            title="Lihat Detail & Tindak Lanjut"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </button>

                                        <!-- Delete Button -->
                                        <button
                                            type="button"
                                            @click="confirmDelete('{{ route('admin.leads.destroy', $lead) }}', '{{ $lead->name }}')"
                                            class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                            title="Hapus Prospek"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                    <svg class="w-10 h-10 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                    </svg>
                                    <p class="font-medium text-xs">Belum ada data leads / prospek yang masuk.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if ($leads->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $leads->links() }}
                </div>
            @endif
        </x-card>

        <!-- Detail & Follow Up Modal Drawer -->
        <div
            x-show="detailModalOpen"
            class="fixed inset-0 z-50 overflow-y-auto"
            x-cloak
        >
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="detailModalOpen = false"></div>

            <div class="min-h-screen px-4 flex items-center justify-center p-4">
                <div
                    class="relative bg-white rounded-3xl max-w-xl w-full p-6 shadow-2xl border border-slate-200 text-slate-800 my-8 transition-all"
                    @click.stop
                >
                    <!-- Modal Header -->
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">Detail & Tindak Lanjut Prospek</h3>
                            <p class="text-xs text-slate-400 mt-0.5" x-text="activeLead ? `ID: #${activeLead.id} • Sumber: ${activeLead.source}` : ''"></p>
                        </div>
                        <button
                            type="button"
                            @click="detailModalOpen = false"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <!-- Lead Information -->
                    <template x-if="activeLead">
                        <div class="space-y-4 py-4 text-xs">
                            <!-- Contact details grid -->
                            <div class="grid grid-cols-2 gap-3 p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                                <div>
                                    <span class="text-slate-400 block text-[10px] uppercase font-bold">Nama Lengkap</span>
                                    <span class="font-bold text-slate-900 text-sm" x-text="activeLead.name"></span>
                                </div>
                                <div>
                                    <span class="text-slate-400 block text-[10px] uppercase font-bold">Perusahaan / Instansi</span>
                                    <span class="font-semibold text-slate-800" x-text="activeLead.company || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-slate-400 block text-[10px] uppercase font-bold">Email</span>
                                    <a :href="`mailto:${activeLead.email}`" class="font-medium text-[#00B7FF] hover:underline" x-text="activeLead.email"></a>
                                </div>
                                <div>
                                    <span class="text-slate-400 block text-[10px] uppercase font-bold">Telepon / WhatsApp</span>
                                    <span class="font-medium text-slate-800" x-text="activeLead.phone || '-'"></span>
                                </div>
                            </div>

                            <!-- Subject & Message -->
                            <div>
                                <span class="text-slate-400 block text-[10px] uppercase font-bold mb-1">Topik Kebutuhan</span>
                                <div class="p-3 rounded-xl bg-slate-50 font-bold text-slate-800" x-text="activeLead.subject || 'Tanpa Judul'"></div>
                            </div>

                            <div>
                                <span class="text-slate-400 block text-[10px] uppercase font-bold mb-1">Pesan Lengkap</span>
                                <div class="p-3.5 rounded-xl bg-slate-50 text-slate-700 leading-relaxed max-h-36 overflow-y-auto whitespace-pre-wrap" x-text="activeLead.message || '-'"></div>
                            </div>

                            <!-- Update Form -->
                            <form :action="`/admin/leads/${activeLead.id}`" method="POST" class="pt-3 border-t border-slate-100 space-y-3">
                                @csrf
                                @method('PUT')

                                <div>
                                    <label class="block text-xs font-bold text-slate-800 mb-1">Perbarui Status Prospek</label>
                                    <select
                                        name="status"
                                        class="w-full text-xs px-3 py-2 rounded-xl bg-white border border-slate-200 text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00B7FF]/30"
                                        x-model="activeLead.status"
                                    >
                                        @foreach ($statuses as $stKey => $stVal)
                                            <option value="{{ $stKey }}">{{ $stVal['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-800 mb-1">Catatan Tindak Lanjut (Internal)</label>
                                    <textarea
                                        name="notes"
                                        rows="3"
                                        placeholder="Catatan hasil telepon, jadwal meeting, penawaran harga..."
                                        class="w-full text-xs px-3 py-2 rounded-xl bg-white border border-slate-200 text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#00B7FF]/30"
                                        x-model="activeLead.notes"
                                    ></textarea>
                                </div>

                                <div class="flex items-center justify-end gap-2 pt-2">
                                    <button
                                        type="button"
                                        @click="detailModalOpen = false"
                                        class="px-4 py-2 rounded-xl text-xs font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors"
                                    >
                                        Tutup
                                    </button>
                                    <button
                                        type="submit"
                                        class="px-5 py-2 rounded-xl text-xs font-bold bg-gradient-to-r from-[#00B7FF] to-[#0096D6] text-white hover:opacity-90 shadow-sm transition-all"
                                    >
                                        Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div
            x-show="deleteModalOpen"
            class="fixed inset-0 z-50 overflow-y-auto"
            x-cloak
        >
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="deleteModalOpen = false"></div>
            <div class="min-h-screen px-4 flex items-center justify-center p-4">
                <div class="relative bg-white rounded-3xl max-w-sm w-full p-6 text-center shadow-2xl border border-slate-200" @click.stop>
                    <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 mx-auto flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900">Hapus Prospek?</h3>
                    <p class="text-xs text-slate-500 mt-1">Data prospek <strong x-text="deleteName"></strong> akan dihapus permanen dari sistem.</p>

                    <form :action="deleteUrl" method="POST" class="mt-6 flex items-center justify-center gap-2">
                        @csrf
                        @method('DELETE')
                        <button
                            type="button"
                            @click="deleteModalOpen = false"
                            class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 shadow-sm transition-all"
                        >
                            Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
