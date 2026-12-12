<x-layouts.admin title="Manajemen Tenant">
    <x-page-header
        title="Manajemen Tenant"
        subtitle="Kelola workspace pelanggan, tipe akun (Personal/WO/Reseller/Institusi), domain kustom, dan status aktif."
    />

    <div class="space-y-6">
        <x-card title="Cari &amp; Filter Tenant">
            <form method="GET" action="{{ route('admin.tenants.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                <x-input label="Pencarian" name="search" :value="request('search')" placeholder="Nama, slug, domain, atau email pemilik..." />
                <x-select label="Tipe" name="type" :options="$typeOptions" :selected="request('type')" placeholder="Semua Tipe" />
                <x-select label="Status" name="status" :options="$statusOptions" :selected="request('status')" placeholder="Semua Status" />
                <div class="flex gap-2">
                    <x-button type="submit" variant="primary" size="sm">Filter</x-button>
                    @if (request()->hasAny(['search', 'type', 'status']))
                        <x-button href="{{ route('admin.tenants.index') }}" variant="ghost" size="sm">Reset</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-card title="Daftar Tenant ({{ $tenants->total() }})">
            @if ($tenants->isEmpty())
                <x-empty-state title="Belum ada tenant" description="Tenant otomatis dibuat saat pelanggan mendaftar." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Tenant</th>
                                <th class="px-4 py-3">Pemilik</th>
                                <th class="px-4 py-3">Tipe</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Statistik</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($tenants as $tenant)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-slate-900">{{ $tenant->name }}</p>
                                        <p class="font-mono text-xs text-slate-500">/{{ $tenant->slug }}</p>
                                        @if ($tenant->custom_domain)
                                            <p class="font-mono text-[11px] text-sky-600">{{ $tenant->custom_domain }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-700">
                                        <p class="font-medium">{{ $tenant->owner?->name ?? '-' }}</p>
                                        <p class="text-xs text-slate-500">{{ $tenant->owner?->email ?? '-' }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-badge variant="info">{{ $tenant->type->label() }}</x-badge>
                                    </td>
                                    <td class="px-4 py-3">
                                        @php
                                            $statusVariant = match ($tenant->status) {
                                                \App\Enums\TenantStatus::Active => 'success',
                                                \App\Enums\TenantStatus::Suspended => 'danger',
                                                \App\Enums\TenantStatus::Inactive => 'secondary',
                                            };
                                        @endphp
                                        <x-badge :variant="$statusVariant">{{ $tenant->status->label() }}</x-badge>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600">
                                        {{ $tenant->users_count }} anggota &bull;
                                        {{ $tenant->events_count }} acara &bull;
                                        {{ $tenant->orders_count }} order
                                    </td>
                                    <td class="px-4 py-3 text-right space-x-2">
                                        @if ($tenant->status === \App\Enums\TenantStatus::Active)
                                            <form method="POST" action="{{ route('admin.tenants.impersonate', $tenant) }}" class="inline">
                                                @csrf
                                                <x-button type="submit" variant="primary" size="sm">Masuk Workspace</x-button>
                                            </form>
                                        @endif
                                        <x-button href="{{ route('admin.tenants.show', $tenant) }}" variant="secondary" size="sm">Detail</x-button>
                                        <x-button href="{{ route('admin.tenants.edit', $tenant) }}" variant="ghost" size="sm">Ubah</x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($tenants->hasPages())
                    <div class="mt-4">{{ $tenants->links() }}</div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.admin>
