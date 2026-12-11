<x-layouts.admin title="Kelola Paket Langganan">
    <x-page-header
        title="Kelola Paket Langganan"
        subtitle="Atur harga, masa aktif, dan batas kuota setiap paket SaaS."
    >
        <x-slot:actions>
            <x-button href="{{ route('admin.orders.index') }}" variant="secondary" size="sm">
                Daftar Pesanan &amp; Pembayaran
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-4">
            <x-card title="Daftar Paket ({{ $plans->count() }})">
                @if ($plans->isEmpty())
                    <x-empty-state
                        title="Belum ada paket"
                        description="Tambahkan paket baru menggunakan formulir di samping."
                    />
                @else
                    <div class="space-y-3">
                        @foreach ($plans as $plan)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-xl border border-slate-200 bg-white">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-slate-900">{{ $plan->name }}</span>
                                        <span class="font-mono text-xs text-slate-500">({{ $plan->slug }})</span>
                                        <x-badge variant="{{ $plan->is_active ? 'success' : 'secondary' }}">
                                            {{ $plan->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </x-badge>
                                    </div>
                                    <p class="text-sm font-semibold text-slate-800">
                                        {{ $plan->price > 0 ? 'Rp ' . number_format($plan->price, 0, ',', '.') : 'Gratis' }}
                                        <span class="font-normal text-xs text-slate-500">/ {{ $plan->duration_days }} hari</span>
                                    </p>
                                    <p class="text-xs text-slate-600">
                                        Acara: {{ $plan->limit('max_events', 0) }} &bull;
                                        Tamu/Acara: {{ $plan->limit('max_guests_per_event', 0) }} &bull;
                                        Media: {{ $plan->limit('max_media_mb', 0) }} MB &bull;
                                        Retensi: {{ $plan->limit('retention_days', 7) }} hari &bull;
                                        Template Premium: {{ $plan->limit('premium_templates') ? 'Ya' : 'Tidak' }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <x-button href="{{ route('admin.plans.edit', $plan) }}" variant="secondary" size="sm">
                                        Ubah
                                    </x-button>
                                    <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" onsubmit="return confirm('Hapus paket ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="danger" size="sm">Hapus</x-button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        <div>
            <x-card title="Tambah Paket Baru">
                <form method="POST" action="{{ route('admin.plans.store') }}" class="space-y-4">
                    @csrf

                    <x-input label="Nama Paket" name="name" placeholder="Contoh: Bisnis" :required="true" />
                    <x-input label="Slug (Opsional)" name="slug" placeholder="otomatis-dari-nama" />
                    <div class="grid grid-cols-2 gap-3">
                        <x-input label="Harga (IDR)" name="price" type="number" :value="old('price', 0)" :required="true" />
                        <x-input label="Durasi (Hari)" name="duration_days" type="number" :value="old('duration_days', 30)" :required="true" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <x-input label="Maks. Acara Aktif" name="max_events" type="number" :value="old('max_events', 1)" :required="true" />
                        <x-input label="Maks. Tamu/Acara" name="max_guests_per_event" type="number" :value="old('max_guests_per_event', 100)" :required="true" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <x-input label="Media (MB)" name="max_media_mb" type="number" :value="old('max_media_mb', 50)" :required="true" />
                        <x-input label="Retensi (Hari)" name="retention_days" type="number" :value="old('retention_days', 7)" :required="true" />
                    </div>

                    <x-form.toggle label="Akses Template Premium" name="premium_templates" :checked="false" />
                    <x-form.toggle label="Paket Aktif" name="is_active" :checked="true" />

                    <x-button type="submit" variant="gradient" class="w-full justify-center">
                        Simpan Paket
                    </x-button>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.admin>
