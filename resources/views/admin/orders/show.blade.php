<x-layouts.admin :title="'Detail Order ' . $order->order_number">
    <x-page-header
        :title="'Order ' . $order->order_number"
        :subtitle="'Tenant: ' . ($order->tenant?->name ?? '-')"
        :backUrl="route('admin.orders.index')"
    >
        <x-slot:actions>
            <x-button href="{{ route('admin.orders.index') }}" variant="secondary" size="sm">
                Kembali ke Daftar Pesanan
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-card title="Informasi Order &amp; Langganan">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Nomor Order</dt>
                    <dd class="font-mono font-semibold text-slate-900">{{ $order->order_number }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Tenant</dt>
                    <dd class="font-medium text-slate-900">{{ $order->tenant?->name ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Pembeli</dt>
                    <dd class="text-slate-700">{{ $order->user?->name ?? '-' }} ({{ $order->user?->email ?? '-' }})</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Paket</dt>
                    <dd class="font-medium text-slate-900">{{ $order->plan?->name ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Nominal</dt>
                    <dd class="font-bold text-slate-900">Rp {{ number_format($order->amount, 0, ',', '.') }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Status Order</dt>
                    <dd>
                        @php
                            $variant = match ($order->status) {
                                \App\Enums\OrderStatus::Paid => 'success',
                                \App\Enums\OrderStatus::Pending => 'warning',
                                \App\Enums\OrderStatus::Refunded => 'info',
                                default => 'danger',
                            };
                        @endphp
                        <x-badge :variant="$variant">{{ $order->status->label() }}</x-badge>
                    </dd>
                </div>
                @if ($order->subscription)
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Status Langganan</dt>
                        <dd class="text-slate-700">
                            {{ $order->subscription->status->label() }}
                            @if ($order->subscription->ends_at)
                                (s/d {{ $order->subscription->ends_at->format('d M Y') }})
                            @endif
                        </dd>
                    </div>
                @endif
            </dl>

            <div class="mt-6 pt-4 border-t border-slate-100 space-y-4">
                @if (in_array($order->status, [\App\Enums\OrderStatus::Pending, \App\Enums\OrderStatus::Failed, \App\Enums\OrderStatus::Expired], true))
                    <form method="POST" action="{{ route('admin.orders.activate', $order->id) }}" class="space-y-3">
                        @csrf
                        <x-input label="Catatan Aktivasi Manual (Opsional)" name="notes" placeholder="Contoh: Bukti transfer BCA diterima" />
                        <x-button type="submit" variant="gradient">
                            Aktivasi Manual &amp; Aktifkan Langganan
                        </x-button>
                    </form>
                @endif

                @if ($order->status === \App\Enums\OrderStatus::Paid)
                    <form method="POST" action="{{ route('admin.orders.refund', $order->id) }}" class="space-y-3" onsubmit="return confirm('Proses refund manual dan batalkan langganan terkait?')">
                        @csrf
                        <x-input label="Alasan Refund (Opsional)" name="reason" placeholder="Contoh: Permintaan pengembalian dana" />
                        <x-button type="submit" variant="danger">
                            Proses Refund Manual
                        </x-button>
                    </form>
                @endif
            </div>
        </x-card>

        <x-card title="Riwayat Pembayaran Gateway">
            @if ($order->payments->isEmpty())
                <p class="text-sm text-slate-500">Belum ada catatan pembayaran.</p>
            @else
                <div class="space-y-3">
                    @foreach ($order->payments as $payment)
                        <div class="rounded-xl border border-slate-200 p-4 text-xs space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span class="font-bold uppercase text-slate-700">{{ $payment->gateway }}</span>
                                <x-badge variant="secondary">{{ $payment->status->label() }}</x-badge>
                            </div>
                            <p class="text-slate-700">Nominal: Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
                            @if ($payment->transaction_id)
                                <p class="font-mono text-slate-600">ID Transaksi: {{ $payment->transaction_id }}</p>
                            @endif
                            @if ($payment->payment_type)
                                <p class="text-slate-600">Metode: {{ $payment->payment_type }}</p>
                            @endif
                            @if ($payment->paid_at)
                                <p class="text-slate-500">Dibayar: {{ $payment->paid_at->format('d M Y H:i') }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.admin>
