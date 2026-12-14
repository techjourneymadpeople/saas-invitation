<x-layouts.admin :title="'Kelola Template: ' . $template->name">
    <x-page-header
        :title="'Kelola Template: ' . $template->name"
        subtitle="Ubah metadata template, terbitkan versi terbaru, atau arsipkan template."
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <x-button href="{{ route('admin.templates.preview', $template) }}" variant="primary" size="sm" target="_blank">
                    Lihat Hasil
                </x-button>
                <form method="POST" action="{{ route('admin.templates.publish', $template) }}">
                    @csrf
                    <x-button type="submit" variant="success" size="sm">
                        Terbitkan Versi Terbaru
                    </x-button>
                </form>
                @if ($template->status->value !== 'archived')
                    <form method="POST" action="{{ route('admin.templates.archive', $template) }}">
                        @csrf
                        <x-button type="submit" variant="secondary" size="sm">
                            Arsipkan
                        </x-button>
                    </form>
                @endif
                <form method="POST" action="{{ route('admin.templates.destroy', $template) }}" onsubmit="return confirm('Hapus template ini?')">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" variant="danger" size="sm">
                        Hapus
                    </x-button>
                </form>
                <x-button href="{{ route('admin.templates.index') }}" variant="ghost" size="sm">
                    &larr; Daftar
                </x-button>
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <x-card title="Informasi Template">
                <form method="POST" action="{{ route('admin.templates.update', $template) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input label="Nama Template" name="name" :value="$template->name" :required="true" />
                        <x-input label="Slug" name="slug" :value="$template->slug" :required="true" />
                        <x-select label="Kategori Utama (Jenis Acara)" name="category" :options="$categoryOptions" :selected="old('category', $template->category)" />
                        <x-select label="Sub-Kategori (Gaya Desain)" name="design_style" :options="$styleOptions" :selected="old('design_style', $template->design_style)" placeholder="Pilih Gaya Desain" />
                        <x-select label="Status" name="status" :options="$statusOptions" :selected="$template->status->value" :required="true" />
                    </div>

                    <x-media-picker name="thumbnail_url" label="Thumbnail Template" :value="$template->thumbnail_url" />

                    <x-form.toggle
                        label="Template Premium"
                        description="Hanya tersedia untuk paket tertentu."
                        name="is_premium"
                        :checked="$template->is_premium"
                    />

                    <div class="flex justify-end pt-3 border-t border-slate-100">
                        <x-button type="submit" variant="gradient">
                            Simpan Perubahan
                        </x-button>
                    </div>
                </form>
            </x-card>
        </div>

        <div>
            <x-card title="Riwayat Versi">
                <div class="space-y-2.5">
                    @foreach ($template->versions as $ver)
                        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 flex items-center justify-between gap-2 text-xs">
                            <div>
                                <p class="font-bold text-slate-900">Versi v{{ $ver->version }}</p>
                                <p class="text-slate-500">
                                    {{ $ver->published_at ? 'Terbit: ' . $ver->published_at->format('d M Y H:i') : 'Draf (belum terbit)' }}
                                </p>
                            </div>
                            <x-badge variant="{{ $ver->published_at ? 'success' : 'secondary' }}">
                                {{ $ver->published_at ? 'Terbit' : 'Draf' }}
                            </x-badge>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>
    </div>
</x-layouts.admin>
