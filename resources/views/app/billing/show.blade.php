<x-layouts.app>
    <x-page-header
        :title="'Order ' . $order->order_number"
        description="Detail checkout dan status pembayaran paket."
        :backUrl="route('app.billing.index')"
    >
        <x-slot:actions>
            <div class="flex items-center gap-2">
                <x-button href="{{ route('app.billing.orders.invoice', $order) }}" variant="primary" size="sm">
                    Unduh Invoice (PDF)
                </x-button>
                <x-button href="{{ route('app.billing.index') }}" variant="secondary" size="sm">
                    Kembali ke Billing
                </x-button>
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card title="Ringkasan Pembayaran">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Nomor Order</dt>
                    <dd class="font-mono font-semibold text-slate-900">{{ $order->order_number }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Paket</dt>
                    <dd class="font-medium text-slate-900">{{ $order->plan?->name }}</dd>
                </div>
                @if (($order->discount ?? 0) > 0)
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Diskon Promo</dt>
                        <dd class="font-semibold text-emerald-700">- Rp {{ number_format($order->discount, 0, ',', '.') }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Total Tagihan</dt>
                    <dd class="font-bold text-slate-900">Rp {{ number_format($order->amount, 0, ',', '.') }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Status</dt>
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
                @if ($order->paid_at)
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Dibayar Pada</dt>
                        <dd class="text-slate-700">{{ $order->paid_at->format('d M Y H:i') }}</dd>
                    </div>
                @endif
                @if ($order->refunded_at)
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Di-refund Pada</dt>
                        <dd class="text-slate-700">{{ $order->refunded_at->format('d M Y H:i') }}</dd>
                    </div>
                @endif
            </dl>

            @if ($order->status === \App\Enums\OrderStatus::Pending)
                <div class="mt-6 flex flex-wrap gap-3 pt-4 border-t border-slate-100">
                    @if ($order->snap_token && $clientKey !== '')
                        <x-button type="button" variant="gradient" id="pay-button">
                            Bayar Sekarang (Midtrans)
                        </x-button>
                    @endif
                    @if ($order->snap_redirect_url)
                        <x-button href="{{ $order->snap_redirect_url }}" variant="primary" target="_blank">
                            Buka Halaman Pembayaran
                        </x-button>
                    @endif
                </div>
            @endif
        </x-card>

        <x-card title="Log Pembayaran Gateway">
            @if ($order->payments->isEmpty())
                <p class="text-sm text-slate-500">Belum ada log pembayaran.</p>
            @else
                <div class="space-y-3">
                    @foreach ($order->payments as $payment)
                        <div class="rounded-xl border border-slate-200 p-3 text-xs space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold uppercase text-slate-700">{{ $payment->gateway }}</span>
                                <x-badge variant="secondary">{{ $payment->status->label() }}</x-badge>
                            </div>
                            @if ($payment->transaction_id)
                                <p class="font-mono text-slate-600">ID Transaksi: {{ $payment->transaction_id }}</p>
                            @endif
                            @if ($payment->payment_type)
                                <p class="text-slate-600">Metode: {{ $payment->payment_type }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>

    @if ($order->status === \App\Enums\OrderStatus::Pending && $order->snap_token && $clientKey !== '')
        <script src="{{ $snapScriptUrl }}" data-client-key="{{ $clientKey }}"></script>
        <script>
            document.getElementById('pay-button')?.addEventListener('click', function () {
                if (window.snap) {
                    window.snap.pay('{{ $order->snap_token }}', {
                        onSuccess: function () { window.location.reload(); },
                        onPending: function () { window.location.reload(); },
                        onError: function () { window.location.reload(); }
                    });
                }
            });
        </script>
    @endif
</x-layouts.app>
