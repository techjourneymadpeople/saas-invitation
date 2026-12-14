<x-layouts.admin title="Kategori & Gaya Template">
    <x-page-header
        title="Kategori &amp; Gaya Desain Template"
        subtitle="Kelola Kategori Utama (Jenis Acara) dan Sub-Kategori (Gaya Desain) secara dinamis."
    >
        <x-slot:actions>
            <x-button href="{{ route('admin.templates.index') }}" variant="ghost" size="sm">
                &larr; Kembali ke Template
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <x-card title="Kategori Utama — Jenis Acara ({{ $eventCategories->count() }})">
                <div class="space-y-3">
                    @foreach ($eventCategories as $cat)
                        <form method="POST" action="{{ route('admin.template-categories.update', $cat) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center p-3 rounded-xl border border-slate-200 bg-white">
                            @csrf
                            @method('PUT')
                            <div class="sm:col-span-4">
                                <input type="text" name="name" value="{{ $cat->name }}" required class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-800">
                            </div>
                            <div class="sm:col-span-3">
                                <input type="text" name="slug" value="{{ $cat->slug }}" required class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-mono text-slate-600">
                            </div>
                            <div class="sm:col-span-2">
                                <input type="number" name="sort" value="{{ $cat->sort }}" min="0" class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs text-slate-600">
                            </div>
                            <div class="sm:col-span-3 flex items-center justify-end gap-2">
                                <label class="inline-flex items-center gap-1 text-[11px] text-slate-600">
                                    <input type="checkbox" name="is_active" value="1" @checked($cat->is_active) class="rounded border-slate-300 text-[#00B7FF]">
                                    Aktif
                                </label>
                                <x-button type="submit" variant="secondary" size="sm">Simpan</x-button>
                            </div>
                        </form>
                    @endforeach
                </div>
            </x-card>

            <x-card title="Sub-Kategori — Gaya Desain ({{ $designStyles->count() }})">
                <div class="space-y-3">
                    @foreach ($designStyles as $style)
                        <form method="POST" action="{{ route('admin.template-categories.update', $style) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center p-3 rounded-xl border border-slate-200 bg-white">
                            @csrf
                            @method('PUT')
                            <div class="sm:col-span-4">
                                <input type="text" name="name" value="{{ $style->name }}" required class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-800">
                            </div>
                            <div class="sm:col-span-3">
                                <input type="text" name="slug" value="{{ $style->slug }}" required class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-mono text-slate-600">
                            </div>
                            <div class="sm:col-span-2">
                                <input type="number" name="sort" value="{{ $style->sort }}" min="0" class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs text-slate-600">
                            </div>
                            <div class="sm:col-span-3 flex items-center justify-end gap-2">
                                <label class="inline-flex items-center gap-1 text-[11px] text-slate-600">
                                    <input type="checkbox" name="is_active" value="1" @checked($style->is_active) class="rounded border-slate-300 text-[#00B7FF]">
                                    Aktif
                                </label>
                                <x-button type="submit" variant="secondary" size="sm">Simpan</x-button>
                            </div>
                        </form>
                    @endforeach
                </div>
            </x-card>
        </div>

        <div>
            <x-card title="Tambah Kategori / Gaya Baru">
                <form method="POST" action="{{ route('admin.template-categories.store') }}" class="space-y-4">
                    @csrf

                    <x-select
                        label="Kelompok"
                        name="group"
                        :options="['event' => 'Kategori Utama (Jenis Acara)', 'style' => 'Sub-Kategori (Gaya Desain)']"
                        :required="true"
                    />
                    <x-input label="Nama Tampilan" name="name" placeholder="Contoh: Garden Party" :required="true" />
                    <x-input label="Slug (Opsional)" name="slug" placeholder="garden-party" />
                    <x-input label="Urutan" name="sort" type="number" value="0" />
                    <x-form.toggle label="Aktifkan langsung" name="is_active" :checked="true" />

                    <x-button type="submit" variant="gradient" class="w-full justify-center">
                        Tambah Kategori
                    </x-button>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.admin>
