<x-layouts.admin :title="'AI Studio — ' . $template->name">
    <x-page-header
        :title="'AI Template Studio: ' . $template->name"
        :subtitle="'Versi v' . $activeVersion->version . ' • Status: ' . $template->status->label()"
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <x-button href="{{ route('admin.templates.preview', $template) }}" variant="secondary" size="sm" target="_blank">
                    Preview Penuh
                </x-button>
                <form method="POST" action="{{ route('admin.templates.publish', $template) }}">
                    @csrf
                    <x-button type="submit" variant="gradient" size="sm">
                        Publish ke Galeri
                    </x-button>
                </form>
                @if ($template->status->value !== 'archived')
                    <form method="POST" action="{{ route('admin.templates.archive', $template) }}">
                        @csrf
                        <x-button type="submit" variant="ghost" size="sm">Arsipkan</x-button>
                    </form>
                @endif
                <x-button href="{{ route('admin.templates.index') }}" variant="ghost" size="sm">
                    &larr; Daftar
                </x-button>
            </div>
        </x-slot:actions>
    </x-page-header>

    <div
        x-data="{ tab: 'chat', viewport: 'mobile', revising: false }"
        class="grid grid-cols-1 lg:grid-cols-12 gap-6"
    >
        <!-- Kiri: Chat Revisi AI & Editor Kode -->
        <div class="lg:col-span-6 space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
                <button
                    type="button"
                    @click="tab = 'chat'"
                    :class="tab === 'chat' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200'"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition"
                >
                    Chat Revisi AI
                </button>
                <button
                    type="button"
                    @click="tab = 'code'"
                    :class="tab === 'code' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200'"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition"
                >
                    Metadata &amp; Kode HTML/CSS
                </button>
            </div>

            <!-- Tab 1: Chat Revisi AI -->
            <div x-show="tab === 'chat'" class="space-y-4">
                <x-card title="Riwayat Chat &amp; Revisi AI">
                    @php
                        $chatHistory = data_get($activeVersion->project_data ?? [], 'chat_history', []);
                    @endphp

                    <div class="space-y-3 max-h-80 overflow-y-auto pr-1 mb-4">
                        @forelse ($chatHistory as $msg)
                            <div class="flex {{ ($msg['role'] ?? 'user') === 'user' ? 'justify-end' : 'justify-start' }}">
                                <div class="max-w-[85%] rounded-2xl px-3.5 py-2.5 text-xs leading-relaxed {{ ($msg['role'] ?? 'user') === 'user' ? 'bg-[#00B7FF] text-white' : 'bg-slate-100 text-slate-800' }}">
                                    {{ $msg['content'] ?? '' }}
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">Belum ada riwayat chat. Ketik instruksi di bawah untuk mengubah desain master template dengan AI.</p>
                        @endforelse
                    </div>

                    <form
                        @submit="revising = true"
                        method="POST"
                        action="{{ route('admin.templates.revise-ai', $template) }}"
                        class="space-y-3 pt-3 border-t border-slate-100"
                    >
                        @csrf
                        @if ($aiProviders->isNotEmpty())
                            <select name="ai_provider_id" class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs bg-white text-slate-700">
                                <option value="">Provider Default Sistem</option>
                                @foreach ($aiProviders as $provider)
                                    <option value="{{ $provider->id }}">{{ $provider->name }} ({{ $provider->model }})</option>
                                @endforeach
                            </select>
                        @endif

                        <textarea
                            name="instruction"
                            rows="3"
                            required
                            placeholder="Ketik instruksi revisi, misal: Ubah warna latar hero menjadi hijau sage tua dengan teks emas, dan buat kartu sesi lebih melengkung..."
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 focus:border-[#00B7FF] focus:outline-none"
                        ></textarea>

                        <div class="flex justify-end">
                            <x-button type="submit" variant="gradient" size="sm" ::disabled="revising">
                                <span x-show="!revising">Kirim Revisi ke AI</span>
                                <span x-show="revising" x-cloak>AI Sedang Merevisi...</span>
                            </x-button>
                        </div>
                    </form>
                </x-card>

                <x-card title="Daftar Fields Pelanggan ({{ count($activeVersion->fields ?? []) }})">
                    <div class="space-y-1.5 max-h-48 overflow-y-auto">
                        @forelse ($activeVersion->fields ?? [] as $field)
                            <div class="flex items-center justify-between text-xs py-1 border-b border-slate-100 last:border-0">
                                <span class="font-medium text-slate-800">{{ $field['label'] ?? $field['key'] }}</span>
                                <span class="font-mono text-[11px] text-slate-500">&#123;&#123;{{ $field['key'] }}&#125;&#125; ({{ $field['type'] ?? 'text' }})</span>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">Belum ada token field terdeteksi.</p>
                        @endforelse
                    </div>
                </x-card>
            </div>

            <!-- Tab 2: Edit Metadata & Kode Manual -->
            <div x-show="tab === 'code'" x-cloak>
                <x-card title="Edit Metadata &amp; Kode Manual">
                    <form method="POST" action="{{ route('admin.templates.update', $template) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-input label="Nama Template" name="name" :value="old('name', $template->name)" required />
                            <x-input label="URL Thumbnail" name="thumbnail_url" type="url" :value="old('thumbnail_url', $template->thumbnail_url)" />
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-select label="Kategori Acara" name="category" :options="$categoryOptions" :selected="old('category', $template->category)" required />
                            <x-select label="Gaya Desain" name="design_style" :options="$styleOptions" :selected="old('design_style', $template->design_style)" />
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                            <input type="checkbox" name="is_premium" value="1" @checked(old('is_premium', $template->is_premium)) class="rounded border-slate-300 text-[#00B7FF]">
                            Template Premium
                        </label>

                        <x-form.textarea label="HTML Template" name="html" rows="8" class="font-mono text-[11px]" :value="old('html', $activeVersion->html)" />
                        <x-form.textarea label="CSS Template" name="css" rows="6" class="font-mono text-[11px]" :value="old('css', $activeVersion->css)" />

                        <div class="flex justify-end">
                            <x-button type="submit" variant="primary" size="sm">Simpan Perubahan Manual</x-button>
                        </div>
                    </form>
                </x-card>
            </div>
        </div>

        <!-- Kanan: Live Preview Iframe -->
        <div class="lg:col-span-6">
            <x-card title="Live Preview Master Template">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="viewport = 'mobile'" :class="viewport === 'mobile' ? 'bg-[#00B7FF] text-white' : 'bg-slate-100 text-slate-700'" class="px-2.5 py-1 rounded-lg text-xs font-semibold">Mobile (390px)</button>
                        <button type="button" @click="viewport = 'desktop'" :class="viewport === 'desktop' ? 'bg-[#00B7FF] text-white' : 'bg-slate-100 text-slate-700'" class="px-2.5 py-1 rounded-lg text-xs font-semibold">Desktop</button>
                    </div>
                    <span class="text-[11px] text-slate-400">Menggunakan data contoh (sample)</span>
                </div>

                <div class="flex justify-center rounded-2xl bg-slate-100 p-4 border border-slate-200 overflow-x-auto">
                    <iframe
                        src="{{ route('admin.templates.preview', [$template, 'embed' => 1]) }}"
                        :style="viewport === 'mobile' ? 'width: 390px; height: 680px;' : 'width: 100%; height: 680px;'"
                        class="rounded-xl border border-slate-300 bg-white shadow-sm transition-all"
                        title="Live Preview Template"
                    ></iframe>
                </div>
            </x-card>
        </div>
    </div>
</x-layouts.admin>
