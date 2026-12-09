<x-layouts.admin title="Daftar Artikel">
    <div class="space-y-6">
        <!-- Page Header -->
        <x-page-header
            title="Artikel & Berita"
            description="Kelola publikasi artikel, berita blog, serta optimalisasi mesin pencari (SEO)."
        >
            <x-slot:actions>
                <x-button
                    variant="primary"
                    size="sm"
                    :href="route('admin.articles.create')"
                    class="shadow-md shadow-[#00B7FF]/20"
                >
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tulis Artikel Baru
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <!-- Notification Alerts -->
        @if (session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-3 shadow-xs">
                <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-bold">Berhasil!</p>
                    <p class="text-xs">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        <!-- Status Filter Tabs & Metrics Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center p-1.5 bg-slate-100 rounded-2xl border border-slate-200 shadow-xs max-w-fit flex-wrap">
                <a
                    href="{{ route('admin.articles.index', array_merge(request()->except('status', 'page'), [])) }}"
                    class="px-4 py-2 rounded-xl text-xs font-semibold transition-all flex items-center gap-1.5 {{ !request('status') ? 'bg-white text-slate-900 shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Semua
                    <span class="text-[10px] px-1.5 py-0.5 rounded-full {{ !request('status') ? 'bg-slate-100 text-slate-800' : 'bg-slate-200 text-slate-600' }}">
                        {{ $counts['all'] }}
                    </span>
                </a>

                <a
                    href="{{ route('admin.articles.index', array_merge(request()->except('page'), ['status' => 'published'])) }}"
                    class="px-4 py-2 rounded-xl text-xs font-semibold transition-all flex items-center gap-1.5 {{ request('status') === 'published' ? 'bg-white text-emerald-600 shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Dipublikasikan
                    <span class="text-[10px] px-1.5 py-0.5 rounded-full {{ request('status') === 'published' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                        {{ $counts['published'] }}
                    </span>
                </a>

                <a
                    href="{{ route('admin.articles.index', array_merge(request()->except('page'), ['status' => 'draft'])) }}"
                    class="px-4 py-2 rounded-xl text-xs font-semibold transition-all flex items-center gap-1.5 {{ request('status') === 'draft' ? 'bg-white text-amber-600 shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Draf
                    <span class="text-[10px] px-1.5 py-0.5 rounded-full {{ request('status') === 'draft' ? 'bg-amber-50 text-amber-700' : 'bg-slate-200 text-slate-600' }}">
                        {{ $counts['draft'] }}
                    </span>
                </a>

                <a
                    href="{{ route('admin.articles.index', array_merge(request()->except('page'), ['status' => 'archived'])) }}"
                    class="px-4 py-2 rounded-xl text-xs font-semibold transition-all flex items-center gap-1.5 {{ request('status') === 'archived' ? 'bg-white text-slate-700 shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Arsip
                    <span class="text-[10px] px-1.5 py-0.5 rounded-full {{ request('status') === 'archived' ? 'bg-slate-200 text-slate-800' : 'bg-slate-200 text-slate-600' }}">
                        {{ $counts['archived'] }}
                    </span>
                </a>
            </div>

            <!-- Search and Category Filter -->
            <form method="GET" action="{{ route('admin.articles.index') }}" class="flex items-center gap-2.5">
                @if (request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif

                <div class="relative w-48 sm:w-56">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari artikel..."
                        class="w-full pl-8 pr-3 py-2 text-xs rounded-xl bg-white border border-slate-200 text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#00B7FF]/30"
                    />
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>

                <select
                    name="category_id"
                    onchange="this.form.submit()"
                    class="px-3 py-2 text-xs rounded-xl bg-white border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#00B7FF]/30"
                >
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>

                <x-button type="submit" variant="primary" size="sm">Cari</x-button>

                @if (request()->hasAny(['search', 'category_id', 'status']))
                    <a href="{{ route('admin.articles.index') }}" class="p-2 text-slate-400 hover:text-slate-600 text-xs" title="Reset filter">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </a>
                @endif
            </form>
        </div>

        <!-- Articles Table Card -->
        <x-card class="overflow-hidden p-0">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4 w-16">Thumbnail</th>
                            <th class="py-3.5 px-4">Judul & Ringkasan</th>
                            <th class="py-3.5 px-4">Kategori</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th class="py-3.5 px-4 text-center">Skor SEO</th>
                            <th class="py-3.5 px-4">Tanggal Rilis</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($articles as $art)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <!-- Thumbnail -->
                                <td class="py-3.5 px-4">
                                    <div class="w-14 h-10 rounded-xl overflow-hidden bg-slate-100 border border-slate-200 shrink-0 flex items-center justify-center shadow-xs">
                                        @if ($art->featured_image)
                                            <img src="{{ $art->featured_image }}" alt="{{ $art->title }}" class="w-full h-full object-cover" />
                                        @else
                                            <svg class="w-5 h-5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                        @endif
                                    </div>
                                </td>

                                <!-- Title, Author, Reading Time -->
                                <td class="py-3.5 px-4 max-w-sm sm:max-w-md">
                                    <a
                                        href="{{ route('admin.articles.edit', $art) }}"
                                        class="font-bold text-slate-800 hover:text-[#00B7FF] line-clamp-1 text-sm transition-colors"
                                    >
                                        {{ $art->title }}
                                    </a>
                                    <div class="flex items-center gap-2 mt-1 text-[11px] text-slate-400">
                                        <span class="flex items-center gap-1">
                                            <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                            {{ $art->author->name ?? 'Admin' }}
                                        </span>
                                        <span>•</span>
                                        <span>{{ $art->reading_time }} mnt baca</span>
                                        @if (!empty($art->tags) && count($art->tags) > 0)
                                            <span>•</span>
                                            <span class="text-slate-500 font-medium">#{{ $art->tags[0] }}</span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Category -->
                                <td class="py-3.5 px-4">
                                    @if ($art->category)
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200"
                                        >
                                            <span class="w-2 h-2 rounded-full" style="background-color: {{ $art->category->color ?: '#00B7FF' }}"></span>
                                            {{ $art->category->name }}
                                        </span>
                                    @else
                                        <span class="text-slate-400 italic">Tanpa Kategori</span>
                                    @endif
                                </td>

                                <!-- Status -->
                                <td class="py-3.5 px-4 text-center">
                                    @if ($art->status === 'published')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-600 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                            Terbit
                                        </span>
                                    @elseif ($art->status === 'draft')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-600 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span>
                                            Draf
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">
                                            Arsip
                                        </span>
                                    @endif
                                </td>

                                <!-- SEO Score -->
                                <td class="py-3.5 px-4 text-center">
                                    @php
                                        $score = $art->seo_score;
                                        $badgeColor = $score >= 80 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($score >= 50 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200');
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $badgeColor }}" title="Skor kelayakan SEO artikel">
                                        SEO: {{ $score }}%
                                    </span>
                                </td>

                                <!-- Published Date -->
                                <td class="py-3.5 px-4 text-slate-500 text-[11px]">
                                    {{ $art->published_at ? $art->published_at->format('d M Y, H:i') : '-' }}
                                </td>

                                <!-- Actions -->
                                <td class="py-3.5 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a
                                            href="{{ route('admin.articles.edit', $art) }}"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-cyan-600 hover:bg-cyan-50 transition-colors"
                                            title="Edit Artikel"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </a>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.articles.destroy', $art) }}"
                                            data-confirm="Apakah Anda yakin ingin menghapus artikel '{{ addslashes($art->title) }}'?"
                                            data-confirm-title="Hapus Artikel"
                                            data-confirm-type="danger"
                                            class="inline-block"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                                title="Hapus Artikel"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-14 text-center text-slate-400">
                                    <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto mb-3 text-slate-400">
                                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                                        </svg>
                                    </div>
                                    <p class="font-bold text-slate-700 text-sm">Belum ada artikel ditemukan</p>
                                    <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">Mulai bagikan wawasan, berita, atau cerita menarik dengan menulis artikel baru.</p>
                                    <div class="mt-4">
                                        <x-button variant="primary" size="sm" :href="route('admin.articles.create')">
                                            Tulis Artikel Pertama
                                        </x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($articles->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">
                    {{ $articles->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.admin>
