<x-layouts.admin title="AI Providers">
    <x-page-header
        title="Pengaturan AI Providers"
        subtitle="Kelola provider AI (Gemini, OpenAI, OpenRouter, dll.) secara dinamis. API Key disimpan terenkripsi di server."
    />

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Daftar Provider -->
        <div class="lg:col-span-7 space-y-4">
            <x-card title="Daftar Provider Terkonfigurasi ({{ $providers->count() }})">
                @if ($providers->isEmpty())
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800">
                        Belum ada provider AI di database. Tambahkan provider baru di formulir sebelah kanan (mis. Google Gemini sebagai default).
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach ($providers as $provider)
                            <div
                                x-data="{ editing: false }"
                                class="rounded-2xl border p-4 space-y-3 {{ $provider->is_default ? 'border-[#00B7FF] bg-sky-50/30' : 'border-slate-200 bg-white' }}"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-sm font-bold text-slate-900">{{ $provider->name }}</h3>
                                            @if ($provider->is_default)
                                                <x-badge variant="info">Default</x-badge>
                                            @endif
                                            <x-badge variant="{{ $provider->is_active ? 'success' : 'secondary' }}">
                                                {{ $provider->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </x-badge>
                                        </div>
                                        <p class="text-xs text-slate-500">
                                            {{ $provider->driverLabel() }} &bull; Model: <span class="font-mono text-slate-700">{{ $provider->model }}</span>
                                        </p>
                                        <p class="text-[11px] text-slate-500">
                                            API Key: <span class="font-mono">{{ $provider->maskedApiKey() }}</span>
                                            @if ($provider->base_url)
                                                &bull; Endpoint: <span class="font-mono">{{ $provider->base_url }}</span>
                                            @endif
                                        </p>
                                        @if ($provider->last_tested_at)
                                            <p class="text-[11px] {{ $provider->last_test_status === 'success' ? 'text-emerald-600' : 'text-rose-600' }}">
                                                Terakhir diuji {{ $provider->last_tested_at->diffForHumans() }} ({{ $provider->last_test_status }})
                                            </p>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <form method="POST" action="{{ route('admin.ai-providers.test', $provider) }}">
                                            @csrf
                                            <x-button type="submit" size="sm" variant="secondary">Uji Koneksi</x-button>
                                        </form>

                                        @unless ($provider->is_default)
                                            <form method="POST" action="{{ route('admin.ai-providers.default', $provider) }}">
                                                @csrf
                                                <x-button type="submit" size="sm" variant="primary">Jadikan Default</x-button>
                                            </form>
                                        @endunless

                                        <x-button type="button" size="sm" variant="ghost" @click="editing = !editing">
                                            Edit
                                        </x-button>

                                        <form method="POST" action="{{ route('admin.ai-providers.destroy', $provider) }}" onsubmit="return confirm('Hapus provider AI ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" size="sm" variant="danger">Hapus</x-button>
                                        </form>
                                    </div>
                                </div>

                                <!-- Form Edit Inline -->
                                <form
                                    x-show="editing"
                                    x-cloak
                                    method="POST"
                                    action="{{ route('admin.ai-providers.update', $provider) }}"
                                    class="pt-3 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-3"
                                >
                                    @csrf
                                    @method('PUT')
                                    <x-input label="Nama Label" name="name" :value="$provider->name" required />
                                    <x-select label="Driver" name="driver" :options="$driverOptions" :selected="$provider->driver" required />
                                    <x-input label="Model" name="model" :value="$provider->model" required />
                                    <x-input label="Base URL (Opsional)" name="base_url" type="url" :value="$provider->base_url" placeholder="https://..." />
                                    <x-input label="API Key Baru (Kosongkan jika tetap)" name="api_key" type="password" placeholder="••••••••" />
                                    <x-input label="Timeout (Detik)" name="timeout_seconds" type="number" :value="$provider->timeout_seconds" min="5" max="180" />
                                    <x-input label="Temperature (0 - 2)" name="temperature" type="number" step="0.1" min="0" max="2" :value="data_get($provider->settings, 'temperature', 0.7)" />
                                    <div class="flex items-center gap-4 pt-5">
                                        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700">
                                            <input type="checkbox" name="is_active" value="1" @checked($provider->is_active) class="rounded border-slate-300 text-[#00B7FF]">
                                            Aktif
                                        </label>
                                        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700">
                                            <input type="checkbox" name="is_default" value="1" @checked($provider->is_default) class="rounded border-slate-300 text-[#00B7FF]">
                                            Default
                                        </label>
                                    </div>
                                    <div class="sm:col-span-2 flex justify-end gap-2">
                                        <x-button type="button" size="sm" variant="ghost" @click="editing = false">Batal</x-button>
                                        <x-button type="submit" size="sm" variant="gradient">Simpan Perubahan</x-button>
                                    </div>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        <!-- Tambah Provider Baru -->
        <div class="lg:col-span-5">
            <x-card title="Tambah Provider AI Baru">
                <form
                    x-data="{
                        driver: @js(old('driver', 'gemini')),
                        modelPlaceholder() {
                            return this.driver === 'gemini' ? 'gemini-2.5-flash' : 'gpt-4o-mini';
                        },
                        baseUrlPlaceholder() {
                            return this.driver === 'gemini'
                                ? 'https://generativelanguage.googleapis.com/v1beta'
                                : 'https://api.openai.com/v1 (atau OpenRouter/Groq)';
                        }
                    }"
                    method="POST"
                    action="{{ route('admin.ai-providers.store') }}"
                    class="space-y-3"
                >
                    @csrf
                    <x-input
                        label="Nama Label Provider"
                        name="name"
                        :value="old('name')"
                        placeholder="mis. Google Gemini Flash"
                        :error="$errors->first('name')"
                        required
                    />

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Driver API</label>
                        <select
                            name="driver"
                            x-model="driver"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 bg-white focus:border-[#00B7FF] focus:outline-none"
                            required
                        >
                            @foreach ($driverOptions as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('driver')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Model</label>
                        <input
                            type="text"
                            name="model"
                            value="{{ old('model') }}"
                            :placeholder="modelPlaceholder()"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono text-slate-800 focus:border-[#00B7FF] focus:outline-none"
                            required
                        >
                        @error('model')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Base URL (Opsional)</label>
                        <input
                            type="url"
                            name="base_url"
                            value="{{ old('base_url') }}"
                            :placeholder="baseUrlPlaceholder()"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono text-slate-800 focus:border-[#00B7FF] focus:outline-none"
                        >
                        @error('base_url')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-input
                        label="API Key"
                        name="api_key"
                        type="password"
                        placeholder="Masukkan API key provider"
                        :error="$errors->first('api_key')"
                        required
                    />

                    <div class="grid grid-cols-2 gap-3">
                        <x-input label="Timeout (Detik)" name="timeout_seconds" type="number" :value="old('timeout_seconds', 45)" min="5" max="180" />
                        <x-input label="Temperature" name="temperature" type="number" step="0.1" min="0" max="2" :value="old('temperature', 0.7)" />
                    </div>

                    <div class="flex items-center gap-4 pt-1">
                        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700">
                            <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-[#00B7FF]">
                            Aktifkan langsung
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700">
                            <input type="checkbox" name="is_default" value="1" class="rounded border-slate-300 text-[#00B7FF]">
                            Jadikan Default
                        </label>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <x-button type="submit" variant="gradient" class="w-full justify-center">
                            Simpan Provider AI
                        </x-button>
                    </div>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.admin>
