<x-layouts.admin :title="'Detail Tenant: ' . $tenant->name">
    <x-page-header
        :title="'Tenant: ' . $tenant->name"
        :subtitle="'Slug: /' . $tenant->slug . ' • Pemilik: ' . ($tenant->owner?->email ?? '-')"
        :backUrl="route('admin.tenants.index')"
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('admin.tenants.toggle-status', $tenant) }}">
                    @csrf
                    <x-button
                        type="submit"
                        variant="{{ $tenant->status === \App\Enums\TenantStatus::Active ? 'danger' : 'primary' }}"
                        size="sm"
                    >
                        {{ $tenant->status === \App\Enums\TenantStatus::Active ? 'Tangguhkan (Suspend)' : 'Aktifkan Tenant' }}
                    </x-button>
                </form>
                <x-button href="{{ route('admin.tenants.edit', $tenant) }}" variant="secondary" size="sm">Ubah Tenant</x-button>
                <x-button href="{{ route('admin.tenants.index') }}" variant="ghost" size="sm">Kembali</x-button>
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="space-y-6">
            <x-card title="Ringkasan Tenant">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Tipe</dt>
                        <dd><x-badge variant="info">{{ $tenant->type->label() }}</x-badge></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Status</dt>
                        <dd>
                            @php
                                $statusVariant = match ($tenant->status) {
                                    \App\Enums\TenantStatus::Active => 'success',
                                    \App\Enums\TenantStatus::Suspended => 'danger',
                                    \App\Enums\TenantStatus::Inactive => 'secondary',
                                };
                            @endphp
                            <x-badge :variant="$statusVariant">{{ $tenant->status->label() }}</x-badge>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Paket Aktif</dt>
                        <dd class="font-semibold text-slate-900">{{ $activePlan?->name ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Custom Domain</dt>
                        <dd class="font-mono text-xs text-slate-700">{{ $tenant->custom_domain ?: '-' }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card title="Anggota ({{ $tenant->users->count() }})">
                <div class="space-y-2 text-xs">
                    @forelse ($tenant->users as $member)
                        <div class="rounded-lg border border-slate-200 px-3 py-2">
                            <p class="font-semibold text-slate-900">{{ $member->name }}</p>
                            <p class="text-slate-500">{{ $member->email }}</p>
                        </div>
                    @empty
                        <p class="text-slate-500">Belum ada anggota.</p>
                    @endforelse
                </div>
            </x-card>
        </div>

        <div class="lg:col-span-2 space-y-6">
            <x-card title="Acara Terbaru ({{ $events->count() }})">
                @if ($events->isEmpty())
                    <p class="text-sm text-slate-500">Tenant ini belum membuat acara.</p>
                @else
                    <div class="divide-y divide-slate-100 text-sm">
                        @foreach ($events as $event)
                            <div class="flex items-center justify-between py-2.5">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $event->name }}</p>
                                    <p class="font-mono text-xs text-slate-500">/{{ $event->slug }}</p>
                                </div>
                                <x-badge variant="secondary">{{ $event->status->label() }}</x-badge>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card title="Riwayat Langganan &amp; Order">
                @if ($subscriptions->isEmpty() && $orders->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada langganan atau order.</p>
                @else
                    <div class="space-y-3 text-xs">
                        @foreach ($subscriptions as $sub)
                            <div class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2">
                                <span>Langganan: <strong>{{ $sub->plan?->name ?? '-' }}</strong></span>
                                <x-badge variant="{{ $sub->isActive() ? 'success' : 'secondary' }}">{{ $sub->status->label() }}</x-badge>
                            </div>
                        @endforeach
                        @foreach ($orders as $order)
                            <div class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2">
                                <a href="{{ route('admin.orders.show', $order->id) }}" class="font-mono font-semibold text-sky-600 hover:underline">
                                    {{ $order->order_number }}
                                </a>
                                <span>Rp {{ number_format($order->amount, 0, ',', '.') }} &bull; {{ $order->status->label() }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.admin>
