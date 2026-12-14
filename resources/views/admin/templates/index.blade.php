<x-layouts.admin title="Daftar Template Undangan">
    <x-page-header
        title="Template Undangan"
        subtitle="Kelola template pack Blade dan katalog tema undangan digital."
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <x-button href="{{ route('admin.template-categories.index') }}" variant="secondary" size="sm">
                    Kelola Kategori &amp; Gaya
                </x-button>
                <form method="POST" action="{{ route('admin.templates.sync') }}">
                    @csrf
                    <x-button type="submit" variant="primary" size="sm">
                        Sinkronkan Template Pack
                    </x-button>
                </form>
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <x-card title="Cari &amp; Filter Template">
                <form method="GET" action="{{ route('admin.templates.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                    <x-input label="Pencarian" name="search" :value="request('search')" placeholder="Nama atau slug..." />
                    <x-select label="Kategori Acara" name="category" :options="$categoryOptions" :selected="request('category')" placeholder="Semua Kategori" />
                    <x-select label="Gaya Desain" name="design_style" :options="$styleOptions" :selected="request('design_style')" placeholder="Semua Gaya" />
                    <x-select label="Status" name="status" :options="$statusOptions" :selected="request('status')" placeholder="Semua Status" />
                    <div class="flex gap-2 sm:col-span-2 lg:col-span-4">
                        <x-button type="submit" variant="primary" size="sm">Filter</x-button>
                        @if (request()->hasAny(['search', 'status', 'category', 'design_style']))
                            <x-button href="{{ route('admin.templates.index') }}" variant="ghost" size="sm">Reset</x-button>
                        @endif
                    </div>
                </form>
            </x-card>

            <x-card title="Daftar Template ({{ $templates->total() }})">
                @if ($templates->isEmpty())
                    <x-empty-state
                        title="Belum ada template"
                        description="Unggah file ZIP template pack atau sinkronkan pack contoh untuk mulai."
                    />
                @else
                    <div class="space-y-3">
                        @foreach ($templates as $template)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-xl border border-slate-200 bg-white">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if ($template->thumbnail_url)
                                        <img src="{{ $template->thumbnail_url }}" alt="{{ $template->name }}" class="w-12 h-12 rounded-lg object-cover border border-slate-200 shrink-0" loading="lazy">
                                    @endif
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="font-bold text-slate-900 truncate">{{ $template->name }}</p>
                                            <x-badge variant="{{ $template->status->value === 'published' ? 'success' : ($template->status->value === 'archived' ? 'danger' : 'secondary') }}">
                                                {{ $template->status->label() }}
                                            </x-badge>
                                            @if ($template->is_premium)
                                                <x-badge variant="warning">Premium</x-badge>
                                            @endif
                                        </div>
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            Slug: <code>{{ $template->slug }}</code>
                                            &bull; {{ $template->categoryLabel() }}
                                            @if ($template->designStyleLabel())
                                                &bull; {{ $template->designStyleLabel() }}
                                            @endif
                                            &bull; Versi: v{{ $template->latestVersion?->version ?? 1 }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <x-button href="{{ route('admin.templates.preview', $template) }}" variant="primary" size="sm" target="_blank">
                                        Lihat Hasil
                                    </x-button>
                                    <x-button href="{{ route('admin.templates.edit', $template) }}" variant="secondary" size="sm">
                                        Kelola
                                    </x-button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4">
                        {{ $templates->links() }}
                    </div>
                @endif
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card title="Unggah Template Pack (ZIP)">
                <form method="POST" action="{{ route('admin.templates.upload-pack') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">File ZIP Template Pack</label>
                        <input
                            type="file"
                            name="pack_zip"
                            accept=".zip"
                            required
                            class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-sky-50 file:text-[#00B7FF] hover:file:bg-sky-100 border border-slate-200 rounded-xl p-1.5"
                        >
                        <p class="text-[11px] text-slate-500 mt-1.5 leading-relaxed">
                            Wajib berisi <code>manifest.json</code> dan <code>index.html</code> (opsional: <code>css/</code>, <code>js/</code>, <code>assets/</code>, <code>sample.json</code>).
                        </p>
                        @error('pack_zip')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-button type="submit" variant="primary" class="w-full justify-center">
                        Unggah &amp; Validasi Pack
                    </x-button>
                </form>
            </x-card>

            <x-card title="Buat Template Manual">
                <form method="POST" action="{{ route('admin.templates.store') }}" class="space-y-4">
                    @csrf

                    <x-input label="Nama Template" name="name" placeholder="Klasik Emas Nusantara" :required="true" />
                    <x-input label="Slug (Opsional)" name="slug" placeholder="klasik-emas-nusantara" />
                    <x-select label="Kategori Utama (Jenis Acara)" name="category" :options="$categoryOptions" :selected="old('category', 'wedding')" />
                    <x-select label="Sub-Kategori (Gaya Desain)" name="design_style" :options="$styleOptions" :selected="old('design_style')" placeholder="Pilih Gaya Desain" />
                    <x-media-picker name="thumbnail_url" label="Thumbnail Template" />
                    <x-form.toggle label="Template Premium" name="is_premium" />

                    <x-button type="submit" variant="gradient" class="w-full justify-center">
                        Simpan Template
                    </x-button>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.admin>
