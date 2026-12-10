@props([
    'title' => 'Amplop Digital',
    'subtitle' => 'Doa restu Anda merupakan karunia terindah bagi kami.',
    'accounts' => [],
    'showQris' => true,
])

@php
    $items = collect($accounts);
    if ($items->isEmpty()) {
        $items = collect([
            [
                'id' => 'bank-1',
                'type' => 'bank',
                'provider' => 'Bank BCA',
                'account_number' => '1234567890',
                'account_name' => 'Rina Wijaya',
                'qris_image_url' => null,
            ],
            [
                'id' => 'ewallet-1',
                'type' => 'ewallet',
                'provider' => 'GoPay / OVO / DANA',
                'account_number' => '081234567890',
                'account_name' => 'Budi Santoso',
                'qris_image_url' => null,
            ],
            [
                'id' => 'qris-1',
                'type' => 'qris',
                'provider' => 'QRIS Undangan',
                'account_number' => 'ID102030405060',
                'account_name' => 'Rina & Budi',
                'qris_image_url' => '/images/qris-sample.webp',
            ],
        ]);
    }
@endphp

<section
    x-data="{
        copiedId: null,
        copyValue(value, id) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(value);
            }
            this.copiedId = id;
            setTimeout(() => {
                if (this.copiedId === id) this.copiedId = null;
            }, 2000);
        }
    }"
    {{ $attributes->merge(['class' => 'flex flex-col gap-4 px-5 py-8']) }}
    data-block="gift"
>
    <div class="text-center space-y-1">
        @if ($title)
            <h2 class="text-xl font-bold text-slate-900">{{ $title }}</h2>
        @endif
        @if ($subtitle)
            <p class="text-xs text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>

    <div class="mx-auto w-full max-w-md space-y-3">
        @foreach ($items as $index => $account)
            @php
                $id = (string) data_get($account, 'id', 'gift-' . $index);
                $type = (string) data_get($account, 'type', 'bank');
                $provider = (string) data_get($account, 'provider', '');
                $number = (string) data_get($account, 'account_number', '');
                $ownerName = (string) data_get($account, 'account_name', '');
                $qrisUrl = data_get($account, 'qris_image_url');
            @endphp

            @if ($type === 'qris' && !$showQris)
                @continue
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm font-bold text-slate-900">{{ $provider }}</span>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold uppercase text-slate-600">
                        {{ $type }}
                    </span>
                </div>

                @if ($type === 'qris' && $qrisUrl)
                    <div class="flex justify-center py-2">
                        <img src="{{ $qrisUrl }}" alt="QRIS {{ $ownerName }}" class="h-44 w-44 rounded-xl border border-slate-200 object-contain" loading="lazy">
                    </div>
                @endif

                <div class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2">
                    <div class="min-w-0">
                        <p class="font-mono text-sm font-bold text-slate-900 truncate">{{ $number }}</p>
                        @if ($ownerName)
                            <p class="text-xs text-slate-500 truncate">a.n. {{ $ownerName }}</p>
                        @endif
                    </div>

                    @if ($number !== '')
                        <button
                            type="button"
                            @click="copyValue('{{ $number }}', '{{ $id }}')"
                            class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                        >
                            <span x-show="copiedId !== '{{ $id }}'">Salin</span>
                            <span x-show="copiedId === '{{ $id }}'" x-cloak class="text-emerald-600">Tersalin!</span>
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</section>
