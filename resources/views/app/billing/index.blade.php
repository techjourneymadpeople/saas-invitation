<x-layouts.app>
    <x-page-header
        title="Paket &amp; Langganan"
        description="Kelola paket langganan, kuota tenant, dan riwayat transaksi."
    />

    <div class="space-y-8">
        {{-- Paket Aktif --}}
        <x-card title="Paket Aktif Saat Ini">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="text-lg font-bold text-slate-900">{{ $activePlan?->name ?? 'Belum Ada Paket' }}</span>
                        @if ($activeSubscription)
                            <x-badge variant="success">Langganan Aktif</x-badge>
                        @else
                            <x-badge variant="secondary">Paket Default Gratis</x-badge>
                        @endif
                    </div>
                    @if ($activeSubscription?->ends_at)
                        <p class="text-xs text-slate-500">
                            Berlaku hingga {{ $activeSubscription->ends_at->format('d M Y H:i') }}
                        </p>
                    @endif
                </div>

                @if ($activePlan)
                    <div class="flex flex-wrap gap-2 text-xs text-slate-600">
                        <x-badge variant="info">Acara: {{ $activePlan->limit('max_events', 0) }}</x-badge>
                        <x-badge variant="info">Tamu/Acara: {{ $activePlan->limit('max_guests_per_event', 0) }}</x-badge>
                        <x-badge variant="info">Media: {{ $activePlan->limit('max_media_mb', 0) }} MB</x-badge>
                        <x-badge variant="info">Template Premium: {{ $activePlan->limit('premium_templates') ? 'Ya' : 'Tidak' }}</x-badge>
                    </div>
                @endif
            </div>
        </x-card>

        {{-- Daftar Paket Tersedia --}}
        <div class="grid gap-6 md:grid-cols-3">
            @foreach ($plans as $plan)
                <x-card :title="$plan->name">
                    <div class="space-y-4">
                        <div>
                            <p class="text-2xl font-bold text-slate-900">
                                {{ $plan->price > 0 ? 'Rp ' . number_format($plan->price, 0, ',', '.') : 'Gratis' }}
                            </p>
                            <p class="text-xs text-slate-500">Masa aktif {{ $plan->duration_days }} hari</p>
                        </div>

                        <ul class="space-y-1.5 text-sm text-slate-700">
                            <li>Maks. {{ $plan->limit('max_events', 0) }} acara aktif</li>
                            <li>Maks. {{ $plan->limit('max_guests_per_event', 0) }} tamu per acara</li>
                            <li>Kapasitas media {{ $plan->limit('max_media_mb', 0) }} MB</li>
                            <li>Template premium: {{ $plan->limit('premium_templates') ? 'Tersedia' : 'Tidak' }}</li>
                        </ul>

                        @if ($plan->price > 0)
                            <form method="POST" action="{{ route('app.billing.checkout') }}" class="space-y-2">
                                @csrf
                                <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                <input
                                    type="text"
                                    name="promo_code"
                                    value="{{ old('promo_code') }}"
                                    placeholder="Kode promo (opsional)"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs uppercase"
                                />
                                <x-button type="submit" variant="gradient" class="w-full justify-center">
                                    Pilih &amp; Bayar
                                </x-button>
                            </form>
                        @else
                            <x-button type="button" variant="secondary" class="w-full justify-center" disabled>
                                Paket Dasar
                            </x-button>
                        @endif
                    </div>
                </x-card>
            @endforeach
        </div>

        {{-- Riwayat Order --}}
        <x-card title="Riwayat Transaksi">
            @if ($orders->isEmpty())
                <x-empty-state
                    title="Belum ada transaksi"
                    description="Transaksi pembelian paket akan tampil di sini."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3">No. Order</th>
                                <th class="px-4 py-3">Paket</th>
                                <th class="px-4 py-3">Nominal</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($orders as $order)
                                <tr>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-800">{{ $order->order_number }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $order->plan?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-700">Rp {{ number_format($order->amount, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3">
                                        @php
                                            $variant = match ($order->status) {
                                                \App\Enums\OrderStatus::Paid => 'success',
                                                \App\Enums\OrderStatus::Pending => 'warning',
                                                \App\Enums\OrderStatus::Refunded => 'info',
                                                default => 'danger',
                                            };
                                        @endphp
                                        <x-badge :variant="$variant">{{ $order->status->label() }}</x-badge>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-500">{{ $order->created_at?->format('d M Y H:i') }}</td>
                                    <td class="px-4 py-3 text-right space-x-2">
                                        <x-button href="{{ route('app.billing.orders.show', $order) }}" variant="secondary" size="sm">
                                            Detail
                                        </x-button>
                                        <x-button href="{{ route('app.billing.orders.invoice', $order) }}" variant="ghost" size="sm">
                                            Invoice PDF
                                        </x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($orders->hasPages())
                    <div class="mt-4">{{ $orders->links() }}</div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.app>
