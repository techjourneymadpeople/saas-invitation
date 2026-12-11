<x-layouts.admin title="Kelola Kode Promo">
    <x-page-header
        title="Kelola Kode Promo"
        subtitle="Atur kode diskon persentase/nominal, kuota global, batas per tenant, serta laporan pemakaian."
    >
        <x-slot:actions>
            <x-button href="{{ route('admin.promos.export') }}" variant="primary" size="sm">
                Ekspor Laporan Excel
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <x-card title="Daftar Kode Promo ({{ $promos->count() }})">
                @if ($promos->isEmpty())
                    <x-empty-state title="Belum ada kode promo" description="Tambahkan kode promo baru melalui formulir di samping." />
                @else
                    <div class="space-y-3">
                        @foreach ($promos as $promo)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-xl border border-slate-200 bg-white">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono font-bold text-slate-900">{{ $promo->code }}</span>
                                        <x-badge variant="{{ $promo->is_active ? 'success' : 'secondary' }}">
                                            {{ $promo->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </x-badge>
                                    </div>
                                    <p class="text-xs text-slate-600">
                                        {{ $promo->type->label() }}:
                                        <strong>
                                            {{ $promo->type->value === 'percent' ? $promo->value . '%' : 'Rp ' . number_format($promo->value, 0, ',', '.') }}
                                        </strong>
                                        @if ($promo->max_discount)
                                            (Maks. Rp {{ number_format($promo->max_discount, 0, ',', '.') }})
                                        @endif
                                        &bull; Terpakai: {{ $promo->used_count }}{{ $promo->quota ? '/' . $promo->quota : '' }}
                                        &bull; Batas/Tenant: {{ $promo->per_tenant_limit }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <x-button href="{{ route('admin.promos.edit', $promo) }}" variant="secondary" size="sm">Ubah</x-button>
                                    <form method="POST" action="{{ route('admin.promos.destroy', $promo) }}" onsubmit="return confirm('Hapus promo ini?')">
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

            <x-card title="Pemakaian Promo Terbaru">
                @if ($redemptions->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada pemakaian kode promo.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-left font-medium uppercase text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">Kode</th>
                                    <th class="px-3 py-2">Tenant</th>
                                    <th class="px-3 py-2">Order</th>
                                    <th class="px-3 py-2">Diskon</th>
                                    <th class="px-3 py-2">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($redemptions as $item)
                                    <tr>
                                        <td class="px-3 py-2 font-mono font-semibold">{{ $item->promo?->code ?? '-' }}</td>
                                        <td class="px-3 py-2">{{ $item->tenant?->name ?? '-' }}</td>
                                        <td class="px-3 py-2 font-mono">{{ $item->order?->order_number ?? '-' }}</td>
                                        <td class="px-3 py-2">Rp {{ number_format($item->amount, 0, ',', '.') }}</td>
                                        <td class="px-3 py-2"><x-badge variant="info">{{ $item->status->label() }}</x-badge></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        <div>
            <x-card title="Tambah Kode Promo">
                <form method="POST" action="{{ route('admin.promos.store') }}" class="space-y-4">
                    @csrf

                    <x-input label="Kode Promo" name="code" placeholder="HEMAT20" :required="true" />
                    <x-select label="Tipe Diskon" name="type" :options="$typeOptions" :selected="old('type', 'percent')" :required="true" />
                    <div class="grid grid-cols-2 gap-3">
                        <x-input label="Nilai (% / Rp)" name="value" type="number" :value="old('value', 10)" :required="true" />
                        <x-input label="Maks. Diskon (Rp)" name="max_discount" type="number" :value="old('max_discount')" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <x-input label="Kuota Global" name="quota" type="number" :value="old('quota')" placeholder="Kosong = tak terbatas" />
                        <x-input label="Batas/Tenant" name="per_tenant_limit" type="number" :value="old('per_tenant_limit', 1)" :required="true" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <x-input label="Mulai Berlaku" name="starts_at" type="datetime-local" :value="old('starts_at')" />
                        <x-input label="Berakhir" name="expires_at" type="datetime-local" :value="old('expires_at')" />
                    </div>

                    <div class="space-y-1">
                        <span class="block text-xs font-semibold uppercase tracking-wider text-slate-700">Berlaku untuk Paket (Opsional)</span>
                        <div class="space-y-1">
                            @foreach ($plans as $plan)
                                <label class="flex items-center gap-2 text-xs text-slate-700">
                                    <input type="checkbox" name="plan_ids[]" value="{{ $plan->id }}" class="rounded border-slate-300">
                                    <span>{{ $plan->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <x-form.toggle label="Promo Aktif" name="is_active" :checked="true" />

                    <x-button type="submit" variant="gradient" class="w-full justify-center">Simpan Promo</x-button>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.admin>
