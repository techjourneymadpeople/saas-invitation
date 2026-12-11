<x-layouts.app title="Buat Acara Baru">
    <x-page-header
        title="Buat Acara Baru"
        subtitle="Isi informasi dasar acara. Slug unik dapat diisi manual atau dibuat otomatis."
    >
        <x-slot:actions>
            <x-button href="{{ route('app.events.index') }}" variant="secondary">
                &larr; Kembali
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        @if (! empty($selectedTemplate))
            <div class="mb-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-900">
                Template terpilih dari galeri: <strong>{{ $selectedTemplate->name }}</strong>. Template akan otomatis dipasang pada undangan acara ini.
            </div>
        @endif

        <form method="POST" action="{{ route('app.events.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-input
                    label="Nama Acara"
                    name="name"
                    placeholder="Pernikahan Rina & Budi"
                    :required="true"
                />

                <x-input
                    label="Slug Acara (Unik Global)"
                    name="slug"
                    placeholder="kosongkan untuk otomatis"
                    helper="Hanya huruf, angka, tanda hubung (-), atau garis bawah (_)."
                />

                <x-select
                    label="Jenis Acara"
                    name="type"
                    :options="$eventTypes"
                    selected="wedding"
                    :required="true"
                />

                <x-select
                    label="Zona Waktu"
                    name="timezone"
                    :options="$timezones"
                    selected="Asia/Jakarta"
                    :required="true"
                />

                <x-input
                    label="Waktu Mulai"
                    name="starts_at"
                    type="datetime-local"
                />

                <x-input
                    label="Waktu Selesai"
                    name="ends_at"
                    type="datetime-local"
                />

                <x-select
                    label="Status"
                    name="status"
                    :options="$eventStatuses"
                    selected="draft"
                    :required="true"
                />

                <x-input
                    label="Tanggal Kedaluwarsa"
                    name="expires_at"
                    type="datetime-local"
                />
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                <x-button href="{{ route('app.events.index') }}" variant="secondary">
                    Batal
                </x-button>
                <x-button type="submit" variant="gradient">
                    Simpan Acara
                </x-button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
