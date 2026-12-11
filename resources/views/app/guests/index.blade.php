<x-layouts.app :title="'Tamu — ' . $event->name">
    <x-page-header
        :title="'Daftar Tamu: ' . $event->name"
        subtitle="Kelola kategori tamu, data tamu, dan bagikan link undangan personal."
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <x-button href="{{ route('app.events.guests.import.index', $event) }}" variant="primary" size="sm">
                    Import CSV/XLSX
                </x-button>
                <x-button href="{{ route('app.events.guests.export.excel', $event) }}" variant="secondary" size="sm">
                    Ekspor Excel
                </x-button>
                <x-button href="{{ route('app.events.guests.export.pdf', $event) }}" variant="secondary" size="sm">
                    Ekspor PDF
                </x-button>
                <x-button href="{{ route('app.events.show', $event) }}" variant="ghost" size="sm">
                    &larr; Detail Acara
                </x-button>
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kolom Kiri: Filter & Daftar Tamu -->
        <div class="lg:col-span-2 space-y-6">
            <x-card title="Cari &amp; Filter Tamu">
                <form method="GET" action="{{ route('app.events.guests.index', $event) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                    <div class="sm:col-span-2">
                        <x-input
                            label="Pencarian"
                            name="search"
                            :value="request('search')"
                            placeholder="Nama, telepon, email, atau kode..."
                        />
                    </div>

                    <x-select
                        label="Kategori"
                        name="category_id"
                        :options="$categoryOptions"
                        :selected="request('category_id')"
                        placeholder="Semua Kategori"
                    />

                    <x-select
                        label="Status"
                        name="invite_status"
                        :options="$inviteStatuses"
                        :selected="request('invite_status')"
                        placeholder="Semua Status"
                    />

                    <div class="sm:col-span-4 flex flex-wrap justify-end gap-2">
                        @if (request()->hasAny(['search', 'category_id', 'invite_status']))
                            <x-button href="{{ route('app.events.guests.index', $event) }}" variant="ghost" size="sm">
                                Reset
                            </x-button>
                        @endif
                        <x-button type="submit" variant="primary" size="sm">
                            Terapkan Filter
                        </x-button>
                    </div>
                </form>
            </x-card>

            <x-card title="Daftar Tamu ({{ $guests->total() }})">
                @if ($guests->isEmpty())
                    <x-empty-state
                        title="Belum ada tamu"
                        description="Tambahkan tamu melalui formulir di samping untuk membuat link undangan personal."
                    />
                @else
                    <div class="space-y-4">
                        @foreach ($guests as $guest)
                            @php
                                $personalUrl = $guest->personalLink($invitationSlug);
                            @endphp
                            <div
                                x-data="{ editing: false, copied: false }"
                                class="p-4 rounded-2xl border border-slate-200 bg-white space-y-3"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-bold text-slate-900">{{ $guest->name }}</span>
                                            @if ($guest->category)
                                                <x-badge variant="info">{{ $guest->category->name }}</x-badge>
                                            @endif
                                            <x-badge variant="{{ $guest->invite_status->value === 'opened' ? 'success' : ($guest->invite_status->value === 'sent' ? 'warning' : 'secondary') }}">
                                                {{ $guest->invite_status->label() }}
                                            </x-badge>
                                        </div>
                                        <p class="text-xs text-slate-500">
                                            {{ $guest->pax }} pax
                                            @if ($guest->phone) &bull; {{ $guest->phone }} @endif
                                            @if ($guest->email) &bull; {{ $guest->email }} @endif
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <button
                                            type="button"
                                            @click="editing = !editing"
                                            class="text-xs font-semibold text-[#00B7FF] hover:underline"
                                        >
                                            Ubah
                                        </button>
                                        <a href="{{ route('app.events.guests.qr.png', [$event, $guest]) }}" class="text-xs font-semibold text-sky-600 hover:underline">
                                            QR PNG
                                        </a>
                                        <a href="{{ route('app.events.guests.qr.pdf', [$event, $guest]) }}" class="text-xs font-semibold text-emerald-600 hover:underline">
                                            QR PDF
                                        </a>
                                        <form method="POST" action="{{ route('app.events.guests.destroy', [$event, $guest]) }}" onsubmit="return confirm('Hapus tamu ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <!-- Link Personal & Tombol Salin -->
                                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                    <code class="text-xs text-slate-700 truncate grow select-all">{{ $personalUrl }}</code>
                                    <button
                                        type="button"
                                        @click="navigator.clipboard?.writeText('{{ $personalUrl }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                        class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 shrink-0 transition-colors"
                                    >
                                        <span x-show="!copied">Salin Link</span>
                                        <span x-show="copied" x-cloak class="text-emerald-600">Tersalin!</span>
                                    </button>
                                </div>

                                <!-- Form Inline Edit Tamu -->
                                <form
                                    x-show="editing"
                                    x-cloak
                                    method="POST"
                                    action="{{ route('app.events.guests.update', [$event, $guest]) }}"
                                    class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-3"
                                >
                                    @csrf
                                    @method('PUT')

                                    <x-input label="Nama Tamu" name="name" :value="$guest->name" :required="true" />
                                    <x-select label="Kategori" name="category_id" :options="$categoryOptions" :selected="$guest->category_id" placeholder="Tanpa Kategori" />
                                    <x-input label="Telepon" name="phone" :value="$guest->phone" />
                                    <x-input label="Email" name="email" type="email" :value="$guest->email" />
                                    <x-input label="Jumlah Pax" name="pax" type="number" min="1" :value="$guest->pax" :required="true" />
                                    <x-select label="Status Undangan" name="invite_status" :options="$inviteStatuses" :selected="$guest->invite_status->value" :required="true" />

                                    <div class="sm:col-span-2 flex justify-end gap-2">
                                        <x-button type="button" variant="ghost" size="sm" @click="editing = false">Batal</x-button>
                                        <x-button type="submit" variant="primary" size="sm">Simpan</x-button>
                                    </div>
                                </form>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4">
                        {{ $guests->links() }}
                    </div>
                @endif
            </x-card>
        </div>

        <!-- Kolom Kanan: Tambah Tamu & Kelola Kategori -->
        <div class="space-y-6">
            <x-card title="Tambah Tamu">
                <form method="POST" action="{{ route('app.events.guests.store', $event) }}" class="space-y-3">
                    @csrf

                    <x-input label="Nama Tamu" name="name" placeholder="Bapak Andi & Keluarga" :required="true" />
                    <x-select label="Kategori" name="category_id" :options="$categoryOptions" placeholder="Tanpa Kategori" />
                    <x-input label="Nomor Telepon / WA" name="phone" placeholder="081234567890" />
                    <x-input label="Email" name="email" type="email" placeholder="tamu@example.com" />
                    <x-input label="Jumlah Pax" name="pax" type="number" min="1" value="1" :required="true" />
                    <x-select label="Status Undangan" name="invite_status" :options="$inviteStatuses" selected="pending" />

                    <x-button type="submit" variant="gradient" class="w-full justify-center">
                        + Tambah Tamu
                    </x-button>
                </form>
            </x-card>

            <x-card title="Kategori Tamu">
                @if ($categories->isNotEmpty())
                    <ul class="space-y-2 mb-4">
                        @foreach ($categories as $category)
                            <li class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80 text-sm">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $category->color ?: '#00B7FF' }}"></span>
                                    <span class="font-medium text-slate-800 truncate">{{ $category->name }}</span>
                                    <span class="text-xs text-slate-400">({{ $category->guests_count }})</span>
                                </div>
                                <form method="POST" action="{{ route('app.events.guest-categories.destroy', [$event, $category]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <form method="POST" action="{{ route('app.events.guest-categories.store', $event) }}" class="space-y-3">
                    @csrf

                    <x-input label="Nama Kategori Baru" name="name" placeholder="VIP / Keluarga / Teman" :required="true" />
                    <x-input label="Warna Label (Hex)" name="color" type="color" value="#00B7FF" />

                    <x-button type="submit" variant="secondary" class="w-full justify-center">
                        + Tambah Kategori
                    </x-button>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.app>
