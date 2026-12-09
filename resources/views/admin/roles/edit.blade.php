<x-layouts.admin title="Ubah Peran: {{ $role->name }}">
    <!-- Page Header -->
    <x-page-header
        title="Ubah Peran & Hak Akses"
        description="Sesuaikan nama peran dan tetapkan hak akses (permissions) yang terhubung pada peran ini."
    >
        <x-slot:actions>
            <x-button
                variant="secondary"
                size="sm"
                :href="route('admin.roles.index')"
            >
                &larr; Kembali ke Daftar Peran
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="max-w-4xl">
        <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="space-y-6" x-data="{
            toggleAll(state) {
                const checkboxes = document.querySelectorAll('input[type=checkbox][name=\'permissions[]\']');
                checkboxes.forEach(cb => cb.checked = state);
            },
            toggleGroup(groupClass, state) {
                const checkboxes = document.querySelectorAll('.' + groupClass);
                checkboxes.forEach(cb => cb.checked = state);
            }
        }">
            @csrf
            @method('PUT')

            <!-- Basic Role Info Card -->
            <x-card title="Informasi Peran">
                <div class="max-w-md">
                    @if ($role->name === 'super-admin')
                        <div class="mb-3">
                            <x-alert variant="coral">
                                <strong>Peran Sistem Terproteksi:</strong> Nama peran <code>super-admin</code> tidak dapat diubah karena merupakan peran inti autentikasi sistem.
                            </x-alert>
                        </div>
                        <x-input
                            label="Nama Peran (Role Name)"
                            name="name"
                            :value="$role->name"
                            :required="true"
                            :disabled="true"
                        />
                        <input type="hidden" name="name" value="{{ $role->name }}">
                    @else
                        <x-input
                            label="Nama Peran (Role Name)"
                            name="name"
                            placeholder="Contoh: editor, content-creator"
                            :value="old('name', $role->name)"
                            :required="true"
                            helper="Nama peran akan otomatis disesuaikan menjadi format slug."
                        />
                    @endif
                </div>
            </x-card>

            <!-- Permissions Assignment Card -->
            <x-card title="Tetapkan Hak Akses (Assign Permissions)">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-5 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Centang izin yang diizinkan untuk peran <strong>{{ $role->name }}</strong>.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <x-button type="button" variant="outline" size="sm" @click="toggleAll(true)">
                            Pilih Semua
                        </x-button>
                        <x-button type="button" variant="ghost" size="sm" @click="toggleAll(false)">
                            Hapus Semua
                        </x-button>
                    </div>
                </div>

                <!-- Grouped Permissions List -->
                <div class="space-y-6">
                    @foreach ($groupedPermissions as $groupName => $permissions)
                        @php
                            $groupSlug = 'group_' . Str::slug($groupName);
                        @endphp
                        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 p-4 bg-slate-50/40 dark:bg-slate-900/40">
                            <!-- Group Header -->
                            <div class="flex items-center justify-between pb-3 border-b border-slate-200/60 dark:border-slate-800/80 mb-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#00B7FF]"></span>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white">
                                        {{ $groupName }}
                                    </h4>
                                    <span class="text-[11px] px-1.5 py-0.5 rounded bg-slate-200/60 dark:bg-slate-800 text-slate-600 dark:text-slate-400 font-semibold">
                                        {{ $permissions->count() }} Izin
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 text-xs">
                                    <button
                                        type="button"
                                        @click="toggleGroup('{{ $groupSlug }}', true)"
                                        class="text-[#00B7FF] hover:underline font-semibold"
                                    >
                                        Semua
                                    </button>
                                    <span class="text-slate-300 dark:text-slate-700">&bull;</span>
                                    <button
                                        type="button"
                                        @click="toggleGroup('{{ $groupSlug }}', false)"
                                        class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                                    >
                                        Batal
                                    </button>
                                </div>
                            </div>

                            <!-- Permissions Checkboxes Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                @foreach ($permissions as $permission)
                                    <label class="flex items-start p-2.5 rounded-xl border border-transparent hover:border-slate-200 dark:hover:border-slate-800 hover:bg-white dark:hover:bg-slate-900 cursor-pointer transition-all duration-150">
                                        <input
                                            type="checkbox"
                                            name="permissions[]"
                                            value="{{ $permission->name }}"
                                            class="{{ $groupSlug }} rounded text-[#00B7FF] focus:ring-[#00B7FF]/30 border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 mt-0.5"
                                            {{ in_array($permission->name, old('permissions', $rolePermissions)) ? 'checked' : '' }}
                                        >
                                        <span class="ml-2.5 block text-xs">
                                            <span class="font-mono font-bold text-slate-800 dark:text-slate-200 block">
                                                {{ $permission->name }}
                                            </span>
                                            <span class="text-[10px] text-slate-400 capitalize block">
                                                {{ str_replace(['-', '_'], ' ', $permission->name) }}
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Submit Button -->
                <div class="flex items-center justify-end gap-3 pt-6 mt-6 border-t border-slate-100 dark:border-slate-800">
                    <x-button type="button" variant="secondary" size="md" :href="route('admin.roles.index')">
                        Batal
                    </x-button>
                    <x-button type="submit" variant="gradient" size="md" class="font-bold shadow-md shadow-[#00B7FF]/20">
                        Simpan Perubahan &rarr;
                    </x-button>
                </div>
            </x-card>
        </form>
    </div>
</x-layouts.admin>
