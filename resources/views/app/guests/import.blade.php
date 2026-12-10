<x-layouts.app :title="'Import Tamu — ' . $event->name">
    <x-page-header
        :title="'Import Tamu: ' . $event->name"
        subtitle="Unggah berkas CSV atau XLSX, periksa pratinjau error/duplikat, lalu konfirmasi untuk diproses via antrean."
    >
        <x-slot:actions>
            <x-button href="{{ route('app.events.guests.index', $event) }}" variant="secondary" size="sm">
                &larr; Daftar Tamu
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            @if ($activeImport)
                <x-card title="Detail Import: {{ $activeImport->file_name }}">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <p class="text-[11px] text-slate-500 uppercase font-semibold">Total Baris</p>
                            <p class="text-lg font-extrabold text-slate-900">{{ $activeImport->total_rows }}</p>
                        </div>
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                            <p class="text-[11px] text-emerald-700 uppercase font-semibold">Berhasil</p>
                            <p class="text-lg font-extrabold text-emerald-700">{{ $activeImport->imported_count }}</p>
                        </div>
                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200">
                            <p class="text-[11px] text-amber-700 uppercase font-semibold">Dilewati (Duplikat)</p>
                            <p class="text-lg font-extrabold text-amber-700">{{ $activeImport->skipped_count }}</p>
                        </div>
                        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200">
                            <p class="text-[11px] text-rose-700 uppercase font-semibold">Gagal</p>
                            <p class="text-lg font-extrabold text-rose-700">{{ $activeImport->failed_count }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div class="flex items-center gap-2 text-sm">
                            <span class="text-slate-500">Status:</span>
                            <x-badge variant="{{ $activeImport->status->value === 'completed' ? 'success' : ($activeImport->status->value === 'failed' ? 'danger' : 'warning') }}">
                                {{ $activeImport->status->label() }}
                            </x-badge>
                        </div>

                        @if ($activeImport->status->value === 'pending_preview')
                            <form method="POST" action="{{ route('app.events.guests.import.confirm', [$event, $activeImport]) }}">
                                @csrf
                                <x-button type="submit" variant="gradient">
                                    Konfirmasi &amp; Proses Import
                                </x-button>
                            </form>
                        @endif
                    </div>

                    @if (! empty($activeImport->preview_rows))
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                            Pratinjau Baris (Maks. 50 baris pertama)
                        </h3>
                        <div class="overflow-x-auto border border-slate-200 rounded-xl mb-5">
                            <table class="min-w-full text-xs divide-y divide-slate-200">
                                <thead class="bg-slate-50 text-slate-600">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Baris</th>
                                        <th class="px-3 py-2 text-left">Nama</th>
                                        <th class="px-3 py-2 text-left">Kategori</th>
                                        <th class="px-3 py-2 text-left">Telepon</th>
                                        <th class="px-3 py-2 text-left">Email</th>
                                        <th class="px-3 py-2 text-left">Pax</th>
                                        <th class="px-3 py-2 text-left">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach ($activeImport->preview_rows as $row)
                                        <tr>
                                            <td class="px-3 py-2 text-slate-500">{{ $row['row'] }}</td>
                                            <td class="px-3 py-2 font-medium text-slate-900">{{ $row['name'] ?: '-' }}</td>
                                            <td class="px-3 py-2 text-slate-600">{{ $row['category'] ?: '-' }}</td>
                                            <td class="px-3 py-2 text-slate-600">{{ $row['phone'] ?: '-' }}</td>
                                            <td class="px-3 py-2 text-slate-600">{{ $row['email'] ?: '-' }}</td>
                                            <td class="px-3 py-2 text-slate-600">{{ $row['pax'] }}</td>
                                            <td class="px-3 py-2">
                                                @if ($row['status'] === 'valid')
                                                    <span class="text-emerald-600 font-semibold">Valid</span>
                                                @elseif ($row['status'] === 'skipped')
                                                    <span class="text-amber-600 font-semibold">Dilewati: {{ $row['reason'] }}</span>
                                                @else
                                                    <span class="text-rose-600 font-semibold">Gagal: {{ $row['reason'] }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if (! empty($activeImport->errors))
                        <h3 class="text-xs font-bold uppercase tracking-wider text-rose-600 mb-2">
                            Daftar Baris Dilewati / Gagal ({{ count($activeImport->errors) }})
                        </h3>
                        <ul class="space-y-1.5 text-xs max-h-60 overflow-y-auto p-3 rounded-xl bg-rose-50/50 border border-rose-200/70">
                            @foreach ($activeImport->errors as $err)
                                <li class="text-slate-700">
                                    <span class="font-semibold">Baris {{ $err['row'] }} ({{ $err['name'] ?: 'Tanpa Nama' }}):</span>
                                    {{ $err['reason'] }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            @endif

            <x-card title="Riwayat Import">
                @if ($imports->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada riwayat import tamu untuk acara ini.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($imports as $item)
                            <a
                                href="{{ route('app.events.guests.import.show', [$event, $item]) }}"
                                class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition-colors"
                            >
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-900 truncate">{{ $item->file_name }}</p>
                                    <p class="text-xs text-slate-500">
                                        Total {{ $item->total_rows }} &bull; Berhasil {{ $item->imported_count }} &bull; Dilewati {{ $item->skipped_count }} &bull; Gagal {{ $item->failed_count }}
                                    </p>
                                </div>
                                <x-badge variant="{{ $item->status->value === 'completed' ? 'success' : ($item->status->value === 'failed' ? 'danger' : 'warning') }}">
                                    {{ $item->status->label() }}
                                </x-badge>
                            </a>
                        @endforeach
                    </div>

                    <div class="mt-4">
                        {{ $imports->links() }}
                    </div>
                @endif
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card title="Unggah Berkas Tamu">
                <form method="POST" action="{{ route('app.events.guests.import.upload', $event) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div class="space-y-1.5">
                        <label for="import_file" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                            File CSV / XLSX <span class="text-[#FF8383]">*</span>
                        </label>
                        <input
                            id="import_file"
                            type="file"
                            name="file"
                            accept=".csv,.xlsx,.xls"
                            required
                            class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#00B7FF]/10 file:text-[#00B7FF] hover:file:bg-[#00B7FF]/20"
                        />
                        @error('file')
                            <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 space-y-1">
                        <p class="font-semibold text-slate-800">Kolom yang didukung (baris pertama header):</p>
                        <p><code>nama</code> (atau <code>name</code>, wajib), <code>kategori</code>, <code>telepon</code>, <code>email</code>, <code>pax</code>.</p>
                    </div>

                    <x-button type="submit" variant="gradient" class="w-full justify-center">
                        Unggah &amp; Pratinjau
                    </x-button>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.app>
