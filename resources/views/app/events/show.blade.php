<x-layouts.app :title="$event->name">
    <x-page-header
        :title="$event->name"
        subtitle="Kelola informasi acara, daftar sesi, dan undangan digital."
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <x-button href="{{ route('app.events.invitation.customize', $event) }}" variant="gradient" size="sm">
                    Desain &amp; Isi Undangan
                </x-button>
                <x-button href="{{ route('app.events.invitation.preview', $event) }}" variant="secondary" size="sm" target="_blank">
                    Pratinjau
                </x-button>
                <x-button href="{{ route('app.events.guests.index', $event) }}" variant="primary" size="sm">
                    Kelola Tamu
                </x-button>
                <x-button href="{{ route('app.events.interactions.index', $event) }}" variant="secondary" size="sm">
                    RSVP, Ucapan &amp; Amplop
                </x-button>
                <x-button href="{{ route('app.events.checkin.index', $event) }}" variant="secondary" size="sm">
                    QR Check-In
                </x-button>
                <x-button href="{{ route('app.events.edit', $event) }}" variant="secondary" size="sm">
                    Ubah Acara
                </x-button>
                <form method="POST" action="{{ route('app.events.destroy', $event) }}" onsubmit="return confirm('Yakin ingin menghapus acara ini?')">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" variant="danger" size="sm">
                        Hapus Acara
                    </x-button>
                </form>
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kolom Kiri: Info Acara & Pengaturan Undangan Tunggal -->
        <div class="lg:col-span-2 space-y-6">
            <x-card title="Ringkasan Acara">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-xs text-slate-400 uppercase font-semibold">Jenis &amp; Status</dt>
                        <dd class="mt-1 flex items-center gap-2">
                            <x-badge variant="info">{{ $event->type->label() }}</x-badge>
                            <x-badge variant="{{ $event->status->value === 'published' ? 'success' : 'secondary' }}">{{ $event->status->label() }}</x-badge>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400 uppercase font-semibold">Slug &amp; Zona Waktu</dt>
                        <dd class="mt-1 font-mono text-xs text-slate-700">/{{ $event->slug }} &bull; {{ $event->timezone }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card title="Status Publikasi Undangan">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-semibold text-slate-800">Status Undangan:</span>
                                @if ($invitation?->is_published)
                                    <x-badge variant="success">Terbit (Publik)</x-badge>
                                @else
                                    <x-badge variant="secondary">Draft / Ditarik</x-badge>
                                @endif
                            </div>
                            @if ($invitation)
                                <p class="text-xs text-slate-500">
                                    Tautan publik:
                                    <a href="{{ url('/' . $invitation->slug) }}" target="_blank" class="font-mono text-[#00B7FF] hover:underline">
                                        {{ url('/' . $invitation->slug) }}
                                    </a>
                                </p>
                            @endif
                        </div>

                        @if ($invitation)
                            <div class="flex items-center gap-2">
                                @if ($invitation->is_published)
                                    <form method="POST" action="{{ route('app.events.invitation.unpublish', $event) }}">
                                        @csrf
                                        <x-button type="submit" variant="secondary" size="sm">
                                            Tarik Undangan (Unpublish)
                                        </x-button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('app.events.invitation.publish', $event) }}">
                                        @csrf
                                        <x-button type="submit" variant="gradient" size="sm">
                                            Terbitkan Undangan
                                        </x-button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if ($errors->has('publish'))
                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 space-y-1">
                            <p class="font-semibold">Undangan belum dapat diterbitkan:</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($errors->get('publish') as $publishErr)
                                    @foreach ((array) $publishErr as $msg)
                                        <li>{{ $msg }}</li>
                                    @endforeach
                                @endforeach
                            </ul>
                        </div>
                    @elseif (! $invitation?->is_published && ! empty($publishMissing))
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 space-y-1">
                            <p class="font-semibold">Kelengkapan sebelum terbit:</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($publishMissing as $missingItem)
                                    <li>{{ $missingItem }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($invitation)
                        <div class="pt-4 border-t border-slate-100 space-y-3" x-data="{ copiedPreview: false }">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold text-slate-800">Tautan Preview Bertoken (Draft / Klien)</p>
                                    <p class="text-[11px] text-slate-500">
                                        Bagikan tautan pratinjau sebelum undangan dipublikasikan.
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('app.events.invitation.preview-token', $event) }}" class="flex items-center gap-2">
                                    @csrf
                                    <select name="expires_in_days" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs text-slate-700 bg-white">
                                        <option value="7">Berlaku 7 Hari</option>
                                        <option value="30">Berlaku 30 Hari</option>
                                        <option value="">Tanpa Batas Waktu</option>
                                    </select>
                                    <x-button type="submit" variant="primary" size="sm">
                                        {{ $invitation->preview_token ? 'Reset Token' : 'Buat Link Preview' }}
                                    </x-button>
                                </form>
                            </div>

                            @if ($invitation->preview_token)
                                @php
                                    $previewUrl = route('public.invitation.preview', ['slug' => $invitation->slug, 'token' => $invitation->preview_token]);
                                @endphp
                                <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <a href="{{ $previewUrl }}" target="_blank" class="block truncate font-mono text-xs text-[#00B7FF] hover:underline">
                                            {{ $previewUrl }}
                                        </a>
                                        <p class="text-[11px] text-slate-500 mt-0.5">
                                            @if ($invitation->preview_expires_at)
                                                Berlaku hingga: {{ $invitation->preview_expires_at->format('d M Y H:i') }}
                                            @else
                                                Berlaku sampai token di-reset atau dicabut
                                            @endif
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button
                                            type="button"
                                            @click="navigator.clipboard?.writeText(@js($previewUrl)); copiedPreview = true; setTimeout(() => copiedPreview = false, 2000)"
                                            class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                        >
                                            <span x-show="!copiedPreview">Salin Link</span>
                                            <span x-show="copiedPreview" x-cloak class="text-emerald-600">Tersalin!</span>
                                        </button>
                                        <form method="POST" action="{{ route('app.events.invitation.preview-token.revoke', $event) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                                Cabut
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </x-card>

            <x-card title="Undangan Digital (Tema Sementara)">
                <form method="POST" action="{{ route('app.events.invitation.update', $event) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input
                            label="Judul Undangan"
                            name="title"
                            :value="$invitation?->title ?? $event->name"
                            :required="true"
                        />

                        <x-input
                            label="Slug Undangan (Unik Global)"
                            name="slug"
                            :value="$invitation?->slug ?? $event->slug"
                            :required="true"
                        />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-select
                            label="Pilihan Tema (Teks Sementara)"
                            name="theme"
                            :options="$themeOptions"
                            :selected="$invitation?->content['theme'] ?? 'classic-gold'"
                            :required="true"
                        />

                        <x-input
                            label="Nama Mempelai / Tuan Rumah"
                            name="host_names"
                            :value="$invitation?->content['host_names'] ?? ''"
                            placeholder="Rina & Budi"
                        />
                    </div>

                    <x-form.textarea
                        label="Kata Sambutan / Pembuka"
                        name="greeting"
                        :value="$invitation?->content['greeting'] ?? ''"
                        rows="3"
                        placeholder="Dengan memohon rahmat Tuhan Yang Maha Esa..."
                    />

                    <x-form.toggle
                        label="Terbitkan Undangan"
                        description="Aktifkan jika undangan siap dibagikan."
                        name="is_published"
                        :checked="$invitation?->is_published ?? false"
                    />

                    <div class="flex justify-end pt-3 border-t border-slate-100">
                        <x-button type="submit" variant="gradient">
                            Simpan Undangan
                        </x-button>
                    </div>
                </form>
            </x-card>
        </div>

        <!-- Kolom Kanan: Daftar Sesi & Tambah Sesi -->
        <div class="space-y-6">
            <x-card title="Daftar Sesi Acara">
                @if ($event->sessions->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada sesi ditambahkan.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($event->sessions as $session)
                            <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 space-y-1">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-sm font-bold text-slate-900">{{ $session->title }}</p>
                                    <form method="POST" action="{{ route('app.events.sessions.destroy', [$event, $session]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                                <p class="text-xs text-slate-600">{{ $session->starts_at->format('d M Y H:i') }}</p>
                                <p class="text-xs font-medium text-slate-700">{{ $session->venue_name }}</p>
                                @if ($session->address)
                                    <p class="text-xs text-slate-500">{{ $session->address }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card title="Tambah Sesi Baru">
                <form method="POST" action="{{ route('app.events.sessions.store', $event) }}" class="space-y-3">
                    @csrf

                    <x-input label="Judul Sesi" name="title" placeholder="Akad Nikah / Resepsi" :required="true" />
                    <x-input label="Waktu Mulai" name="starts_at" type="datetime-local" :required="true" />
                    <x-input label="Nama Lokasi / Gedung" name="venue_name" placeholder="Masjid Agung / Hotel X" :required="true" />
                    <x-form.textarea label="Alamat Lengkap" name="address" rows="2" />

                    <div class="grid grid-cols-2 gap-2">
                        <x-input label="Latitude" name="lat" type="number" step="0.0000001" placeholder="-6.200000" />
                        <x-input label="Longitude" name="lng" type="number" step="0.0000001" placeholder="106.816666" />
                    </div>

                    <x-input label="Link Livestream" name="livestream_url" type="url" placeholder="https://youtube.com/..." />
                    <x-input label="Urutan" name="sort" type="number" value="1" />

                    <x-button type="submit" variant="primary" class="w-full justify-center">
                        + Tambah Sesi
                    </x-button>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.app>
