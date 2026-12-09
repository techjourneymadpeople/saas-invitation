<x-layouts.admin title="Daftar Pengguna">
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
            title="Daftar Pengguna"
            description="Kelola akun pengguna, peran hak akses (Role & Permission), dan status otentikasi sistem."
        >
            <x-slot:actions>
                <x-button
                    variant="gradient"
                    size="sm"
                    :href="route('admin.users.create')"
                    class="font-bold shadow-md shadow-[#00B7FF]/20"
                >
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Pengguna
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <!-- Search & Filter Card -->
        <x-card class="mb-6">
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                <!-- Search Input -->
                <div class="sm:col-span-6 lg:col-span-7">
                    <x-input
                        name="search"
                        placeholder="Cari berdasarkan nama atau alamat email..."
                        :value="request('search')"
                    >
                        <x-slot:icon>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </x-slot:icon>
                    </x-input>
                </div>

                <!-- Role Filter -->
                <div class="sm:col-span-4 lg:col-span-3">
                    <select
                        name="role"
                        onchange="this.form.submit()"
                        class="w-full rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-sm text-slate-800 dark:text-slate-200 focus:border-[#00B7FF] focus:outline-none focus:ring-2 focus:ring-[#00B7FF]/20 transition-all duration-150"
                    >
                        <option value="">Semua Peran (Role)</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->name }}" {{ request('role') === $role->name ? 'selected' : '' }}>
                                {{ ucfirst(str_replace('-', ' ', $role->name)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Actions / Reset -->
                <div class="sm:col-span-2 flex items-center gap-2">
                    <x-button type="submit" variant="primary" size="md" class="w-full justify-center">
                        Cari
                    </x-button>
                    @if (request('search') || request('role'))
                        <a
                            href="{{ route('admin.users.index') }}"
                            class="p-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors shrink-0"
                            title="Reset Filter"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                        </a>
                    @endif
                </div>
            </form>
        </x-card>

        <!-- User Table Card -->
        <x-card :padding="false">
            @if ($users->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200/80 dark:border-slate-800 bg-slate-50/75 dark:bg-slate-900/50">
                                <th class="px-6 py-3.5 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Pengguna</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Peran (Role)</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Terdaftar Pada</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold text-slate-500 uppercase tracking-wider text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                            @foreach ($users as $user)
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition-colors">
                                    <!-- User Column -->
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <x-avatar :name="$user->name" size="md" />
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-bold text-slate-900 dark:text-white">
                                                        {{ $user->name }}
                                                    </span>
                                                    @if ($user->id === $currentUser->id)
                                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-[#00B7FF]/15 text-[#00B7FF] border border-[#00B7FF]/30">
                            Saya
                                                        </span>
                                                    @endif
                                                </div>
                                                <p class="text-xs text-slate-400 mt-0.5">
                                                    {{ $user->email }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Roles Column -->
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap gap-1.5">
                                            @forelse ($user->roles as $role)
                                                @if ($role->name === 'super-admin')
                                                    <x-badge variant="coral" size="sm">Super Admin</x-badge>
                                                @elseif ($role->name === 'admin')
                                                    <x-badge variant="primary" size="sm">Admin</x-badge>
                                                @else
                                                    <x-badge variant="secondary" size="sm">{{ ucfirst($role->name) }}</x-badge>
                                                @endif
                                            @empty
                                                <span class="text-xs text-slate-400 italic">Tidak ada role</span>
                                            @endforelse
                                        </div>
                                    </td>

                                    <!-- Created Date -->
                                    <td class="px-6 py-4 text-xs text-slate-500 dark:text-slate-400">
                                        {{ $user->created_at ? format_datetime($user->created_at) : '-' }}
                                    </td>

                                    <!-- Actions Column -->
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <!-- Edit Button -->
                                            <a
                                                href="{{ route('admin.users.edit', $user) }}"
                                                class="p-2 rounded-lg text-slate-400 hover:text-[#00B7FF] hover:bg-[#00B7FF]/10 transition-colors"
                                                title="Ubah Pengguna"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </a>

                                            <!-- Delete Button -->
                                            @if ($user->id === $currentUser->id)
                                                <!-- Cannot delete self -->
                                                <button
                                                    type="button"
                                                    disabled
                                                    class="p-2 rounded-lg text-slate-300 dark:text-slate-700 cursor-not-allowed opacity-50"
                                                    title="Tidak dapat menghapus akun Anda sendiri"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                </button>
                                            @else
                                                <button
                                                    type="button"
                                                    @click="openDeleteModal('{{ route('admin.users.destroy', $user) }}', '{{ addslashes($user->name) }}')"
                                                    class="p-2 rounded-lg text-slate-400 hover:text-[#FF8383] hover:bg-[#FF8383]/10 transition-colors"
                                                    title="Hapus Pengguna"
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

                <!-- Pagination -->
                @if ($users->hasPages())
                    <div class="px-6 py-4 border-t border-slate-200/80 dark:border-slate-800">
                        {{ $users->links() }}
                    </div>
                @endif
            @else
                <div class="py-12">
                    <x-empty-state
                        title="Tidak Ada Pengguna Ditemukan"
                        description="Tidak ada data pengguna yang sesuai dengan kriteria pencarian atau filter Anda."
                    >
                        <x-slot:action>
                            @if (request('search') || request('role'))
                                <x-button variant="outline" size="sm" :href="route('admin.users.index')">
                                    Bersihkan Filter Pencarian
                                </x-button>
                            @else
                                <x-button variant="gradient" size="sm" :href="route('admin.users.create')">
                                    + Tambah Pengguna Baru
                                </x-button>
                            @endif
                        </x-slot:action>
                    </x-empty-state>
                </div>
            @endif
        </x-card>

        <!-- Modal Konfirmasi Hapus -->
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

                <h3 class="text-base font-bold text-slate-900 dark:text-white text-center">Konfirmasi Hapus Pengguna</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 text-center mt-2 leading-relaxed">
                    Apakah Anda yakin ingin menghapus pengguna <strong class="text-slate-800 dark:text-slate-200" x-text="deleteName"></strong>? Tindakan ini tidak dapat dibatalkan.
                </p>

                <form :action="deleteAction" method="POST" class="mt-6 flex items-center justify-end gap-3">
                    @csrf
                    @method('DELETE')

                    <x-button type="button" variant="secondary" size="md" @click="showDeleteModal = false">
                        Batal
                    </x-button>

                    <x-button type="submit" variant="danger" size="md" class="font-bold">
                        Ya, Hapus Pengguna
                    </x-button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
