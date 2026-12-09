<x-layouts.admin title="Ubah Hak Akses: {{ $permission->name }}">
    <!-- Page Header -->
    <x-page-header
        title="Ubah Hak Akses"
        description="Perbarui nama izin hak akses (permission) yang terdaftar di sistem."
    >
        <x-slot:actions>
            <x-button
                variant="secondary"
                size="sm"
                :href="route('admin.permissions.index')"
            >
                &larr; Kembali ke Daftar Hak Akses
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="max-w-xl">
        <x-card title="Ubah Izin: {{ $permission->name }}">
            <div class="mb-4">
                <x-alert variant="warning">
                    <strong>Perhatian:</strong> Mengubah nama hak akses dapat memengaruhi fungsi sistem atau logika otorisasi program yang merujuk pada nama izin lama.
                </x-alert>
            </div>

            <form method="POST" action="{{ route('admin.permissions.update', $permission) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <!-- Name Input -->
                <x-input
                    label="Nama Hak Akses (Permission Name)"
                    name="name"
                    placeholder="Contoh: manage-users"
                    :value="old('name', $permission->name)"
                    :required="true"
                    helper="Gunakan huruf kecil dan tanda hubung (-)."
                >
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                        </svg>
                    </x-slot:icon>
                </x-input>

                <!-- Guard Info (Readonly) -->
                <x-input
                    label="Guard Name"
                    name="guard_name"
                    :value="$permission->guard_name"
                    :disabled="true"
                />

                <!-- Action Buttons -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <x-button
                        type="button"
                        variant="secondary"
                        size="md"
                        :href="route('admin.permissions.index')"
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
