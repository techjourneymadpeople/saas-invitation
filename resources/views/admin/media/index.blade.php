<x-layouts.admin title="Media Library">
    <div x-data="{
        showUploadZone: false,
        showDetailModal: false,
        showDeleteModal: false,
        deleteAction: '',
        deleteName: '',
        copiedToast: false,

        // Selected Media Detail
        activeMedia: {
            id: null,
            name: '',
            file_name: '',
            url: '',
            disk: '',
            size: '',
            formatted_size: '',
            dimensions: '',
            mime_type: '',
            type: 'image',
            category_label: 'Gambar',
            alt_text: '',
            created_at: '',
            user_name: ''
        },

        openDetail(media) {
            this.activeMedia = {
                id: media.id,
                name: media.name,
                file_name: media.file_name,
                url: media.url,
                disk: media.disk,
                size: media.size,
                formatted_size: media.formatted_size,
                dimensions: media.dimensions || '-',
                mime_type: media.mime_type,
                type: media.type || (media.mime_type && media.mime_type.startsWith('video/') ? 'video' : (media.mime_type && media.mime_type.startsWith('image/') ? 'image' : 'document')),
                category_label: media.category_label || (media.mime_type && media.mime_type.startsWith('video/') ? 'Video' : (media.mime_type && media.mime_type.startsWith('image/') ? 'Gambar' : 'Dokumen')),
                alt_text: media.alt_text || '',
                created_at: media.created_at,
                user_name: media.user ? media.user.name : 'Sistem'
            };
            this.showDetailModal = true;
        },

        openDelete(action, name) {
            this.deleteAction = action;
            this.deleteName = name;
            this.showDeleteModal = true;
        },

        copyUrl(url) {
            navigator.clipboard.writeText(url).then(() => {
                this.copiedToast = true;
                setTimeout(() => { this.copiedToast = false; }, 2500);
            }).catch(err => {
                console.error('Failed to copy: ', err);
            });
        }
    }">
        <!-- Page Header -->
        <x-page-header
            title="Media Library"
            description="Pusat penyimpanan berkas media: Gambar (maks 10MB, auto-convert WebP), Video (maks 100MB), dan Dokumen (maks 10MB)."
        >
            <x-slot:actions>
                <x-button
                    variant="gradient"
                    size="sm"
                    @click="showUploadZone = !showUploadZone"
                    class="font-bold shadow-md shadow-[#00B7FF]/20"
                >
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <span x-text="showUploadZone ? 'Tutup Unggah' : 'Unggah Berkas Baru'"></span>
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <!-- Stats & Storage Indicator Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
            <!-- Storage Provider Card -->
            <div class="relative overflow-hidden p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Target Penyimpanan</span>
                        @if ($storageInfo['is_r2'])
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-cyan-100 dark:cyan-900/50 text-cyan-700 dark:text-cyan-300">
                                Cloudflare R2
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300">
                                Storage Public (Fallback)
                            </span>
                        @endif
                    </div>
                    <p class="text-base font-bold text-slate-900 dark:text-slate-100 mt-1">
                        {{ $storageInfo['name'] }}
                    </p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">
                        {{ $storageInfo['description'] }}
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr {{ $storageInfo['is_r2'] ? 'from-cyan-500/20 to-blue-500/20 text-cyan-500' : 'from-amber-500/20 to-orange-500/20 text-amber-500' }} flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 00-9.78 2.096A4.001 4.001 0 003 15z" />
                    </svg>
                </div>
            </div>

            <!-- Total Media Count & Breakdown -->
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Berkas Media</span>
                    <p class="text-2xl font-black text-slate-900 dark:text-slate-100 mt-1">
                        {{ number_format($totalCount) }}
                    </p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        <span class="text-cyan-600 dark:text-cyan-400 font-semibold">{{ $imageCount }} Gambar</span> • 
                        <span class="text-purple-600 dark:text-purple-400 font-semibold">{{ $videoCount }} Video</span> • 
                        <span class="text-amber-600 dark:text-amber-400 font-semibold">{{ $documentCount }} Dokumen</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-cyan-500/20 to-blue-500/20 text-cyan-500 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
            </div>

            <!-- Total Storage Used & Limits -->
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between sm:col-span-2 lg:col-span-1">
                <div>
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Kapasitas Terpakai</span>
                    <p class="text-2xl font-black text-slate-900 dark:text-slate-100 mt-1">
                        {{ $totalSizeFormatted }}
                    </p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        Batas: <strong>Gambar 10MB</strong> • <strong>Video 100MB</strong> • <strong>Dokumen 10MB</strong>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-emerald-500/20 to-teal-500/20 text-emerald-500 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Collapsible Upload Dropzone -->
        <div
            x-show="showUploadZone"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-4"
            class="mb-6"
        >
            <x-card>
                <form
                    action="{{ route('admin.media.store') }}"
                    method="POST"
                    enctype="multipart/form-data"
                    x-data="{
                        isDragging: false,
                        filesCount: 0,
                        fileNames: [],
                        handleFileSelect(e) {
                            const files = e.target.files;
                            this.filesCount = files.length;
                            this.fileNames = Array.from(files).map(f => f.name);
                        }
                    }"
                    class="space-y-4"
                >
                    @csrf
                    <div
                        @dragover.prevent="isDragging = true"
                        @dragleave.prevent="isDragging = false"
                        @drop.prevent="isDragging = false; $refs.fileInput.files = $event.dataTransfer.files; handleFileSelect({target: $refs.fileInput})"
                        :class="isDragging ? 'border-cyan-500 bg-cyan-50/30 dark:bg-cyan-950/20' : 'border-slate-300 dark:border-slate-700 hover:border-cyan-400 dark:hover:border-cyan-500 bg-slate-50/50 dark:bg-slate-800/30'"
                        class="border-2 border-dashed rounded-3xl p-8 text-center transition-all flex flex-col items-center justify-center cursor-pointer"
                        @click="$refs.fileInput.click()"
                    >
                        <input
                            type="file"
                            name="files[]"
                            x-ref="fileInput"
                            class="hidden"
                            accept="image/jpeg,image/png,image/jpg,image/gif,image/webp,image/svg+xml,video/mp4,video/webm,video/quicktime,video/x-msvideo,video/x-matroska,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar,.7z"
                            multiple
                            @change="handleFileSelect($event)"
                        />

                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-[#00B7FF]/10 to-[#FF8383]/10 text-cyan-500 flex items-center justify-center mb-3">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                            </svg>
                        </div>

                        <template x-if="filesCount === 0">
                            <div>
                                <p class="text-sm font-bold text-slate-800 dark:text-slate-200">
                                    Tarik dan lepas berkas ke sini, atau <span class="text-cyan-600 dark:text-cyan-400 underline">telusuri file</span>
                                </p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-xl mx-auto">
                                    Mendukung Gambar (<strong>10MB</strong>), Video (<strong>100MB</strong>), dan Dokumen (<strong>10MB</strong>)
                                </p>
                                <div class="flex flex-wrap items-center justify-center gap-2 mt-2 text-[11px] text-slate-400">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-200/60 dark:bg-slate-700/60 font-medium">JPG, PNG, WEBP, GIF, SVG</span>
                                    <span class="px-2 py-0.5 rounded-md bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300 font-medium">MP4, WEBM, MOV, AVI, MKV</span>
                                    <span class="px-2 py-0.5 rounded-md bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 font-medium">PDF, DOCX, XLSX, PPTX, ZIP</span>
                                </div>
                            </div>
                        </template>

                        <template x-if="filesCount > 0">
                            <div>
                                <p class="text-sm font-bold text-cyan-600 dark:text-cyan-400">
                                    <span x-text="filesCount"></span> file berkas terpilih
                                </p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 truncate max-w-md" x-text="fileNames.join(', ')"></p>
                            </div>
                        </template>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <x-button
                            type="button"
                            variant="secondary"
                            size="sm"
                            @click="showUploadZone = false"
                        >
                            Batal
                        </x-button>
                        <x-button
                            type="submit"
                            variant="gradient"
                            size="sm"
                            class="font-bold shadow-md shadow-[#00B7FF]/20"
                        >
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                            </svg>
                            Mulai Unggah Berkas
                        </x-button>
                    </div>
                </form>
            </x-card>
        </div>

        <!-- Category Tabs -->
        <div class="flex items-center gap-2 mb-4 overflow-x-auto pb-1">
            <a
                href="{{ route('admin.media.index', array_merge(request()->except('type', 'page'), [])) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 shrink-0 {{ empty($activeType) ? 'bg-cyan-500 text-white shadow-md shadow-cyan-500/20' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200/80 dark:border-slate-800' }}"
            >
                <span>Semua Berkas</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ empty($activeType) ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400' }}">
                    {{ $totalCount }}
                </span>
            </a>
            <a
                href="{{ route('admin.media.index', array_merge(request()->except('page'), ['type' => 'image'])) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 shrink-0 {{ $activeType === 'image' ? 'bg-cyan-500 text-white shadow-md shadow-cyan-500/20' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200/80 dark:border-slate-800' }}"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span>Gambar (10MB)</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeType === 'image' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400' }}">
                    {{ $imageCount }}
                </span>
            </a>
            <a
                href="{{ route('admin.media.index', array_merge(request()->except('page'), ['type' => 'video'])) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 shrink-0 {{ $activeType === 'video' ? 'bg-cyan-500 text-white shadow-md shadow-cyan-500/20' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200/80 dark:border-slate-800' }}"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                </svg>
                <span>Video (100MB)</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeType === 'video' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400' }}">
                    {{ $videoCount }}
                </span>
            </a>
            <a
                href="{{ route('admin.media.index', array_merge(request()->except('page'), ['type' => 'document'])) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 shrink-0 {{ $activeType === 'document' ? 'bg-cyan-500 text-white shadow-md shadow-cyan-500/20' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200/80 dark:border-slate-800' }}"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Dokumen (10MB)</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeType === 'document' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400' }}">
                    {{ $documentCount }}
                </span>
            </a>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <!-- Search & Filters Form -->
            <form method="GET" action="{{ route('admin.media.index') }}" class="flex-1 flex flex-wrap items-center gap-3">
                <input type="hidden" name="view" value="{{ $viewMode }}">
                @if ($activeType)
                    <input type="hidden" name="type" value="{{ $activeType }}">
                @endif

                <!-- Search Input -->
                <div class="relative flex-1 min-w-[220px]">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nama atau berkas..."
                        class="w-full text-xs pl-9 pr-4 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-cyan-500/30"
                    />
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>

                <!-- Disk Filter -->
                <select
                    name="disk"
                    onchange="this.form.submit()"
                    class="text-xs px-3 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-cyan-500/30"
                >
                    <option value="">Semua Penyimpanan</option>
                    <option value="r2" {{ request('disk') === 'r2' ? 'selected' : '' }}>Cloudflare R2</option>
                    <option value="public" {{ request('disk') === 'public' ? 'selected' : '' }}>Storage Public</option>
                </select>

                <!-- Date Filter -->
                <select
                    name="date"
                    onchange="this.form.submit()"
                    class="text-xs px-3 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-cyan-500/30"
                >
                    <option value="">Semua Waktu</option>
                    <option value="this_month" {{ request('date') === 'this_month' ? 'selected' : '' }}>Bulan Ini</option>
                    <option value="last_month" {{ request('date') === 'last_month' ? 'selected' : '' }}>Bulan Lalu</option>
                    <option value="this_year" {{ request('date') === 'this_year' ? 'selected' : '' }}>Tahun Ini</option>
                </select>

                <x-button type="submit" variant="secondary" size="sm" class="h-[38px]">
                    Filter
                </x-button>

                @if (request()->hasAny(['search', 'disk', 'date', 'type']))
                    <a href="{{ route('admin.media.index', ['view' => $viewMode]) }}" class="text-xs text-rose-500 hover:underline">
                        Reset
                    </a>
                @endif
            </form>

            <!-- View Switcher (Grid vs Table) -->
            <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800/60 rounded-xl shrink-0">
                <a
                    href="{{ route('admin.media.index', array_merge(request()->query(), ['view' => 'grid'])) }}"
                    class="p-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition-all {{ $viewMode === 'grid' ? 'bg-white dark:bg-slate-700 text-cyan-600 dark:text-cyan-400 shadow-xs' : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200' }}"
                    title="Tampilan Grid"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                    </svg>
                    <span class="hidden sm:inline">Grid</span>
                </a>
                <a
                    href="{{ route('admin.media.index', array_merge(request()->query(), ['view' => 'table'])) }}"
                    class="p-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition-all {{ $viewMode === 'table' ? 'bg-white dark:bg-slate-700 text-cyan-600 dark:text-cyan-400 shadow-xs' : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200' }}"
                    title="Tampilan Tabel"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <span class="hidden sm:inline">Tabel</span>
                </a>
            </div>
        </div>

        <!-- Content Area: Grid or Table -->
        @if ($mediaFiles->isEmpty())
            <x-card>
                <x-empty-state
                    title="Belum Ada Berkas Media"
                    description="Belum ada berkas yang tersimpan di Media Library. Mulai unggah gambar (maks 10MB), video (maks 100MB), atau dokumen (maks 10MB) dengan tombol di atas."
                >
                    <x-slot:actions>
                        <x-button
                            variant="gradient"
                            size="sm"
                            @click="showUploadZone = true"
                        >
                            Unggah Berkas Sekarang
                        </x-button>
                    </x-slot:actions>
                </x-empty-state>
            </x-card>
        @else
            @if ($viewMode === 'grid')
                <!-- GRID VIEW -->
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                    @foreach ($mediaFiles as $media)
                        <div
                            class="group relative bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl overflow-hidden shadow-xs hover:shadow-xl transition-all duration-300 flex flex-col"
                        >
                            <!-- Thumbnail / Media Preview Area -->
                            <div class="relative aspect-square bg-slate-100 dark:bg-slate-800/80 overflow-hidden cursor-pointer" @click="openDetail({{ json_encode($media) }})">
                                @if ($media->isImage())
                                    <img
                                        src="{{ $media->url }}"
                                        alt="{{ $media->alt_text ?? $media->name }}"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                        loading="lazy"
                                    />
                                @elseif ($media->isVideo())
                                    <div class="w-full h-full bg-slate-950 flex flex-col items-center justify-center relative overflow-hidden group-hover:bg-slate-900 transition-colors">
                                        <div class="w-12 h-12 rounded-2xl bg-purple-500/20 text-purple-400 flex items-center justify-center group-hover:scale-110 transition-transform">
                                            <svg class="w-6 h-6 ml-0.5" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M8 5v14l11-7z"/>
                                            </svg>
                                        </div>
                                        <span class="mt-2 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Video</span>
                                    </div>
                                @else
                                    <div class="w-full h-full bg-slate-50 dark:bg-slate-800/90 flex flex-col items-center justify-center p-3 relative group-hover:bg-amber-500/5 transition-colors">
                                        <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center group-hover:scale-110 transition-transform">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                        </div>
                                        <span class="mt-2 text-[10px] font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider truncate max-w-full">
                                            {{ strtoupper(pathinfo($media->file_name, PATHINFO_EXTENSION) ?: 'DOK') }}
                                        </span>
                                    </div>
                                @endif

                                <!-- Format & Size Badge -->
                                <div class="absolute top-2 left-2 flex items-center gap-1">
                                    <span class="px-1.5 py-0.5 rounded-md text-[9px] font-bold uppercase tracking-wider {{ $media->isVideo() ? 'bg-purple-600/80 text-white' : ($media->isDocument() ? 'bg-amber-600/80 text-white' : 'bg-slate-900/70 text-white') }} backdrop-blur-xs">
                                        {{ $media->category_label }}
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded-md text-[9px] font-semibold bg-slate-900/70 text-slate-200 backdrop-blur-xs">
                                        {{ $media->formatted_size }}
                                    </span>
                                </div>

                                <!-- Disk Badge -->
                                <div class="absolute top-2 right-2">
                                    <span class="px-1.5 py-0.5 rounded-md text-[9px] font-bold uppercase {{ $media->disk === 'r2' ? 'bg-cyan-500/80 text-white' : 'bg-amber-500/80 text-white' }} backdrop-blur-xs">
                                        {{ $media->disk === 'r2' ? 'R2' : 'Local' }}
                                    </span>
                                </div>

                                <!-- Hover Quick Actions Overlay -->
                                <div class="absolute inset-0 bg-slate-950/50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2">
                                    <button
                                        type="button"
                                        @click.stop="copyUrl('{{ $media->url }}')"
                                        class="p-2 rounded-xl bg-white/90 dark:bg-slate-800/90 text-slate-800 dark:text-slate-100 hover:text-cyan-500 shadow-md transition-colors"
                                        title="Salin URL"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/>
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        @click.stop="openDetail({{ json_encode($media) }})"
                                        class="p-2 rounded-xl bg-white/90 dark:bg-slate-800/90 text-slate-800 dark:text-slate-100 hover:text-cyan-500 shadow-md transition-colors"
                                        title="Lihat Detail"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        @click.stop="openDelete('{{ route('admin.media.destroy', $media) }}', '{{ $media->name }}')"
                                        class="p-2 rounded-xl bg-white/90 dark:bg-slate-800/90 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950 shadow-md transition-colors"
                                        title="Hapus"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Metadata Footer -->
                            <div class="p-3 bg-white dark:bg-slate-900 border-t border-slate-100 dark:border-slate-800/60">
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate" title="{{ $media->name }}">
                                    {{ $media->name }}
                                </p>
                                <div class="mt-1 flex items-center justify-between text-[10px] text-slate-400">
                                    <span>{{ $media->dimensions ?? ($media->category_label) }}</span>
                                    <span>{{ format_date($media->created_at) }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <!-- TABLE VIEW -->
                <x-card :padding="false">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-slate-200/60 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-900/40 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                    <th class="px-6 py-3.5">Berkas</th>
                                    <th class="px-6 py-3.5">Nama & Berkas</th>
                                    <th class="px-4 py-3.5">Storage</th>
                                    <th class="px-4 py-3.5">Tipe / Dimensi</th>
                                    <th class="px-4 py-3.5">Ukuran</th>
                                    <th class="px-4 py-3.5">Tanggal</th>
                                    <th class="px-6 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($mediaFiles as $media)
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                        <!-- Thumbnail / Icon -->
                                        <td class="px-6 py-3">
                                            <div class="w-12 h-12 rounded-xl bg-slate-100 dark:bg-slate-800 overflow-hidden border border-slate-200 dark:border-slate-700 cursor-pointer flex items-center justify-center" @click="openDetail({{ json_encode($media) }})">
                                                @if ($media->isImage())
                                                    <img src="{{ $media->url }}" alt="{{ $media->name }}" class="w-full h-full object-cover" />
                                                @elseif ($media->isVideo())
                                                    <div class="w-full h-full bg-slate-950 flex items-center justify-center text-purple-400">
                                                        <svg class="w-5 h-5 ml-0.5" fill="currentColor" viewBox="0 0 24 24">
                                                            <path d="M8 5v14l11-7z"/>
                                                        </svg>
                                                    </div>
                                                @else
                                                    <div class="w-full h-full bg-amber-50 dark:bg-amber-950/40 flex items-center justify-center text-amber-500">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                        </svg>
                                                    </div>
                                                @endif
                                            </div>
                                        </td>

                                        <!-- Name & Filename -->
                                        <td class="px-6 py-3">
                                            <div class="font-semibold text-slate-900 dark:text-slate-100 text-sm">
                                                {{ $media->name }}
                                            </div>
                                            <div class="text-xs text-slate-400 font-mono mt-0.5">
                                                {{ $media->file_name }}
                                            </div>
                                        </td>

                                        <!-- Storage -->
                                        <td class="px-4 py-3">
                                            @if ($media->disk === 'r2')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-cyan-100 dark:bg-cyan-900/40 text-cyan-700 dark:text-cyan-300">
                                                    Cloudflare R2
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                                                    Storage Public
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Dimensions / Category -->
                                        <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
                                            <div>{{ $media->dimensions ?? '-' }}</div>
                                            <div class="text-[10px] font-semibold text-slate-400">{{ $media->category_label }}</div>
                                        </td>

                                        <!-- Size & Mime -->
                                        <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                                            <div>{{ $media->formatted_size }}</div>
                                            <div class="text-[10px] text-slate-400 uppercase font-bold">{{ $media->mime_type }}</div>
                                        </td>

                                        <!-- Date -->
                                        <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
                                            {{ format_datetime($media->created_at) }}
                                        </td>

                                        <!-- Actions -->
                                        <td class="px-6 py-3 text-right">
                                            <div class="inline-flex items-center gap-1">
                                                <button
                                                    type="button"
                                                    @click="copyUrl('{{ $media->url }}')"
                                                    class="p-1.5 rounded-lg text-slate-400 hover:text-cyan-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                                                    title="Salin URL"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/>
                                                    </svg>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="openDetail({{ json_encode($media) }})"
                                                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                                                    title="Detail"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                    </svg>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="openDelete('{{ route('admin.media.destroy', $media) }}', '{{ $media->name }}')"
                                                    class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors"
                                                    title="Hapus"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-card>
            @endif

            <!-- Pagination -->
            <div class="mt-6">
                {{ $mediaFiles->links() }}
            </div>
        @endif

        <!-- Media Details Modal -->
        <div
            x-show="showDetailModal"
            x-cloak
            x-on:keydown.escape.window="showDetailModal = false"
            class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0 flex items-center justify-center"
            role="dialog"
            aria-modal="true"
        >
            <div
                x-show="showDetailModal"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                @click="showDetailModal = false"
            ></div>

            <div
                x-show="showDetailModal"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="relative w-full max-w-3xl bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-200/80 dark:border-slate-800 overflow-hidden transform transition-all z-10 flex flex-col max-h-[90vh]"
            >
                <!-- Modal Header -->
                <div class="px-6 py-4.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-2 truncate">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase" :class="activeMedia.type === 'video' ? 'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300' : (activeMedia.type === 'document' ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-cyan-100 text-cyan-700 dark:bg-cyan-900/40 dark:text-cyan-300')" x-text="activeMedia.category_label"></span>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 truncate" x-text="activeMedia.name"></h3>
                    </div>
                    <button
                        type="button"
                        @click="showDetailModal = false"
                        class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 overflow-y-auto space-y-6 flex-1">
                    <!-- Media Preview Box -->
                    <div class="relative w-full min-h-56 max-h-80 rounded-2xl bg-slate-100 dark:bg-slate-800/80 flex items-center justify-center overflow-hidden border border-slate-200 dark:border-slate-700 p-2">
                        <!-- Image Preview -->
                        <template x-if="activeMedia.type === 'image'">
                            <img :src="activeMedia.url" :alt="activeMedia.alt_text" class="max-h-76 max-w-full object-contain rounded-xl" />
                        </template>

                        <!-- Video Preview Player -->
                        <template x-if="activeMedia.type === 'video'">
                            <div class="w-full flex flex-col items-center justify-center p-2">
                                <video :src="activeMedia.url" controls class="max-h-72 w-full rounded-xl bg-black shadow-inner"></video>
                            </div>
                        </template>

                        <!-- Document Preview Box -->
                        <template x-if="activeMedia.type === 'document'">
                            <div class="w-full py-8 px-6 bg-white dark:bg-slate-900 rounded-2xl flex flex-col items-center justify-center text-center border border-slate-200/80 dark:border-slate-800">
                                <div class="w-16 h-16 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center mb-3">
                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </div>
                                <p class="text-sm font-bold text-slate-800 dark:text-slate-200" x-text="activeMedia.file_name"></p>
                                <p class="text-xs text-slate-500 mt-1" x-text="`${activeMedia.category_label} • ${activeMedia.formatted_size}`"></p>
                                <a :href="activeMedia.url" target="_blank" download class="mt-4 px-4 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-600 text-white text-xs font-bold shadow-md shadow-cyan-500/20 transition-all flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                    </svg>
                                    Unduh / Buka Dokumen
                                </a>
                            </div>
                        </template>
                    </div>

                    <!-- Copy URL Row -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Tautan Langsung Berkas</label>
                        <div class="flex items-center gap-2">
                            <input
                                type="text"
                                :value="activeMedia.url"
                                readonly
                                class="flex-1 text-xs px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-mono text-slate-800 dark:text-slate-200 focus:outline-none"
                            />
                            <button
                                type="button"
                                @click="copyUrl(activeMedia.url)"
                                class="px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-600 text-white text-xs font-bold shadow-md shadow-cyan-500/20 transition-all flex items-center gap-1.5 shrink-0"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/>
                                </svg>
                                Salin URL
                            </button>
                        </div>
                    </div>

                    <!-- Metadata Grid -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800 text-xs">
                        <div>
                            <span class="text-slate-400 block">Ukuran Berkas</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200" x-text="activeMedia.formatted_size"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Dimensi / Tipe</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200" x-text="activeMedia.dimensions !== '-' ? activeMedia.dimensions : activeMedia.category_label"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Format MIME</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200 truncate block" x-text="activeMedia.mime_type"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Lokasi Storage</span>
                            <span class="font-bold text-cyan-600 dark:text-cyan-400" x-text="activeMedia.disk === 'r2' ? 'Cloudflare R2' : 'Storage Public'"></span>
                        </div>
                    </div>

                    <!-- Inline Metadata Edit Form -->
                    <form
                        :action="`/admin/media/${activeMedia.id}`"
                        method="POST"
                        class="space-y-4 pt-2 border-t border-slate-100 dark:border-slate-800"
                    >
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Judul Berkas</label>
                                <input
                                    type="text"
                                    name="name"
                                    x-model="activeMedia.name"
                                    required
                                    class="w-full text-xs px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-cyan-500/30"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Alt Text / Keterangan</label>
                                <input
                                    type="text"
                                    name="alt_text"
                                    x-model="activeMedia.alt_text"
                                    placeholder="Deskripsi berkas..."
                                    class="w-full text-xs px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-cyan-500/30"
                                />
                            </div>
                        </div>
                        <div class="flex items-center justify-end">
                            <x-button type="submit" variant="primary" size="sm">
                                Simpan Perubahan
                            </x-button>
                        </div>
                    </form>
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-4 bg-slate-50/80 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0">
                    <a
                        :href="activeMedia.url"
                        target="_blank"
                        class="text-xs font-semibold text-cyan-600 dark:text-cyan-400 hover:underline flex items-center gap-1"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                        Buka di Tab Baru
                    </a>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="showDetailModal = false; openDelete(`/admin/media/${activeMedia.id}`, activeMedia.name)"
                            class="px-4 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors"
                        >
                            Hapus Berkas
                        </button>
                        <x-button
                            type="button"
                            variant="secondary"
                            size="sm"
                            @click="showDetailModal = false"
                        >
                            Tutup
                        </x-button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <x-modal name="delete-media-modal" title="Konfirmasi Hapus Berkas" :show="false">
            <div x-show="showDeleteModal">
                <div class="text-center py-4">
                    <div class="w-16 h-16 rounded-2xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </div>
                    <h4 class="text-lg font-bold text-slate-900 dark:text-slate-100">Hapus Berkas Media?</h4>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-2">
                        Anda yakin ingin menghapus berkas <strong class="text-slate-800 dark:text-slate-200" x-text="deleteName"></strong>? File fisik pada storage juga akan dihapus secara permanen.
                    </p>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <x-button
                        type="button"
                        variant="secondary"
                        size="sm"
                        @click="showDeleteModal = false"
                    >
                        Batal
                    </x-button>
                    <form :action="deleteAction" method="POST" class="inline">
                        @csrf
                        @method('DELETE')
                        <x-button
                            type="submit"
                            variant="danger"
                            size="sm"
                            class="font-bold shadow-md shadow-rose-500/20"
                        >
                            Ya, Hapus Permanen
                        </x-button>
                    </form>
                </div>
            </div>
        </x-modal>

        <!-- Floating Toast for Copied URL -->
        <div
            x-show="copiedToast"
            x-cloak
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-2"
            class="fixed bottom-6 right-6 z-50 px-4 py-3 rounded-2xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 shadow-2xl text-xs font-bold flex items-center gap-2"
        >
            <svg class="w-4 h-4 text-emerald-400 dark:text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Tautan URL berhasil disalin ke clipboard!
        </div>
    </div>
</x-layouts.admin>
