<x-layouts.app :title="'Kustomisasi Undangan — ' . $event->name">
    <x-page-header
        :title="'Desain & Data Undangan: ' . $event->name"
        subtitle="Pilih template, isi data undangan sesuai kolom template, atur musik latar, lalu pratinjau."
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <x-button href="{{ route('app.events.invitation.preview', $event) }}" variant="primary" size="sm" target="_blank">
                    Pratinjau Data Asli
                </x-button>
                <x-button href="{{ route('app.events.show', $event) }}" variant="secondary" size="sm">
                    &larr; Detail Acara
                </x-button>
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kolom Kiri: Pilih Template & Form Otomatis dari Fields -->
        <div class="lg:col-span-2 space-y-6">
            <x-card title="1. Pilih Template">
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    Pemilihan template sedang dinonaktifkan sementara karena sistem template sedang diperbarui. Anda tetap dapat mengatur galeri foto pre-wedding dan musik latar di bawah ini.
                </div>
            </x-card>

            <x-card title="2. Isi Data Undangan &amp; Musik Latar">
                @if (! $invitation)
                    <p class="text-sm text-slate-500">Data undangan belum tersedia untuk acara ini.</p>
                @else
                    <form method="POST" action="{{ route('app.events.invitation.content', $event) }}" class="space-y-4">
                        @csrf
                        @method('PUT')

                        @if (! empty($fields))
                            <div class="grid grid-cols-1 gap-4">
                                @foreach ($fields as $field)
                                    @php
                                        $key = $field['key'];
                                        $label = $field['label'] ?? $key;
                                        $type = $field['type'] ?? 'text';
                                        $required = (bool) ($field['required'] ?? false);
                                        $inputName = 'fields[' . str_replace('.', '][', $key) . ']';
                                        $dotKey = 'fields.' . $key;
                                        $currentVal = old($dotKey, data_get($invitation->content ?? [], $key, $field['default'] ?? ''));
                                        $errorMsg = $errors->first($dotKey);
                                    @endphp

                                    @if ($type === 'textarea')
                                        <x-form.textarea
                                            :label="$label"
                                            :name="$inputName"
                                            :value="$currentVal"
                                            :required="$required"
                                            :error="$errorMsg"
                                            rows="3"
                                        />
                                    @elseif ($type === 'image')
                                        <x-media-picker
                                            :label="$label"
                                            :name="$inputName"
                                            :value="$currentVal"
                                            :required="$required"
                                        />
                                        @if ($errorMsg)
                                            <p class="text-xs text-rose-600 font-medium">{{ $errorMsg }}</p>
                                        @endif
                                    @elseif ($type === 'datetime')
                                        <x-input
                                            :label="$label"
                                            :name="$inputName"
                                            type="datetime-local"
                                            :value="$currentVal"
                                            :required="$required"
                                            :error="$errorMsg"
                                        />
                                    @elseif ($type === 'url')
                                        <x-input
                                            :label="$label"
                                            :name="$inputName"
                                            type="url"
                                            placeholder="https://..."
                                            :value="$currentVal"
                                            :required="$required"
                                            :error="$errorMsg"
                                        />
                                    @else
                                        <x-input
                                            :label="$label"
                                            :name="$inputName"
                                            type="text"
                                            :value="$currentVal"
                                            :required="$required"
                                            :error="$errorMsg"
                                        />
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        <div
                            x-data="{
                                photos: @js(old('gallery_images', data_get($invitation->content ?? [], 'gallery', []))),
                                addPhoto() {
                                    this.photos.push({ url: '', caption: '' });
                                },
                                removePhoto(idx) {
                                    this.photos.splice(idx, 1);
                                }
                            }"
                            class="pt-4 border-t border-slate-100 space-y-3"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Galeri Foto Pre-Wedding</h3>
                                    <p class="text-[11px] text-slate-500">Tambahkan banyak foto untuk ditampilkan pada blok galeri undangan.</p>
                                </div>
                                <button type="button" @click="addPhoto()" class="px-3 py-1.5 rounded-lg bg-sky-50 text-[#00B7FF] text-xs font-bold hover:bg-sky-100">
                                    + Tambah Foto
                                </button>
                            </div>

                            <x-select
                                label="Tata Letak Galeri"
                                name="gallery_layout"
                                :options="['masonry' => 'Masonry (Kolase)', 'carousel' => 'Carousel (Geser)', 'polaroid' => 'Polaroid']"
                                :selected="old('gallery_layout', data_get($invitation->content ?? [], 'gallery_layout', 'masonry'))"
                            />

                            <div class="space-y-2">
                                <template x-for="(photo, idx) in photos" :key="idx">
                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center p-2.5 rounded-xl border border-slate-200 bg-slate-50/70">
                                        <div class="sm:col-span-7">
                                            <input
                                                type="text"
                                                :name="'gallery_images[' + idx + '][url]'"
                                                x-model="photo.url"
                                                placeholder="URL Foto (https://... atau /storage/...)"
                                                class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                            >
                                        </div>
                                        <div class="sm:col-span-4">
                                            <input
                                                type="text"
                                                :name="'gallery_images[' + idx + '][caption]'"
                                                x-model="photo.caption"
                                                placeholder="Keterangan singkat (opsional)"
                                                class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700"
                                            >
                                        </div>
                                        <div class="sm:col-span-1 flex justify-end">
                                            <button type="button" @click="removePhoto(idx)" class="px-2 py-1 text-xs font-bold text-rose-600 hover:bg-rose-50 rounded-lg">&times;</button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-100 space-y-3">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Musik Latar</h3>
                            @php
                                $trackOptions = $musicTracks->mapWithKeys(function ($track) {
                                    $origin = $track->tenant_id === null ? 'Pustaka Platform' : 'Unggahan Saya';
                                    return [$track->id => "{$track->title} ({$origin})"];
                                })->all();
                                $selectedTrackId = data_get($invitation->content ?? [], 'music.track_id');
                            @endphp

                            <x-select
                                label="Pilih Musik dari Pustaka atau Unggahan"
                                name="music_track_id"
                                :options="$trackOptions"
                                :selected="$selectedTrackId"
                                placeholder="Tanpa Musik Latar"
                            />

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <x-form.toggle
                                    label="Putar Otomatis"
                                    name="music_autoplay"
                                    :checked="data_get($invitation->content ?? [], 'music.autoplay', true)"
                                />
                                <x-form.toggle
                                    label="Ulangi (Loop)"
                                    name="music_loop"
                                    :checked="data_get($invitation->content ?? [], 'music.loop', true)"
                                />
                            </div>
                        </div>

                        <div class="flex justify-end pt-4 border-t border-slate-100">
                            <x-button type="submit" variant="gradient">
                                Simpan Data Undangan
                            </x-button>
                        </div>
                    </form>
                @endif
            </x-card>
        </div>

        <!-- Kolom Kanan: Publikasi & Unggah Musik Sendiri -->
        <div class="space-y-6">
            <x-card title="Publikasi Undangan">
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status</span>
                        @if ($invitation?->is_published)
                            <x-badge variant="success">Terbit</x-badge>
                        @else
                            <x-badge variant="secondary">Draft / Ditarik</x-badge>
                        @endif
                    </div>

                    @if ($errors->has('publish'))
                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 space-y-1">
                            @foreach ($errors->get('publish') as $publishErr)
                                @foreach ((array) $publishErr as $msg)
                                    <p>{{ $msg }}</p>
                                @endforeach
                            @endforeach
                        </div>
                    @elseif (! $invitation?->is_published && ! empty($publishMissing))
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 space-y-1">
                            <p class="font-semibold">Lengkapi sebelum terbit:</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($publishMissing as $missingItem)
                                    <li>{{ $missingItem }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($invitation)
                        @if ($invitation->is_published)
                            <div class="text-xs text-slate-600 break-all">
                                URL Publik:
                                <a href="{{ url('/' . $invitation->slug) }}" target="_blank" class="font-mono text-[#00B7FF] hover:underline">
                                    {{ url('/' . $invitation->slug) }}
                                </a>
                            </div>
                            <form method="POST" action="{{ route('app.events.invitation.unpublish', $event) }}">
                                @csrf
                                <x-button type="submit" variant="secondary" class="w-full justify-center">
                                    Tarik Undangan (Unpublish)
                                </x-button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('app.events.invitation.publish', $event) }}" class="space-y-3">
                                @csrf
                                <x-input
                                    label="Slug Undangan Publik"
                                    name="slug"
                                    :value="old('slug', $invitation->slug)"
                                    :required="true"
                                />
                                <x-button type="submit" variant="gradient" class="w-full justify-center">
                                    Terbitkan Undangan
                                </x-button>
                            </form>
                        @endif
                    @endif
                </div>
            </x-card>

            <x-card title="Unggah Musik Latar">
                <form method="POST" action="{{ route('app.events.invitation.music', $event) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <x-input label="Judul Lagu" name="title" placeholder="Instrumen Akustik" :required="true" />
                    <x-input label="Artis / Pencipta (Opsional)" name="artist" placeholder="Nama Artis" />

                    <div class="space-y-1.5">
                        <label for="audio_file" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Berkas Audio (MP3/WAV/M4A/OGG) <span class="text-[#FF8383]">*</span>
                        </label>
                        <input
                            id="audio_file"
                            type="file"
                            name="audio_file"
                            accept=".mp3,.wav,.m4a,.aac,.ogg"
                            required
                            class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#00B7FF]/10 file:text-[#00B7FF] hover:file:bg-[#00B7FF]/20"
                        />
                        @error('audio_file')
                            <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-button type="submit" variant="secondary" class="w-full justify-center">
                        Unggah &amp; Gunakan Musik
                    </x-button>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.app>
