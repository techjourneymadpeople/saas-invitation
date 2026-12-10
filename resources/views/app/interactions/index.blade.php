<x-layouts.app>
    <x-page-header
        title="RSVP, Ucapan & Amplop Digital"
        :description="$event->name"
        :backUrl="route('app.events.show', $event)"
    >
        <x-slot:actions>
            <x-button href="{{ route('app.events.show', $event) }}" variant="secondary" size="sm">
                Kembali ke Acara
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-8">
        {{-- Ringkasan & Daftar RSVP --}}
        <x-card>
            <x-slot:header>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-gray-900">Kehadiran (RSVP)</h2>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <x-badge variant="success">Hadir: {{ $rsvpStats['attending'] }} ({{ $rsvpStats['attending_pax'] }} pax)</x-badge>
                        <x-badge variant="warning">Ragu: {{ $rsvpStats['maybe'] }}</x-badge>
                        <x-badge variant="danger">Tidak Hadir: {{ $rsvpStats['declined'] }}</x-badge>
                        <x-badge variant="secondary">Total: {{ $rsvpStats['total'] }}</x-badge>
                    </div>
                </div>
            </x-slot:header>

            @if ($rsvps->isEmpty())
                <x-empty-state
                    title="Belum ada konfirmasi RSVP"
                    description="Konfirmasi kehadiran tamu dari undangan publik akan muncul di sini."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Nama Tamu</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Jumlah</th>
                                <th class="px-4 py-3">Sesi</th>
                                <th class="px-4 py-3">Catatan</th>
                                <th class="px-4 py-3">Waktu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @foreach ($rsvps as $rsvp)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-gray-900">
                                        {{ $rsvp->guest_name }}
                                        @if ($rsvp->guest)
                                            <span class="ml-1 text-xs text-gray-500">({{ $rsvp->guest->code }})</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @php
                                            $statusVariant = match ($rsvp->status) {
                                                \App\Enums\RsvpStatus::Attending => 'success',
                                                \App\Enums\RsvpStatus::Maybe => 'warning',
                                                \App\Enums\RsvpStatus::Declined => 'danger',
                                            };
                                        @endphp
                                        <x-badge :variant="$statusVariant">{{ $rsvp->status->label() }}</x-badge>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">{{ $rsvp->pax }}</td>
                                    <td class="px-4 py-3 text-gray-600">
                                        @php
                                            $sessionLabels = collect($rsvp->session_ids ?? [])
                                                ->map(fn ($id) => $sessions[$id] ?? null)
                                                ->filter()
                                                ->values();
                                        @endphp
                                        {{ $sessionLabels->isNotEmpty() ? $sessionLabels->join(', ') : '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ $rsvp->note ?: '-' }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-500">{{ $rsvp->created_at?->format('d M Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($rsvps->hasPages())
                    <div class="mt-4">
                        {{ $rsvps->links() }}
                    </div>
                @endif
            @endif
        </x-card>

        {{-- Moderasi Ucapan / Buku Tamu --}}
        <x-card>
            <x-slot:header>
                <h2 class="text-base font-semibold text-gray-900">Moderasi Ucapan &amp; Doa</h2>
            </x-slot:header>

            @if ($wishes->isEmpty())
                <x-empty-state
                    title="Belum ada ucapan masuk"
                    description="Ucapan dari tamu masuk dengan status menunggu dan perlu disetujui sebelum tampil di undangan."
                />
            @else
                <div class="divide-y divide-gray-200">
                    @foreach ($wishes as $wish)
                        <div class="flex flex-col gap-3 py-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-medium text-gray-900">{{ $wish->author_name }}</span>
                                    @php
                                        $wishVariant = match ($wish->status) {
                                            \App\Enums\WishStatus::Approved => 'success',
                                            \App\Enums\WishStatus::Pending => 'warning',
                                            \App\Enums\WishStatus::Rejected => 'danger',
                                        };
                                    @endphp
                                    <x-badge :variant="$wishVariant">{{ $wish->status->label() }}</x-badge>
                                    <span class="text-xs text-gray-500">{{ $wish->created_at?->format('d M Y H:i') }}</span>
                                </div>
                                <p class="text-sm text-gray-700">{{ $wish->message }}</p>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                @if ($wish->status !== \App\Enums\WishStatus::Approved)
                                    <form method="POST" action="{{ route('app.events.wishes.approve', [$event, $wish]) }}">
                                        @csrf
                                        <x-button type="submit" variant="primary" size="sm">Setujui</x-button>
                                    </form>
                                @endif

                                @if ($wish->status !== \App\Enums\WishStatus::Rejected)
                                    <form method="POST" action="{{ route('app.events.wishes.reject', [$event, $wish]) }}">
                                        @csrf
                                        <x-button type="submit" variant="secondary" size="sm">Tolak</x-button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('app.events.wishes.destroy', [$event, $wish]) }}" onsubmit="return confirm('Hapus ucapan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="danger" size="sm">Hapus</x-button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($wishes->hasPages())
                    <div class="mt-4">
                        {{ $wishes->links() }}
                    </div>
                @endif
            @endif
        </x-card>

        {{-- Rekening & Amplop Digital --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <x-card>
                <x-slot:header>
                    <h2 class="text-base font-semibold text-gray-900">Daftar Amplop Digital</h2>
                </x-slot:header>

                @if ($giftAccounts->isEmpty())
                    <x-empty-state
                        title="Belum ada rekening amplop digital"
                        description="Tambahkan rekening bank, e-wallet, atau gambar QRIS untuk ditampilkan pada undangan."
                    />
                @else
                    <div class="space-y-3">
                        @foreach ($giftAccounts as $account)
                            <div class="flex items-start justify-between gap-4 rounded-lg border border-gray-200 p-4">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <x-badge variant="secondary">{{ $account->type->label() }}</x-badge>
                                        <span class="font-semibold text-gray-900">{{ $account->provider }}</span>
                                    </div>
                                    @if ($account->account_number)
                                        <p class="font-mono text-sm text-gray-800">{{ $account->account_number }}</p>
                                    @endif
                                    <p class="text-xs text-gray-600">a.n. {{ $account->account_name }}</p>
                                    @if ($account->qris_image_url)
                                        <img src="{{ $account->qris_image_url }}" alt="QRIS {{ $account->provider }}" class="mt-2 h-24 w-24 rounded border object-contain" />
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('app.events.gift-accounts.destroy', [$event, $account]) }}" onsubmit="return confirm('Hapus rekening ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="danger" size="sm">Hapus</x-button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card>
                <x-slot:header>
                    <h2 class="text-base font-semibold text-gray-900">Tambah Rekening / QRIS</h2>
                </x-slot:header>

                <form method="POST" action="{{ route('app.events.gift-accounts.store', $event) }}" class="space-y-4" x-data="{ giftType: '{{ old('type', 'bank') }}' }">
                    @csrf

                    <x-select
                        name="type"
                        label="Tipe"
                        :options="\App\Enums\GiftAccountType::options()"
                        :value="old('type', 'bank')"
                        x-model="giftType"
                        required
                    />

                    <x-input
                        name="provider"
                        label="Nama Bank / E-Wallet / QRIS"
                        placeholder="Contoh: BCA, GoPay, QRIS"
                        :value="old('provider')"
                        required
                    />

                    <div x-show="giftType !== 'qris'">
                        <x-input
                            name="account_number"
                            label="Nomor Rekening / E-Wallet"
                            placeholder="Contoh: 1234567890"
                            :value="old('account_number')"
                        />
                    </div>

                    <x-input
                        name="account_name"
                        label="Atas Nama"
                        placeholder="Nama pemilik rekening"
                        :value="old('account_name')"
                        required
                    />

                    <div x-show="giftType === 'qris'">
                        <x-media-picker
                            name="qris_image_url"
                            label="Gambar QRIS"
                            :value="old('qris_image_url')"
                            buttonText="Pilih / Unggah QRIS"
                        />
                    </div>

                    <x-input
                        name="sort"
                        type="number"
                        label="Urutan"
                        :value="old('sort', $giftAccounts->count() + 1)"
                    />

                    <div class="pt-2">
                        <x-button type="submit" variant="primary">Simpan Amplop Digital</x-button>
                    </div>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.app>
