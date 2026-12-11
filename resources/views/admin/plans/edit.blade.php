<x-layouts.admin :title="'Ubah Paket: ' . $plan->name">
    <x-page-header
        :title="'Ubah Paket: ' . $plan->name"
        subtitle="Perbarui harga, durasi aktif, dan batas kuota paket."
        :backUrl="route('admin.plans.index')"
    >
        <x-slot:actions>
            <x-button href="{{ route('admin.plans.index') }}" variant="secondary" size="sm">
                Kembali ke Daftar Paket
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="max-w-2xl">
        <x-card title="Detail Paket">
            <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="Nama Paket" name="name" :value="old('name', $plan->name)" :required="true" />
                    <x-input label="Slug" name="slug" :value="old('slug', $plan->slug)" :required="true" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="Harga (IDR)" name="price" type="number" :value="old('price', $plan->price)" :required="true" />
                    <x-input label="Durasi (Hari)" name="duration_days" type="number" :value="old('duration_days', $plan->duration_days)" :required="true" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="Maks. Acara Aktif" name="max_events" type="number" :value="old('max_events', $plan->limit('max_events', 1))" :required="true" />
                    <x-input label="Maks. Tamu/Acara" name="max_guests_per_event" type="number" :value="old('max_guests_per_event', $plan->limit('max_guests_per_event', 50))" :required="true" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="Kapasitas Media (MB)" name="max_media_mb" type="number" :value="old('max_media_mb', $plan->limit('max_media_mb', 20))" :required="true" />
                    <x-input label="Retensi Tamu (Hari)" name="retention_days" type="number" :value="old('retention_days', $plan->limit('retention_days', 7))" :required="true" />
                </div>

                <x-form.toggle
                    label="Akses Template Premium"
                    name="premium_templates"
                    :checked="(bool) old('premium_templates', $plan->limit('premium_templates', false))"
                />
                <x-form.toggle
                    label="Paket Aktif"
                    name="is_active"
                    :checked="(bool) old('is_active', $plan->is_active)"
                />

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <x-button href="{{ route('admin.plans.index') }}" variant="secondary">Batal</x-button>
                    <x-button type="submit" variant="gradient">Simpan Perubahan</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.admin>
