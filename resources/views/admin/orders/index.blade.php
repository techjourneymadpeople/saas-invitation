<x-layouts.admin title="Daftar Pesanan &amp; Pembayaran">
    <x-page-header
        title="Daftar Pesanan &amp; Pembayaran"
        subtitle="Pantau transaksi paket tenant, aktivasi manual, dan refund."
    >
        <x-slot:actions>
            <x-button href="{{ route('admin.plans.index') }}" variant="secondary" size="sm">
                Kelola Paket
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        <x-card title="Cari &amp; Filter Pesanan">
            <form method="GET" action="{{ route('admin.orders.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <x-input label="Pencarian" name="search" :value="request('search')" placeholder="No. Order atau nama tenant..." />
                <x-select label="Status" name="status" :options="$statusOptions" :selected="request('status')" placeholder="Semua Status" />
                <div class="flex gap-2">
                    <x-button type="submit" variant="primary" size="sm">Filter</x-button>
                    @if (request()->hasAny(['search', 'status']))
                        <x-button href="{{ route('admin.orders.index') }}" variant="ghost" size="sm">Reset</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-card title="Pesanan ({{ $orders->total() }})">
            @if ($orders->isEmpty())
                <x-empty-state
                    title="Belum ada pesanan"
                    description="Pesanan pembelian paket dari tenant akan muncul di sini."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3">No. Order</th>
                                <th class="px-4 py-3">Tenant</th>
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
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $order->tenant?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $order->plan?->name ?? '-' }}</td>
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
                                    <td class="px-4 py-3 text-right">
                                        <x-button href="{{ route('admin.orders.show', $order->id) }}" variant="secondary" size="sm">
                                            Detail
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
</x-layouts.admin>
