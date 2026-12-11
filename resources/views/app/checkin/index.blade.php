<x-layouts.app>
    <x-page-header
        :title="'QR Check-In — ' . $event->name"
        description="Pemindai tamu per sesi dengan dukungan mode offline (PWA) dan dasbor kehadiran."
        :backUrl="route('app.events.show', $event)"
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <x-button href="{{ route('app.events.checkin.export', $event) }}" variant="primary" size="sm">
                    Ekspor Excel Kehadiran
                </x-button>
                <x-button href="{{ route('app.events.show', $event) }}" variant="secondary" size="sm">
                    Kembali ke Acara
                </x-button>
            </div>
        </x-slot:actions>
    </x-page-header>

    @vite(['resources/js/checkin-scanner.js'])

    <div
        x-data="createCheckinScanner({
            eventId: {{ $event->id }},
            defaultSessionId: {{ $sessions->first()?->id ?? 'null' }},
            csrfToken: '{{ csrf_token() }}',
            initialDashboard: {{ Js::from($dashboard) }},
            urls: {
                roster: '{{ route('app.events.checkin.roster', $event) }}',
                search: '{{ route('app.events.checkin.search', $event) }}',
                scan: '{{ route('app.events.checkin.scan', $event) }}',
                sync: '{{ route('app.events.checkin.sync', $event) }}',
                dashboard: '{{ route('app.events.checkin.dashboard', $event) }}',
                cancelTemplate: '{{ route('app.events.checkin.cancel', [$event, '__ID__']) }}',
            }
        })"
        x-init="init()"
        class="space-y-6"
    >
        {{-- Status Koneksi & Pemilih Sesi --}}
        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                        :class="online ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                    >
                        <span class="h-2 w-2 rounded-full" :class="online ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                        <span x-text="online ? 'Online' : 'Offline (Antrean Lokal Aktif)'"></span>
                    </span>
                    <span class="text-xs text-slate-500">
                        Roster Lokal: <strong x-text="rosterCount"></strong> tamu
                    </span>
                    <template x-if="pendingQueueCount > 0">
                        <button
                            type="button"
                            @click="syncPending()"
                            class="rounded-full bg-sky-100 px-3 py-1 text-xs font-semibold text-sky-800 hover:bg-sky-200"
                        >
                            Sinkronkan (<span x-text="pendingQueueCount"></span>)
                        </button>
                    </template>
                </div>

                <div class="w-full sm:w-64">
                    <label for="session_select" class="sr-only">Pilih Sesi</label>
                    <select
                        id="session_select"
                        x-model="selectedSessionId"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-800"
                    >
                        @foreach ($sessions as $session)
                            <option value="{{ $session->id }}">{{ $session->title }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </x-card>

        {{-- Hasil Pemindaian Besar & Jelas (Hijau / Kuning / Merah) --}}
        <template x-if="banner">
            <div
                class="rounded-2xl border-2 p-5 shadow-sm transition"
                :class="{
                    'border-emerald-500 bg-emerald-50 text-emerald-950': banner.color === 'green',
                    'border-amber-500 bg-amber-50 text-amber-950': banner.color === 'yellow',
                    'border-rose-500 bg-rose-50 text-rose-950': banner.color === 'red',
                }"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="space-y-1">
                        <p class="text-lg font-extrabold tracking-tight" x-text="banner.title"></p>
                        <p class="text-sm font-medium" x-text="banner.message"></p>
                        <template x-if="banner.guest">
                            <div class="mt-3 pt-2 border-t border-black/10 text-sm">
                                <p class="font-bold text-base" x-text="banner.guest.name"></p>
                                <p>
                                    Kategori: <span class="font-semibold" x-text="banner.guest.category"></span>
                                    &bull;
                                    <span class="font-semibold" x-text="banner.guest.pax"></span> Pax
                                </p>
                            </div>
                        </template>
                    </div>
                    <button type="button" @click="banner = null" class="text-xs font-bold opacity-70 hover:opacity-100">
                        Tutup
                    </button>
                </div>
            </div>
        </template>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Pemindai Kamera & Pencarian Manual --}}
            <div class="space-y-6">
                <x-card title="Pemindai Kamera QR">
                    <div class="space-y-4">
                        <div id="qr-reader" class="w-full overflow-hidden rounded-xl bg-slate-900/5 min-h-[220px]"></div>
                        <x-button type="button" @click="toggleCamera()" variant="gradient" class="w-full justify-center">
                            <span x-text="scanning ? 'Hentikan Kamera' : 'Mulai Pindai Kamera'"></span>
                        </x-button>
                    </div>
                </x-card>

                <x-card title="Check-In Manual (Nama / Telepon)">
                    <div class="space-y-3">
                        <input
                            type="text"
                            x-model="searchQuery"
                            @input.debounce.300ms="searchGuests()"
                            placeholder="Ketik minimal 2 huruf nama atau nomor telepon..."
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />

                        <div class="divide-y divide-slate-100">
                            <template x-for="guest in searchResults" :key="guest.id">
                                <div class="flex items-center justify-between gap-3 py-2.5">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900" x-text="guest.name"></p>
                                        <p class="text-xs text-slate-500">
                                            <span x-text="guest.category"></span> &bull; <span x-text="guest.pax"></span> Pax
                                        </p>
                                    </div>
                                    <x-button type="button" size="sm" variant="primary" @click="manualCheckIn(guest)">
                                        Check-In
                                    </x-button>
                                </div>
                            </template>
                        </div>
                    </div>
                </x-card>
            </div>

            {{-- Dasbor Kehadiran (Polling 10s) & 10 Check-In Terakhir --}}
            <div class="space-y-6">
                <x-card title="Statistik Kehadiran Sesi (Live Polling 10 Detik)">
                    <template x-if="activeSessionStats()">
                        <div class="grid grid-cols-2 gap-4 text-center">
                            <div class="rounded-xl bg-slate-50 p-4 border border-slate-200">
                                <p class="text-xs font-semibold uppercase text-slate-500">Tamu Hadir / Diundang</p>
                                <p class="mt-1 text-2xl font-extrabold text-slate-900">
                                    <span x-text="activeSessionStats().present_guests"></span>
                                    <span class="text-sm font-normal text-slate-500">/ <span x-text="activeSessionStats().invited_guests"></span></span>
                                </p>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-4 border border-slate-200">
                                <p class="text-xs font-semibold uppercase text-slate-500">Pax Hadir / Total Pax</p>
                                <p class="mt-1 text-2xl font-extrabold text-emerald-700">
                                    <span x-text="activeSessionStats().present_pax"></span>
                                    <span class="text-sm font-normal text-slate-500">/ <span x-text="activeSessionStats().invited_pax"></span></span>
                                </p>
                            </div>
                        </div>
                    </template>
                </x-card>

                <x-card title="10 Check-In Terakhir">
                    <div class="divide-y divide-slate-100">
                        <template x-for="item in (dashboard.recent || [])" :key="item.id">
                            <div class="flex items-center justify-between gap-3 py-2.5 text-sm">
                                <div>
                                    <p class="font-semibold text-slate-900" x-text="item.guest_name"></p>
                                    <p class="text-xs text-slate-500">
                                        <span x-text="item.session_title"></span> &bull;
                                        <span x-text="item.category"></span> &bull;
                                        <span x-text="item.pax_in"></span> Pax &bull;
                                        <span x-text="item.checked_at_formatted"></span>
                                    </p>
                                </div>
                                <template x-if="item.can_cancel">
                                    <button
                                        type="button"
                                        @click="cancelCheckIn(item.id)"
                                        class="text-xs font-semibold text-rose-600 hover:underline shrink-0"
                                    >
                                        Batalkan
                                    </button>
                                </template>
                            </div>
                        </template>
                        <template x-if="!(dashboard.recent || []).length">
                            <p class="text-sm text-slate-500 py-3">Belum ada tamu yang check-in.</p>
                        </template>
                    </div>
                </x-card>

                @if ($canManageOperators)
                    <x-card title="Penugasan Operator Acara">
                        <form method="POST" action="{{ route('app.events.checkin.operators.assign', $event) }}" class="flex gap-2 mb-4">
                            @csrf
                            <select name="user_id" class="flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm" required>
                                <option value="">Pilih anggota tenant...</option>
                                @foreach ($tenantOperators as $member)
                                    <option value="{{ $member->id }}">{{ $member->name }} ({{ $member->email }})</option>
                                @endforeach
                            </select>
                            <x-button type="submit" variant="primary" size="sm">Tugaskan</x-button>
                        </form>

                        <div class="space-y-2">
                            @forelse ($event->operators as $operator)
                                <div class="flex items-center justify-between text-xs border border-slate-200 rounded-lg px-3 py-2">
                                    <span class="font-medium text-slate-800">{{ $operator->name }} ({{ $operator->email }})</span>
                                    <form method="POST" action="{{ route('app.events.checkin.operators.remove', [$event, $operator]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 font-semibold hover:underline">Hapus</button>
                                    </form>
                                </div>
                            @empty
                                <p class="text-xs text-slate-500">Belum ada operator khusus yang ditugaskan.</p>
                            @endforelse
                        </div>
                    </x-card>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
