@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'returnType' => 'url', // 'url' or 'id'
    'helper' => null,
    'required' => false,
    'disabled' => false,
    'buttonText' => 'Pilih dari Media Library',
    'apiUrl' => null,
    'uploadUrl' => null,
])

@php
    $inputId = $id ?? ($name ? $name . '_' : 'media_') . uniqid();
    $rawVal = $name ? old($name, $value) : $value;
    $initialValue = is_array($rawVal) ? '' : ($rawVal ?? '');
    $resolvedApiUrl = $apiUrl ?? (request()->routeIs('app.*') ? route('app.media.api') : route('admin.media.api'));
    $resolvedUploadUrl = $uploadUrl ?? (request()->routeIs('app.*') ? route('app.media.store') : route('admin.media.store'));
@endphp

<div
    x-data="{
        openModal: false,
        activeTab: 'gallery',
        selectedVal: '{{ $initialValue }}',
        selectedPreview: '{{ $initialValue }}',
        returnType: '{{ $returnType }}',
        
        // Gallery State
        mediaItems: [],
        isLoading: false,
        searchQuery: '',
        currentPage: 1,
        lastPage: 1,
        tempSelected: null,

        // Upload State
        isUploading: false,
        uploadProgress: 0,
        uploadError: '',

        init() {
            // If returnType is ID and value exists, or if value is a URL, set preview
            if (this.selectedVal) {
                this.selectedPreview = this.selectedVal;
            }
        },

        openPicker() {
            this.openModal = true;
            this.tempSelected = null;
            if (this.mediaItems.length === 0) {
                this.fetchMedia(1);
            }
        },

        closePicker() {
            this.openModal = false;
        },

        fetchMedia(page = 1) {
            this.isLoading = true;
            this.currentPage = page;
            const url = `{{ $resolvedApiUrl }}?page=${page}&search=${encodeURIComponent(this.searchQuery)}`;

            fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                this.mediaItems = data.data || [];
                this.currentPage = data.current_page || 1;
                this.lastPage = data.last_page || 1;
            })
            .catch(err => {
                console.error('Error loading media:', err);
            })
            .finally(() => {
                this.isLoading = false;
            });
        },

        applySelection() {
            if (!this.tempSelected) return;

            if (this.returnType === 'id') {
                this.selectedVal = this.tempSelected.id;
            } else {
                this.selectedVal = this.tempSelected.url;
            }

            this.selectedPreview = this.tempSelected.url;
            this.closePicker();
        },

        clearSelection() {
            this.selectedVal = '';
            this.selectedPreview = '';
            this.tempSelected = null;
        },

        handleUpload(e) {
            const files = e.target.files || e.dataTransfer.files;
            if (!files || files.length === 0) return;

            const file = files[0];
            const mime = file.type || '';
            const isVideo = mime.startsWith('video/');
            const isImage = mime.startsWith('image/');

            if (isVideo) {
                if (file.size > 104857600) {
                    this.uploadError = 'Ukuran file video melebihi batas 100MB.';
                    return;
                }
            } else if (isImage) {
                if (file.size > 10485760) {
                    this.uploadError = 'Ukuran file gambar melebihi batas 10MB.';
                    return;
                }
            } else {
                if (file.size > 10485760) {
                    this.uploadError = 'Ukuran file dokumen melebihi batas 10MB.';
                    return;
                }
            }

            this.uploadError = '';
            this.isUploading = true;
            this.uploadProgress = 10;

            const formData = new FormData();
            formData.append('file', file);
            formData.append('_token', '{{ csrf_token() }}');

            fetch('{{ $resolvedUploadUrl }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(res => {
                if (!res.ok) {
                    return res.json().then(json => { throw new Error(json.message || 'Gagal mengunggah berkas'); });
                }
                return res.json();
            })
            .then(data => {
                if (data.success && data.media) {
                    const newMedia = data.media;
                    this.mediaItems.unshift(newMedia);
                    this.tempSelected = newMedia;
                    this.activeTab = 'gallery';
                    this.applySelection();
                }
            })
            .catch(err => {
                this.uploadError = err.message || 'Terjadi kesalahan saat mengunggah.';
            })
            .finally(() => {
                this.isUploading = false;
                this.uploadProgress = 0;
            });
        }
    }"
    class="space-y-2"
>
    <!-- Label -->
    @if ($label)
        <label for="{{ $inputId }}" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
            {{ $label }}
            @if ($required)
                <span class="text-rose-500">*</span>
            @endif
        </label>
    @endif

    <!-- Hidden Input for Form Submission -->
    <input
        type="hidden"
        name="{{ $name }}"
        id="{{ $inputId }}"
        :value="selectedVal"
        @if ($required) required @endif
    />

    <!-- Selected Preview State -->
    <template x-if="selectedPreview">
        <div class="relative group p-3 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 rounded-2xl flex items-center gap-4 transition-all">
            <div class="relative w-20 h-20 rounded-xl overflow-hidden bg-slate-200 dark:bg-slate-700 shrink-0 border border-slate-200 dark:border-slate-700 shadow-xs">
                <img :src="selectedPreview" alt="Selected Preview" class="w-full h-full object-cover" />
            </div>

            <div class="flex-1 min-w-0">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Gambar Terpilih</p>
                <p class="text-sm font-medium text-slate-800 dark:text-slate-200 truncate mt-0.5" x-text="selectedPreview"></p>
                <div class="mt-2 flex items-center gap-2">
                    <button
                        type="button"
                        @click="openPicker()"
                        class="text-xs font-semibold text-cyan-600 dark:text-cyan-400 hover:text-cyan-700 dark:hover:text-cyan-300 transition-colors flex items-center gap-1"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        Ganti Gambar
                    </button>
                    <span class="text-slate-300 dark:text-slate-600">•</span>
                    <button
                        type="button"
                        @click="clearSelection()"
                        class="text-xs font-semibold text-rose-500 hover:text-rose-600 transition-colors flex items-center gap-1"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Hapus
                    </button>
                </div>
            </div>
        </div>
    </template>

    <!-- Empty State / Trigger Card -->
    <template x-if="!selectedPreview">
        <div
            @click="openPicker()"
            class="group cursor-pointer p-5 border-2 border-dashed border-slate-300 dark:border-slate-700 hover:border-cyan-500 dark:hover:border-cyan-400 rounded-2xl bg-white dark:bg-slate-800/40 hover:bg-cyan-50/20 dark:hover:bg-cyan-950/10 transition-all flex flex-col items-center justify-center text-center gap-2"
        >
            <div class="w-12 h-12 rounded-xl bg-cyan-50 dark:bg-cyan-900/30 text-cyan-600 dark:text-cyan-400 flex items-center justify-center group-hover:scale-110 transition-transform">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
            <div>
                <p class="text-sm font-semibold text-slate-800 dark:text-slate-200 group-hover:text-cyan-600 dark:group-hover:text-cyan-400 transition-colors">
                    {{ $buttonText }}
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Format: JPG, PNG, GIF, SVG, WEBP (Maksimal 10MB, auto-convert ke WebP)
                </p>
            </div>
        </div>
    </template>

    <!-- Helper Text -->
    @if ($helper)
        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $helper }}</p>
    @endif

    <!-- Error Message -->
    @error($name)
        <p class="text-xs font-medium text-rose-500 mt-1">{{ $message }}</p>
    @enderror

    <!-- Media Library Modal -->
    <div
        x-show="openModal"
        x-cloak
        x-on:keydown.escape.window="closePicker()"
        class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0 flex items-center justify-center"
        role="dialog"
        aria-modal="true"
    >
        <!-- Backdrop -->
        <div
            x-show="openModal"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
            @click="closePicker()"
        ></div>

        <!-- Modal Box -->
        <div
            x-show="openModal"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="relative w-full max-w-4xl bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-200/80 dark:border-slate-800 overflow-hidden transform transition-all z-10 flex flex-col max-h-[90vh]"
        >
            <!-- Modal Header -->
            <div class="px-6 py-4.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-cyan-500 to-blue-600 text-white flex items-center justify-center shadow-sm">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Pilih dari Media Library</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Pilih gambar yang sudah ada atau unggah langsung</p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closePicker()"
                    class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Tab Navigation & Search Bar -->
            <div class="px-6 py-3 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="activeTab = 'gallery'"
                        :class="activeTab === 'gallery' ? 'bg-white dark:bg-slate-800 text-cyan-600 dark:text-cyan-400 shadow-xs border-slate-200/80 dark:border-slate-700' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border-transparent'"
                        class="px-4 py-2 text-xs font-bold rounded-xl border transition-all flex items-center gap-1.5"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                        </svg>
                        Galeri Media
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'upload'"
                        :class="activeTab === 'upload' ? 'bg-white dark:bg-slate-800 text-cyan-600 dark:text-cyan-400 shadow-xs border-slate-200/80 dark:border-slate-700' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border-transparent'"
                        class="px-4 py-2 text-xs font-bold rounded-xl border transition-all flex items-center gap-1.5"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        Unggah Baru
                    </button>
                </div>

                <div x-show="activeTab === 'gallery'" class="relative sm:w-64">
                    <input
                        type="text"
                        x-model="searchQuery"
                        @input.debounce.400ms="fetchMedia(1)"
                        placeholder="Cari nama gambar..."
                        class="w-full text-xs pl-8 pr-3 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-cyan-500/30"
                    />
                    <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <!-- Modal Body Content -->
            <div class="p-6 overflow-y-auto flex-1 min-h-[320px]">
                <!-- TAB 1: GALLERY -->
                <div x-show="activeTab === 'gallery'">
                    <!-- Loading State -->
                    <div x-show="isLoading" class="py-16 flex flex-col items-center justify-center gap-3">
                        <svg class="animate-spin h-7 w-7 text-cyan-500" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <p class="text-xs font-medium text-slate-500">Memuat berkas media...</p>
                    </div>

                    <!-- Empty Gallery State -->
                    <div x-show="!isLoading && mediaItems.length === 0" class="py-16 text-center">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto mb-3">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Belum ada gambar</p>
                        <p class="text-xs text-slate-500 mt-1">Unggah gambar baru melalui tab "Unggah Baru" di atas.</p>
                        <button
                            type="button"
                            @click="activeTab = 'upload'"
                            class="mt-4 px-4 py-2 rounded-xl bg-cyan-500 text-white text-xs font-semibold hover:bg-cyan-600 transition-colors"
                        >
                            Unggah Gambar Sekarang
                        </button>
                    </div>

                    <!-- Items Grid -->
                    <div x-show="!isLoading && mediaItems.length > 0" class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3">
                        <template x-for="item in mediaItems" :key="item.id">
                            <div
                                @click="tempSelected = item"
                                :class="tempSelected && tempSelected.id === item.id ? 'ring-3 ring-cyan-500 dark:ring-cyan-400 border-cyan-500 scale-95 shadow-md' : 'border-slate-200 dark:border-slate-700/80 hover:border-slate-300 dark:hover:border-slate-600'"
                                class="group relative cursor-pointer aspect-square rounded-2xl overflow-hidden bg-slate-100 dark:bg-slate-800 border transition-all flex items-center justify-center"
                            >
                                <template x-if="item.type === 'image' || (!item.type && item.mime_type && item.mime_type.startsWith('image/'))">
                                    <img
                                        :src="item.url"
                                        :alt="item.name"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                        loading="lazy"
                                    />
                                </template>

                                <template x-if="item.type === 'video' || (!item.type && item.mime_type && item.mime_type.startsWith('video/'))">
                                    <div class="w-full h-full bg-slate-950 flex flex-col items-center justify-center text-purple-400">
                                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M8 5v14l11-7z"/>
                                        </svg>
                                        <span class="text-[9px] font-bold text-slate-400 mt-1 uppercase">Video</span>
                                    </div>
                                </template>

                                <template x-if="item.type === 'document' || (!item.type && item.mime_type && !item.mime_type.startsWith('image/') && !item.mime_type.startsWith('video/'))">
                                    <div class="w-full h-full bg-amber-50 dark:bg-amber-950/30 flex flex-col items-center justify-center text-amber-500 p-1">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <span class="text-[9px] font-bold text-slate-500 dark:text-slate-400 mt-1 uppercase truncate max-w-full" x-text="item.category_label || 'Dokumen'"></span>
                                    </div>
                                </template>

                                <!-- Selected Checkmark Badge -->
                                <div
                                    x-show="tempSelected && tempSelected.id === item.id"
                                    class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-cyan-500 text-white flex items-center justify-center shadow-md z-10"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </div>

                                <!-- Overlay with Title -->
                                <div class="absolute inset-x-0 bottom-0 p-1.5 bg-gradient-to-t from-slate-950/80 via-slate-950/40 to-transparent opacity-0 group-hover:opacity-100 transition-opacity z-10">
                                    <p class="text-[10px] font-medium text-white truncate text-center" x-text="item.name"></p>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Pagination Controls -->
                    <div x-show="!isLoading && lastPage > 1" class="mt-6 flex items-center justify-between border-t border-slate-100 dark:border-slate-800 pt-4 text-xs">
                        <button
                            type="button"
                            @click="fetchMedia(currentPage - 1)"
                            :disabled="currentPage <= 1"
                            class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 disabled:opacity-40 disabled:cursor-not-allowed hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
                        >
                            ← Sebelumnya
                        </button>
                        <span class="text-slate-500 font-medium">
                            Halaman <span x-text="currentPage"></span> dari <span x-text="lastPage"></span>
                        </span>
                        <button
                            type="button"
                            @click="fetchMedia(currentPage + 1)"
                            :disabled="currentPage >= lastPage"
                            class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 disabled:opacity-40 disabled:cursor-not-allowed hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
                        >
                            Selanjutnya →
                        </button>
                    </div>
                </div>

                <!-- TAB 2: UPLOAD -->
                <div x-show="activeTab === 'upload'" class="py-6 flex flex-col items-center justify-center">
                    <div
                        @dragover.prevent
                        @drop.prevent="handleUpload($event)"
                        class="w-full max-w-md p-8 border-2 border-dashed border-slate-300 dark:border-slate-700 hover:border-cyan-500 rounded-3xl text-center bg-slate-50/50 dark:bg-slate-800/30 flex flex-col items-center justify-center gap-3 transition-colors"
                    >
                        <div class="w-16 h-16 rounded-2xl bg-cyan-50 dark:bg-cyan-900/30 text-cyan-600 dark:text-cyan-400 flex items-center justify-center shadow-xs">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                        </div>

                        <div>
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-200">Tarik & Lepas Berkas ke Sini</p>
                            <p class="text-xs text-slate-500 mt-1">atau klik tombol di bawah untuk memilih berkas dari komputer</p>
                        </div>

                        <label class="cursor-pointer mt-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-600 hover:to-blue-700 text-white font-semibold text-xs shadow-md transition-all">
                            Pilih Berkas
                            <input
                                type="file"
                                accept="image/*,video/mp4,video/webm,video/quicktime,video/x-msvideo,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar"
                                class="hidden"
                                @change="handleUpload($event)"
                                :disabled="isUploading"
                            />
                        </label>

                        <div class="text-[11px] text-slate-400 mt-1">
                            Gambar (10MB) • Video (100MB) • Dokumen (10MB)
                        </div>

                        <!-- Upload Progress / Spinner -->
                        <div x-show="isUploading" class="w-full mt-3 space-y-1.5">
                            <div class="flex items-center justify-center gap-2 text-xs font-semibold text-cyan-600 dark:text-cyan-400">
                                <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Mengonversi & Mengunggah ke Storage...
                            </div>
                        </div>

                        <!-- Upload Error -->
                        <div x-show="uploadError" class="w-full mt-2 p-2.5 rounded-xl bg-rose-50 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400 text-xs font-medium" x-text="uploadError"></div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 bg-slate-50/80 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0">
                <div class="text-xs text-slate-500">
                    <template x-if="tempSelected">
                        <span>Terpilih: <strong class="text-slate-800 dark:text-slate-200" x-text="tempSelected.name"></strong></span>
                    </template>
                    <template x-if="!tempSelected">
                        <span>Pilih salah satu gambar dari galeri</span>
                    </template>
                </div>

                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="closePicker()"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="applySelection()"
                        :disabled="!tempSelected"
                        class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-cyan-500 hover:bg-cyan-600 disabled:opacity-40 disabled:cursor-not-allowed shadow-md shadow-cyan-500/20 transition-all flex items-center gap-1.5"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Gunakan Gambar Ini
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
