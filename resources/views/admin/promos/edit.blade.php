<x-layouts.admin :title="'Ubah Promo: ' . $promo->code">
    <x-page-header
        :title="'Ubah Promo: ' . $promo->code"
        subtitle="Perbarui nilai diskon, kuota, dan masa berlaku."
        :backUrl="route('admin.promos.index')"
    />

    <div class="max-w-2xl">
        <x-card title="Detail Kode Promo">
            <form method="POST" action="{{ route('admin.promos.update', $promo) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="Kode Promo" name="code" :value="old('code', $promo->code)" :required="true" />
                    <x-select label="Tipe Diskon" name="type" :options="$typeOptions" :selected="old('type', $promo->type->value)" :required="true" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="Nilai (% / Rp)" name="value" type="number" :value="old('value', $promo->value)" :required="true" />
                    <x-input label="Maks. Diskon (Rp)" name="max_discount" type="number" :value="old('max_discount', $promo->max_discount)" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="Kuota Global" name="quota" type="number" :value="old('quota', $promo->quota)" />
                    <x-input label="Batas per Tenant" name="per_tenant_limit" type="number" :value="old('per_tenant_limit', $promo->per_tenant_limit)" :required="true" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="Mulai Berlaku" name="starts_at" type="datetime-local" :value="old('starts_at', $promo->starts_at?->format('Y-m-d\TH:i'))" />
                    <x-input label="Berakhir" name="expires_at" type="datetime-local" :value="old('expires_at', $promo->expires_at?->format('Y-m-d\TH:i'))" />
                </div>

                <div class="space-y-1">
                    <span class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Berlaku untuk Paket (Opsional)</span>
                    <div class="space-y-1">
                        @php $selectedPlans = array_map('intval', old('plan_ids', $promo->plan_ids ?? [])); @endphp
                        @foreach ($plans as $plan)
                            <label class="flex items-center gap-2 text-xs text-slate-700">
                                <input type="checkbox" name="plan_ids[]" value="{{ $plan->id }}" @checked(in_array($plan->id, $selectedPlans, true)) class="rounded border-slate-300">
                                <span>{{ $plan->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <x-form.toggle label="Promo Aktif" name="is_active" :checked="(bool) old('is_active', $promo->is_active)" />

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <x-button href="{{ route('admin.promos.index') }}" variant="secondary">Batal</x-button>
                    <x-button type="submit" variant="gradient">Simpan Perubahan</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.admin>
