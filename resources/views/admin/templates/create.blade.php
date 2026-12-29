<x-layouts.admin title="Buat Master Template dengan AI">
    <x-page-header
        title="AI Template Studio — Buat Template Baru"
        subtitle="Deskripsikan desain undangan yang diinginkan, lalu AI akan membuatkan master template siap pakai."
    >
        <x-slot:actions>
            <x-button href="{{ route('admin.templates.index') }}" variant="ghost" size="sm">
                &larr; Kembali ke Daftar
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <form
        x-data="{ generateWithAi: true, submitting: false }"
        @submit="submitting = true"
        method="POST"
        action="{{ route('admin.templates.store') }}"
        class="grid grid-cols-1 lg:grid-cols-12 gap-6"
    >
        @csrf

        <div class="lg:col-span-7 space-y-6">
            <x-card title="1. Identitas &amp; Kategori Template">
                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input label="Nama Template" name="name" :value="old('name')" placeholder="mis. Sage Botanical Elegan" :error="$errors->first('name')" required />
                        <x-input label="Slug (Opsional)" name="slug" :value="old('slug')" placeholder="otomatis-dari-nama" :error="$errors->first('slug')" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-select label="Kategori Utama (Acara)" name="category" :options="$categoryOptions" :selected="old('category', array_key_first($categoryOptions))" :error="$errors->first('category')" required />
                        <x-select label="Sub-Kategori (Gaya Desain)" name="design_style" :options="$styleOptions" :selected="old('design_style', array_key_first($styleOptions))" :error="$errors->first('design_style')" />
                    </div>

                    <x-input label="URL Thumbnail (Opsional)" name="thumbnail_url" type="url" :value="old('thumbnail_url')" placeholder="https://images.unsplash.com/..." :error="$errors->first('thumbnail_url')" />

                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_premium" value="1" @checked(old('is_premium')) class="rounded border-slate-300 text-[#00B7FF]">
                        <span>Tandai sebagai Template Premium (khusus paket berbayar)</span>
                    </label>
                </div>
            </x-card>

            <x-card title="2. Pengaturan &amp; Prompt AI">
                <div class="space-y-4">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                        <input type="checkbox" name="generate_with_ai" value="1" x-model="generateWithAi" class="rounded border-slate-300 text-[#00B7FF]">
                        <span>Generate desain awal otomatis menggunakan AI</span>
                    </label>

                    <div x-show="generateWithAi" class="space-y-4">
                        @if ($aiProviders->isNotEmpty())
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Provider AI (Opsional, default mengikuti pengaturan)</label>
                                <select name="ai_provider_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white text-slate-800">
                                    <option value="">Gunakan Provider Default Sistem</option>
                                    @foreach ($aiProviders as $provider)
                                        <option value="{{ $provider->id }}" @selected(old('ai_provider_id') == $provider->id)>
                                            {{ $provider->name }} ({{ $provider->model }}) {{ $provider->is_default ? '★ Default' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <x-form.textarea
                            label="Palet Warna &amp; Nuansa"
                            name="palette"
                            rows="2"
                            :value="old('palette', 'Sage green #4a6b53, cream hangat #faf8f5, aksen emas #c59d5f')"
                            :error="$errors->first('palette')"
                        />

                        <x-input
                            label="Tipografi / Font"
                            name="font_pairing"
                            :value="old('font_pairing', 'Playfair Display untuk judul, Plus Jakarta Sans untuk teks isi')"
                            :error="$errors->first('font_pairing')"
                        />

                        <x-form.textarea
                            label="Instruksi Desain untuk AI"
                            name="prompt"
                            rows="4"
                            placeholder="Contoh: Buat undangan pernikahan bergaya editorial minimalis dengan hero fullscreen, kartu jadwal akad & resepsi yang rapi, serta ornamen garis halus."
                            :value="old('prompt')"
                            :error="$errors->first('prompt')"
                        />
                    </div>
                </div>
            </x-card>
        </div>

        <div class="lg:col-span-5 space-y-6">
            <x-card title="3. Blok Dinamis Platform">
                <p class="text-xs text-slate-500 mb-3">Blok berikut akan dikelola oleh platform sehingga otomatis berfungsi saat pelanggan mengisi data acara:</p>
                <div class="grid grid-cols-1 gap-2">
                    @foreach ($blocks as $blockKey => $blockLabel)
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-700 cursor-pointer hover:bg-slate-50">
                            <input
                                type="checkbox"
                                name="supports[]"
                                value="{{ $blockKey }}"
                                @checked(in_array($blockKey, old('supports', array_keys($blocks)), true))
                                class="rounded border-slate-300 text-[#00B7FF]"
                            >
                            <span class="font-medium">{{ $blockLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </x-card>

            <x-button type="submit" variant="gradient" class="w-full justify-center py-3" ::disabled="submitting">
                <span x-show="!submitting" x-text="generateWithAi ? 'Generate &amp; Buka AI Studio' : 'Buat Draft Manual'"></span>
                <span x-show="submitting" x-cloak>Sedang Memproses dengan AI...</span>
            </x-button>
        </div>
    </form>
</x-layouts.admin>
