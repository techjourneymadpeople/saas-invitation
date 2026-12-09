<x-layouts.admin title="Pusat Notifikasi">
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">
                    <span>Admin Panel</span>
                    <span>/</span>
                    <span class="text-[#00B7FF]">Notifikasi</span>
                </div>
                <h1 class="text-2xl font-bold text-slate-800 tracking-tight flex items-center gap-2">
                    <span>Pusat Notifikasi</span>
                    @if($counts['unread'] > 0)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#00B7FF]/15 text-[#0096D6] border border-[#00B7FF]/20">
                            {{ $counts['unread'] }} Belum Dibaca
                        </span>
                    @endif
                </h1>
                <p class="text-xs text-slate-500 mt-1">
                    Kelola seluruh pemberitahuan, aktivitas penting, dan informasi pembaruan sistem.
                </p>
            </div>

            <!-- Header Actions -->
            <div class="flex items-center gap-2 self-start sm:self-auto">
                @if($counts['unread'] > 0)
                    <form method="POST" action="{{ route('admin.notifications.mark-all-read') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-linear-to-r from-[#00B7FF] to-[#0096D6] rounded-xl shadow-xs hover:shadow-md transition-all cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Tandai Semua Dibaca</span>
                        </button>
                    </form>
                @endif

                @if($counts['read'] > 0)
                    <form
                        method="POST"
                        action="{{ route('admin.notifications.clear-read') }}"
                        data-confirm="Apakah Anda yakin ingin menghapus seluruh notifikasi yang sudah dibaca?"
                        data-confirm-title="Bersihkan Notifikasi Terbaca"
                        data-confirm-type="danger"
                    >
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200/80 rounded-xl transition-all cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            <span>Bersihkan Terbaca</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Metric KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <!-- Total -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Notifikasi</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($counts['total']) }}</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">Seluruh riwayat notifikasi Anda</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                </div>
            </div>

            <!-- Unread -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Belum Dibaca</p>
                    <h3 class="text-2xl font-bold text-[#0096D6] mt-1">{{ number_format($counts['unread']) }}</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">Perlu perhatian atau tindakan Anda</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-sky-50 text-[#00B7FF] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>

            <!-- Read -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Sudah Dibaca</p>
                    <h3 class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($counts['read']) }}</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">Telah ditinjau sebelumnya</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Filter Bar & Search -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
            <!-- Filter Tabs -->
            <div class="inline-flex p-1 bg-slate-100 rounded-xl border border-slate-200/80 shrink-0 self-start">
                <a
                    href="{{ route('admin.notifications.index', ['status' => 'all', 'search' => $search]) }}"
                    class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition-all {{ $status === 'all' ? 'bg-white text-slate-800 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}"
                >
                    Semua ({{ $counts['total'] }})
                </a>
                <a
                    href="{{ route('admin.notifications.index', ['status' => 'unread', 'search' => $search]) }}"
                    class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition-all {{ $status === 'unread' ? 'bg-white text-slate-800 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}"
                >
                    Belum Dibaca ({{ $counts['unread'] }})
                </a>
                <a
                    href="{{ route('admin.notifications.index', ['status' => 'read', 'search' => $search]) }}"
                    class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition-all {{ $status === 'read' ? 'bg-white text-slate-800 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}"
                >
                    Sudah Dibaca ({{ $counts['read'] }})
                </a>
            </div>

            <!-- Keyword Search Form -->
            <form method="GET" action="{{ route('admin.notifications.index') }}" class="flex items-center gap-2 grow max-w-md">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="relative grow">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari judul atau isi notifikasi..."
                        class="w-full pl-9 pr-3.5 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 placeholder-slate-400 focus:bg-white focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all"
                    />
                </div>
                <button
                    type="submit"
                    class="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer shrink-0"
                >
                    Cari
                </button>
                @if($search)
                    <a
                        href="{{ route('admin.notifications.index', ['status' => $status]) }}"
                        class="px-2.5 py-2 text-xs font-semibold text-slate-400 hover:text-slate-600 rounded-xl transition-colors shrink-0"
                        title="Reset pencarian"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Notifications List -->
        <div class="space-y-3">
            @forelse($notifications as $notification)
                @php
                    $isUnread = is_null($notification->read_at);
                    $type = $notification->data['type'] ?? 'info';
                    $title = $notification->data['title'] ?? 'Notifikasi Sistem';
                    $message = $notification->data['message'] ?? '';
                    $actionUrl = $notification->data['action_url'] ?? null;
                    $actionLabel = $notification->data['action_label'] ?? 'Lihat Tautan';

                    $colorClasses = match($type) {
                        'success' => 'bg-emerald-50 text-emerald-600 border-emerald-200',
                        'warning' => 'bg-amber-50 text-amber-600 border-amber-200',
                        'danger' => 'bg-rose-50 text-rose-600 border-rose-200',
                        default => 'bg-sky-50 text-[#00B7FF] border-sky-200',
                    };
                @endphp

                <div class="bg-white rounded-2xl p-5 border transition-all hover:shadow-xs {{ $isUnread ? 'border-sky-300/80 bg-sky-50/20' : 'border-slate-200/80' }}">
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        <!-- Left Icon & Details -->
                        <div class="flex items-start gap-3.5 grow">
                            <div class="w-10 h-10 rounded-xl shrink-0 flex items-center justify-center border {{ $colorClasses }}">
                                @if($type === 'success')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                @elseif($type === 'warning')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                @elseif($type === 'danger')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                @else
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @endif
                            </div>

                            <div class="grow min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-bold text-slate-800">{{ $title }}</h3>
                                    @if($isUnread)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#00B7FF]/15 text-[#0096D6]">
                                            Baru
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ $message }}</p>
                                <div class="flex items-center gap-3 text-[11px] text-slate-400 mt-2">
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        {{ $notification->created_at->isoFormat('D MMMM Y, HH:mm') }} ({{ $notification->created_at->diffForHumans() }})
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Right Action Buttons -->
                        <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                            @if($actionUrl)
                                <form method="POST" action="{{ route('admin.notifications.read', $notification->id) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-[#0096D6] bg-sky-50 hover:bg-sky-100 border border-sky-200/80 rounded-xl transition-all cursor-pointer"
                                    >
                                        <span>{{ $actionLabel }}</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                        </svg>
                                    </button>
                                </form>
                            @elseif($isUnread)
                                <form method="POST" action="{{ route('admin.notifications.read', $notification->id) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all cursor-pointer"
                                    >
                                        <span>Tandai Dibaca</span>
                                    </button>
                                </form>
                            @endif

                            <!-- Delete Notification -->
                            <form
                                method="POST"
                                action="{{ route('admin.notifications.destroy', $notification->id) }}"
                                data-confirm="Hapus notifikasi ini dari riwayat Anda?"
                                data-confirm-title="Hapus Notifikasi"
                                data-confirm-type="danger"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-all cursor-pointer"
                                    title="Hapus notifikasi"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl p-12 border border-slate-200/80 shadow-xs text-center">
                    <div class="w-16 h-16 rounded-3xl bg-sky-50 text-[#00B7FF] mx-auto flex items-center justify-center mb-4 shadow-xs">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-800">Tidak Ada Notifikasi</h3>
                    <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                        @if($status === 'unread')
                            Hebat! Seluruh notifikasi Anda sudah ditinjau dan dibaca.
                        @elseif($status === 'read')
                            Belum ada notifikasi yang telah Anda tandai sebagai dibaca.
                        @else
                            Saat ini belum ada pemberitahuan atau aktivitas baru yang masuk ke sistem Anda.
                        @endif
                    </p>
                    @if($status !== 'all' || $search)
                        <div class="mt-4">
                            <a
                                href="{{ route('admin.notifications.index') }}"
                                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all"
                            >
                                Reset Filter & Pencarian
                            </a>
                        </div>
                    @endif
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($notifications->hasPages())
            <div class="pt-4">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
</x-layouts.admin>
