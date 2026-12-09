<x-layouts.admin title="Manajemen Peran (Roles)">
    <div x-data="{
        showDeleteModal: false,
        deleteAction: '',
        deleteName: '',
        openDeleteModal(action, name) {
            this.deleteAction = action;
            this.deleteName = name;
            this.showDeleteModal = true;
        }
    }">
        <!-- Page Header -->
        <x-page-header
            title="Peran & Hak Akses"
            description="Atur peran pengguna dan konfigurasi izin hak akses sistem secara fleksibel."
        >
            <x-slot:actions>
                <x-button
                    variant="gradient"
                    size="sm"
                    :href="route('admin.roles.create')"
                    class="font-bold shadow-md shadow-[#00B7FF]/20"
                >
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Peran Baru
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <!-- Navigation Tabs -->
        @include('admin.roles._tabs', ['active' => 'roles'])

        <!-- Roles Table Card -->
        <x-card :padding="false">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800 bg-slate-50/75 dark:bg-slate-900/50">
                            <th class="px-6 py-3.5 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Peran (Role)</th>
                            <th class="px-6 py-3.5 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Guard</th>
                            <th class="px-6 py-3.5 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Pengguna Terdaftar</th>
                            <th class="px-6 py-3.5 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Hak Akses (Permissions)</th>
                            <th class="px-6 py-3.5 text-[11px] font-bold text-slate-500 uppercase tracking-wider text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                        @foreach ($roles as $role)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition-colors">
                                <!-- Role Name Column -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2.5">
                                        @if ($role->name === 'super-admin')
                                            <div class="w-8 h-8 rounded-lg bg-[#FF8383]/15 text-[#FF8383] flex items-center justify-center font-bold">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-bold text-slate-900 dark:text-white">
                                                        Super Admin
                                                    </span>
                                                    <x-badge variant="coral" size="sm">System Core</x-badge>
                                                </div>
                                                <p class="text-[11px] text-slate-400 font-mono mt-0.5">super-admin</p>
                                            </div>
                                        @elseif ($role->name === 'admin')
                                            <div class="w-8 h-8 rounded-lg bg-[#00B7FF]/15 text-[#00B7FF] flex items-center justify-center font-bold">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <span class="font-bold text-slate-900 dark:text-white">Admin</span>
                                                <p class="text-[11px] text-slate-400 font-mono mt-0.5">admin</p>
                                            </div>
                                        @else
                                            <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 flex items-center justify-center font-bold">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <span class="font-bold text-slate-900 dark:text-white capitalize">
                                                    {{ str_replace('-', ' ', $role->name) }}
                                                </span>
                                                <p class="text-[11px] text-slate-400 font-mono mt-0.5">{{ $role->name }}</p>
                                            </div>
                                        @endif
                                    </div>
                                </td>

                                <!-- Guard Column -->
                                <td class="px-6 py-4">
                                    <span class="px-2 py-0.5 text-xs font-mono rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                                        {{ $role->guard_name }}
                                    </span>
                                </td>

                                <!-- Users Count -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-slate-800 dark:text-slate-200">{{ $role->users_count }}</span>
                                        <span class="text-xs text-slate-400">Pengguna</span>
                                    </div>
                                </td>

                                <!-- Permissions Count -->
                                <td class="px-6 py-4">
                                    @if ($role->name === 'super-admin')
                                        <x-badge variant="coral" size="sm">Semua Hak Akses (Bypass)</x-badge>
                                    @else
                                        <div class="flex items-center gap-2">
                                            <x-badge variant="primary" size="sm">
                                                {{ $role->permissions_count }} Izin Terpasang
                                            </x-badge>
                                            <a
                                                href="{{ route('admin.roles.edit', $role) }}"
                                                class="text-xs text-[#00B7FF] hover:underline font-semibold"
                                            >
                                                Atur Izin &rarr;
                                            </a>
                                        </div>
                                    @endif
                                </td>

                                <!-- Actions Column -->
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <!-- Edit Role & Permissions -->
                                        <a
                                            href="{{ route('admin.roles.edit', $role) }}"
                                            class="p-2 rounded-lg text-slate-400 hover:text-[#00B7FF] hover:bg-[#00B7FF]/10 transition-colors"
                                            title="Ubah Peran & Hak Akses"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </a>

                                        <!-- Delete Role -->
                                        @if ($role->name === 'super-admin')
                                            <button
                                                type="button"
                                                disabled
                                                class="p-2 rounded-lg text-slate-300 dark:text-slate-700 cursor-not-allowed opacity-50"
                                                title="Peran Super Admin dilindungi dan tidak dapat dihapus"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                                </svg>
                                            </button>
                                        @elseif ($role->users_count > 0)
                                            <button
                                                type="button"
                                                disabled
                                                class="p-2 rounded-lg text-slate-300 dark:text-slate-700 cursor-not-allowed opacity-50"
                                                title="Tidak dapat dihapus karena masih digunakan oleh {{ $role->users_count }} pengguna"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                @click="openDeleteModal('{{ route('admin.roles.destroy', $role) }}', '{{ addslashes($role->name) }}')"
                                                class="p-2 rounded-lg text-slate-400 hover:text-[#FF8383] hover:bg-[#FF8383]/10 transition-colors cursor-pointer"
                                                title="Hapus Peran"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <!-- Modal Konfirmasi Hapus Role -->
        <div
            x-show="showDeleteModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm transition-opacity"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
        >
            <div
                @click.away="showDeleteModal = false"
                class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 max-w-md w-full shadow-2xl relative"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
            >
                <div class="w-12 h-12 rounded-full bg-[#FF8383]/10 text-[#FF8383] flex items-center justify-center mx-auto mb-4">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>

                <h3 class="text-base font-bold text-slate-900 dark:text-white text-center">Konfirmasi Hapus Peran</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 text-center mt-2 leading-relaxed">
                    Apakah Anda yakin ingin menghapus peran <strong class="text-slate-800 dark:text-slate-200" x-text="deleteName"></strong>? Tindakan ini permanen.
                </p>

                <form :action="deleteAction" method="POST" class="mt-6 flex items-center justify-end gap-3">
                    @csrf
                    @method('DELETE')

                    <x-button type="button" variant="secondary" size="md" @click="showDeleteModal = false">
                        Batal
                    </x-button>

                    <x-button type="submit" variant="danger" size="md" class="font-bold">
                        Ya, Hapus Peran
                    </x-button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
