<x-layouts.admin title="Ubah Menu: {{ $menu->title }}">
    <!-- Page Header -->
    <x-page-header
        title="Ubah Konfigurasi Menu"
        description="Perbarui informasi menu, rute tautan, posisi urutan, dan izin hak akses menu."
    >
        <x-slot:actions>
            <x-button
                variant="secondary"
                size="sm"
                :href="route('admin.menus.index')"
            >
                &larr; Kembali ke Daftar Menu
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="max-w-3xl">
        <x-card title="Ubah Menu: {{ $menu->title }}">
            <form method="POST" action="{{ route('admin.menus.update', $menu) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Title -->
                    <div class="sm:col-span-2">
                        <x-input
                            label="Judul Menu (Title)"
                            name="title"
                            placeholder="Contoh: Laporan Penjualan"
                            :value="old('title', $menu->title)"
                            :required="true"
                        />
                    </div>

                    <!-- Section -->
                    <div>
                        <label for="section" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Bagian / Section Sidebar
                        </label>
                        <input
                            type="text"
                            id="section"
                            name="section"
                            list="section-list"
                            value="{{ old('section', $menu->section) }}"
                            placeholder="Pilih atau ketik nama bagian..."
                            class="w-full rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm px-3.5 py-2.5 border border-slate-200 dark:border-slate-700 hover:border-slate-300 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all duration-150"
                        />
                        <datalist id="section-list">
                            @foreach ($existingSections as $sec)
                                <option value="{{ $sec }}">
                            @endforeach
                        </datalist>
                        <p class="text-[11px] text-slate-400 mt-1">Grup heading di sidebar (contoh: Menu Utama, Manajemen Sistem).</p>
                    </div>

                    <!-- Parent Menu -->
                    <div>
                        <label for="parent_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Menu Induk (Parent Menu)
                        </label>
                        <select
                            id="parent_id"
                            name="parent_id"
                            class="w-full rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm px-3.5 py-2.5 border border-slate-200 dark:border-slate-700 hover:border-slate-300 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all duration-150"
                        >
                            <option value="">-- Tanpa Induk (Menu Utama / Root) --</option>
                            @foreach ($parentMenus as $parent)
                                <option value="{{ $parent->id }}" {{ old('parent_id', $menu->parent_id) == $parent->id ? 'selected' : '' }}>
                                    {{ $parent->title }} ({{ $parent->section ?: 'Umum' }})
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Pilih jika menu ini merupakan submenu/turunan.</p>
                    </div>

                    <!-- Route Name -->
                    <div>
                        <x-input
                            label="Nama Rute (Route Name)"
                            name="route"
                            placeholder="Contoh: admin.users.index"
                            :value="old('route', $menu->route)"
                            helper="Gunakan nama rute jika terdaftar di routes/web.php."
                        />
                    </div>

                    <!-- Manual URL -->
                    <div>
                        <x-input
                            label="Tautan URL Alternatif"
                            name="url"
                            placeholder="Contoh: /admin/laporan atau https://..."
                            :value="old('url', $menu->url)"
                            helper="Digunakan jika tidak mengisi nama rute di atas."
                        />
                    </div>
                </div>

                <!-- Permission Assignment (Exclusive) -->
                <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                    <label for="permission" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Hak Akses Izin (Permission)
                    </label>
                    <select
                        id="permission"
                        name="permission"
                        class="w-full rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm px-3.5 py-2.5 border border-slate-200 dark:border-slate-700 hover:border-slate-300 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all duration-150"
                    >
                        <option value="">-- Tanpa Izin Khusus (Dapat diakses semua pengguna terautentikasi) --</option>
                        @foreach ($availablePermissions as $perm)
                            <option value="{{ $perm->name }}" {{ old('permission', $menu->permission) === $perm->name ? 'selected' : '' }}>
                                {{ $perm->name }} ({{ str_replace(['-', '_'], ' ', $perm->name) }})
                                @if ($perm->name === $menu->permission)
                                    [Saat Ini Terpasang]
                                @endif
                            </option>
                        @endforeach
                    </select>
                    <div class="flex items-center gap-1.5 mt-1 text-[11px] text-slate-400">
                        <svg class="w-3.5 h-3.5 text-[#00B7FF] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Menampilkan izin saat ini ditambah izin yang <strong>belum pernah digunakan</strong> oleh menu lain.</span>
                    </div>
                    @if (isset($errors) && $errors->has('permission'))
                        <p class="text-xs text-[#FF8383] mt-1.5 font-medium">{{ $errors->first('permission') }}</p>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <!-- Badge -->
                    <div>
                        <x-input
                            label="Teks Badge (Opsional)"
                            name="badge"
                            placeholder="Contoh: Baru, Hot"
                            :value="old('badge', $menu->badge)"
                        />
                    </div>

                    <!-- Order -->
                    <div>
                        <x-input
                            label="Nomor Urutan (Order)"
                            name="order"
                            type="number"
                            :value="old('order', $menu->order)"
                            :required="true"
                        />
                    </div>

                    <!-- Target Link -->
                    <div>
                        <label for="target" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Target Tautan
                        </label>
                        <select
                            id="target"
                            name="target"
                            class="w-full rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm px-3.5 py-2.5 border border-slate-200 dark:border-slate-700 hover:border-slate-300 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all duration-150"
                        >
                            <option value="_self" {{ old('target', $menu->target) === '_self' ? 'selected' : '' }}>Halaman yang Sama (_self)</option>
                            <option value="_blank" {{ old('target', $menu->target) === '_blank' ? 'selected' : '' }}>Tab Baru (_blank)</option>
                        </select>
                    </div>
                </div>

                <!-- Icon SVG Code -->
                <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                    <label for="icon" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Kode Ikon SVG (Opsional)
                    </label>
                    <textarea
                        id="icon"
                        name="icon"
                        rows="3"
                        placeholder="Tempelkan tag <svg>...</svg> di sini"
                        class="w-full rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 font-mono text-xs p-3 border border-slate-200 dark:border-slate-700 hover:border-slate-300 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all duration-150"
                    >{{ old('icon', $menu->icon) }}</textarea>
                    <p class="text-[11px] text-slate-400 mt-1">Gunakan ikon SVG Heroicons atau Feather Icons dengan ukuran 20x20 atau 24x24.</p>
                </div>

                <!-- Is Active Toggle -->
                <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            {{ old('is_active', $menu->is_active ? '1' : '0') == '1' ? 'checked' : '' }}
                            class="rounded text-[#00B7FF] focus:ring-[#00B7FF]/30 border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 w-4 h-4"
                        >
                        <div>
                            <span class="text-sm font-bold text-slate-900 dark:text-white">Aktifkan Menu Ini</span>
                            <span class="text-xs text-slate-400 block">Menu akan langsung terlihat di sidebar untuk pengguna yang memiliki hak akses.</span>
                        </div>
                    </label>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <x-button
                        type="button"
                        variant="secondary"
                        size="md"
                        :href="route('admin.menus.index')"
                    >
                        Batal
                    </x-button>

                    <x-button
                        type="submit"
                        variant="gradient"
                        size="md"
                        class="font-bold shadow-md shadow-[#00B7FF]/20"
                    >
                        Simpan Perubahan &rarr;
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.admin>
