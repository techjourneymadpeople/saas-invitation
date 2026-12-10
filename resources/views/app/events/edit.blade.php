<x-layouts.app title="Ubah Acara">
    <x-page-header
        title="Ubah Acara"
        subtitle="Perbarui detail acara '{{ $event->name }}'."
    >
        <x-slot:actions>
            <x-button href="{{ route('app.events.show', $event) }}" variant="secondary">
                &larr; Kembali
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <form method="POST" action="{{ route('app.events.update', $event) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-input
                    label="Nama Acara"
                    name="name"
                    :value="$event->name"
                    :required="true"
                />

                <x-input
                    label="Slug Acara (Unik Global)"
                    name="slug"
                    :value="$event->slug"
                    :required="true"
                />

                <x-select
                    label="Jenis Acara"
                    name="type"
                    :options="$eventTypes"
                    :selected="$event->type->value"
                    :required="true"
                />

                <x-select
                    label="Zona Waktu"
                    name="timezone"
                    :options="$timezones"
                    :selected="$event->timezone"
                    :required="true"
                />

                <x-input
                    label="Waktu Mulai"
                    name="starts_at"
                    type="datetime-local"
                    :value="$event->starts_at?->format('Y-m-d\TH:i')"
                />

                <x-input
                    label="Waktu Selesai"
                    name="ends_at"
                    type="datetime-local"
                    :value="$event->ends_at?->format('Y-m-d\TH:i')"
                />

                <x-select
                    label="Status"
                    name="status"
                    :options="$eventStatuses"
                    :selected="$event->status->value"
                    :required="true"
                />

                <x-input
                    label="Tanggal Kedaluwarsa"
                    name="expires_at"
                    type="datetime-local"
                    :value="$event->expires_at?->format('Y-m-d\TH:i')"
                />
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                <x-button href="{{ route('app.events.show', $event) }}" variant="secondary">
                    Batal
                </x-button>
                <x-button type="submit" variant="gradient">
                    Simpan Perubahan
                </x-button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
