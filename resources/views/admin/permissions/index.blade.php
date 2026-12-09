<x-layouts.admin title="Manajemen Hak Akses (Permissions)">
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
            description="Atur daftar izin hak akses (permissions) yang digunakan oleh sistem untuk otorisasi fitur."
        >
            <x-slot:actions>
                <x-button
                    variant="gradient"
                    size="sm"
                    :href="route('admin.permissions.create')"
                    class="font-bold shadow-md shadow-[#00B7FF]/20"
                >
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Hak Akses Baru
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <!-- Navigation Tabs -->
        @include('admin.roles._tabs', ['active' => 'permissions'])

        <!-- Search Bar Card -->
        <x-card class="mb-6">
            <form method="GET" action="{{ route('admin.permissions.index') }}" class="flex items-center gap-3">
                <div class="grow">
                    <x-input
                        name="search"
                        placeholder="Cari nama izin hak akses (contoh: manage-users)..."
                        :value="request('search')"
                    >
                        <x-slot:icon>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </x-slot:icon>
                    </x-input>
                </div>
                <x-button type="submit" variant="primary" size="md" class="shrink-0">
                    Cari
                </x-button>
                @if (request('search'))
                    <a
                        href="{{ route('admin.permissions.index') }}"
                        class="p-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors shrink-0"
                        title="Reset Pencarian"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </a>
                @endif
            </form>
        </x-card>

        <!-- Permissions Table Card -->
        <x-card :padding="false">
            @if ($permissions->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200/80 dark:border-slate-800 bg-slate-50/75 dark:bg-slate-900/50">
                                <th class="px-6 py-3.5 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Hak Akses (Permission)</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Guard</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Peran Terkait</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold text-slate-500 uppercase tracking-wider text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                            @foreach ($permissions as $permission)
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition-colors">
                                    <!-- Name Column -->
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-8 h-8 rounded-lg bg-[#00B7FF]/10 text-[#00B7FF] flex items-center justify-center font-bold shrink-0">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <span class="font-mono font-bold text-slate-900 dark:text-white block">
                                                    {{ $permission->name }}
                                                </span>
                                                <span class="text-xs text-slate-400 capitalize">
                                                    {{ str_replace(['-', '_'], ' ', $permission->name) }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Guard Column -->
                                    <td class="px-6 py-4">
                                        <span class="px-2 py-0.5 text-xs font-mono rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                                            {{ $permission->guard_name }}
                                        </span>
                                    </td>

                                    <!-- Roles with this Permission -->
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap gap-1">
                                            @forelse ($permission->roles as $role)
                                                @if ($role->name === 'super-admin')
                                                    <x-badge variant="coral" size="sm">Super Admin</x-badge>
                                                @elseif ($role->name === 'admin')
                                                    <x-badge variant="primary" size="sm">Admin</x-badge>
                                                @else
                                                    <x-badge variant="secondary" size="sm">{{ ucfirst($role->name) }}</x-badge>
                                                @endif
                                            @empty
                                                <span class="text-xs text-slate-400 italic">Belum terpasang ke peran apa pun</span>
                                            @endforelse
                                        </div>
                                    </td>

                                    <!-- Actions Column -->
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <!-- Edit Button -->
                                            <a
                                                href="{{ route('admin.permissions.edit', $permission) }}"
                                                class="p-2 rounded-lg text-slate-400 hover:text-[#00B7FF] hover:bg-[#00B7FF]/10 transition-colors"
                                                title="Ubah Hak Akses"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </a>

                                            <!-- Delete Button -->
                                            <button
                                                type="button"
                                                @click="openDeleteModal('{{ route('admin.permissions.destroy', $permission) }}', '{{ addslashes($permission->name) }}')"
                                                class="p-2 rounded-lg text-slate-400 hover:text-[#FF8383] hover:bg-[#FF8383]/10 transition-colors cursor-pointer"
                                                title="Hapus Hak Akses"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                @if ($permissions->hasPages())
                    <div class="px-6 py-4 border-t border-slate-200/80 dark:border-slate-800">
                        {{ $permissions->links() }}
                    </div>
                @endif
            @else
                <div class="py-12">
                    <x-empty-state
                        title="Tidak Ada Hak Akses Ditemukan"
                        description="Tidak ada izin yang sesuai dengan pencarian Anda."
                    >
                        <x-slot:action>
                            @if (request('search'))
                                <x-button variant="outline" size="sm" :href="route('admin.permissions.index')">
                                    Bersihkan Pencarian
                                </x-button>
                            @else
                                <x-button variant="gradient" size="sm" :href="route('admin.permissions.create')">
                                    + Tambah Hak Akses Baru
                                </x-button>
                            @endif
                        </x-slot:action>
                    </x-empty-state>
                </div>
            @endif
        </x-card>

        <!-- Modal Konfirmasi Hapus Permission -->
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

                <h3 class="text-base font-bold text-slate-900 dark:text-white text-center">Konfirmasi Hapus Hak Akses</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 text-center mt-2 leading-relaxed">
                    Apakah Anda yakin ingin menghapus hak akses <strong class="text-slate-800 dark:text-slate-200 font-mono" x-text="deleteName"></strong>? Hak akses ini akan dilepaskan dari seluruh peran yang menggunakannya.
                </p>

                <form :action="deleteAction" method="POST" class="mt-6 flex items-center justify-end gap-3">
                    @csrf
                    @method('DELETE')

                    <x-button type="button" variant="secondary" size="md" @click="showDeleteModal = false">
                        Batal
                    </x-button>

                    <x-button type="submit" variant="danger" size="md" class="font-bold">
                        Ya, Hapus Hak Akses
                    </x-button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
