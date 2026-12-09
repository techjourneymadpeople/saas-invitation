<x-layouts.admin title="Manajemen Menu">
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
            title="Manajemen Menu"
            description="Atur susunan menu sidebar, pengelompokan bagian (section), hierarki submenu, dan hak akses izin untuk setiap menu."
        >
            <x-slot:actions>
                <x-button
                    variant="gradient"
                    size="sm"
                    :href="route('admin.menus.create')"
                    class="font-bold shadow-md shadow-[#00B7FF]/20"
                >
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Menu Baru
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <!-- Menu List Grouped by Section -->
        <div class="space-y-6">
            @foreach ($groupedMenus as $sectionName => $menus)
                <x-card :padding="false">
                    <!-- Section Title Bar -->
                    <div class="px-6 py-3.5 bg-slate-50/80 dark:bg-slate-900/60 border-b border-slate-200/80 dark:border-slate-800 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-gradient-to-r from-[#00B7FF] to-[#FF8383]"></span>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                                Bagian: {{ $sectionName }}
                            </h3>
                        </div>
                        <span class="text-xs font-semibold text-slate-400">
                            {{ $menus->count() }} Menu Utama
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-slate-200/60 dark:border-slate-800/80 bg-white dark:bg-slate-900/40 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                    <th class="px-6 py-3">Menu & Ikon</th>
                                    <th class="px-6 py-3">Tautan / Route</th>
                                    <th class="px-6 py-3">Hak Akses (Permission)</th>
                                    <th class="px-4 py-3 text-center">Urutan</th>
                                    <th class="px-4 py-3 text-center">Status</th>
                                    <th class="px-6 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/60 dark:divide-slate-800">
                                @foreach ($menus as $menu)
                                    <!-- Parent Menu Row -->
                                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                                        <!-- Title & Icon -->
                                        <td class="px-6 py-3.5">
                                            <div class="flex items-center gap-3">
                                                <div class="w-8 h-8 rounded-lg bg-[#00B7FF]/10 text-[#00B7FF] flex items-center justify-center shrink-0">
                                                    @if ($menu->icon)
                                                        <span class="w-4 h-4">{!! $menu->icon !!}</span>
                                                    @else
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                                                        </svg>
                                                    @endif
                                                </div>
                                                <div>
                                                    <div class="flex items-center gap-2">
                                                        <span class="font-bold text-slate-900 dark:text-white">
                                                            {{ $menu->title }}
                                                        </span>
                                                        @if ($menu->badge)
                                                            <span class="px-1.5 py-0.5 text-[9px] font-bold rounded-full bg-[#FF8383]/15 text-[#FF8383]">
                                                                {{ $menu->badge }}
                                                            </span>
                                                        @endif
                                                        @if ($menu->children->isNotEmpty())
                                                            <span class="px-1.5 py-0.5 text-[9px] font-semibold rounded bg-slate-100 dark:bg-slate-800 text-slate-500">
                                                                {{ $menu->children->count() }} Submenu
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Target / Route -->
                                        <td class="px-6 py-3.5 text-xs">
                                            @if ($menu->route)
                                                <span class="font-mono text-slate-700 dark:text-slate-300 block">
                                                    {{ $menu->route }}
                                                </span>
                                            @elseif ($menu->url)
                                                <span class="font-mono text-slate-500 dark:text-slate-400 block">
                                                    {{ $menu->url }}
                                                </span>
                                            @else
                                                <span class="text-slate-400 italic">Menu Induk (Dropdown)</span>
                                            @endif
                                        </td>

                                        <!-- Permission -->
                                        <td class="px-6 py-3.5">
                                            @if ($menu->permission)
                                                <x-badge variant="primary" size="sm">
                                                    {{ $menu->permission }}
                                                </x-badge>
                                            @else
                                                <span class="text-xs text-slate-400 italic">
                                                    Publik (Semua User Login)
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Order -->
                                        <td class="px-4 py-3.5 text-center font-mono font-bold text-xs text-slate-600 dark:text-slate-400">
                                            {{ $menu->order }}
                                        </td>

                                        <!-- Status -->
                                        <td class="px-4 py-3.5 text-center">
                                            @if ($menu->is_active)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-500">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                                    Aktif
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-500/10 text-slate-400">
                                                    Non-Aktif
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Actions -->
                                        <td class="px-6 py-3.5 text-right">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <a
                                                    href="{{ route('admin.menus.edit', $menu) }}"
                                                    class="p-2 rounded-lg text-slate-400 hover:text-[#00B7FF] hover:bg-[#00B7FF]/10 transition-colors"
                                                    title="Ubah Menu"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                </a>

                                                <button
                                                    type="button"
                                                    @click="openDeleteModal('{{ route('admin.menus.destroy', $menu) }}', '{{ addslashes($menu->title) }}')"
                                                    class="p-2 rounded-lg text-slate-400 hover:text-[#FF8383] hover:bg-[#FF8383]/10 transition-colors cursor-pointer"
                                                    title="Hapus Menu"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Children / Submenus Rows -->
                                    @foreach ($menu->children as $child)
                                        <tr class="bg-slate-50/30 dark:bg-slate-900/30 hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                                            <!-- Title with indentation indicator -->
                                            <td class="px-6 py-2.5 pl-14">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-slate-300 dark:text-slate-600 font-mono">&boxur;&HorizontalLine;</span>
                                                    <span class="font-medium text-slate-800 dark:text-slate-200">
                                                        {{ $child->title }}
                                                    </span>
                                                    @if ($child->badge)
                                                        <span class="px-1.5 py-0.5 text-[9px] font-bold rounded-full bg-[#FF8383]/15 text-[#FF8383]">
                                                            {{ $child->badge }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </td>

                                            <!-- Target -->
                                            <td class="px-6 py-2.5 text-xs font-mono text-slate-500 dark:text-slate-400">
                                                {{ $child->route ?: $child->url }}
                                            </td>

                                            <!-- Permission -->
                                            <td class="px-6 py-2.5">
                                                @if ($child->permission)
                                                    <x-badge variant="secondary" size="sm">
                                                        {{ $child->permission }}
                                                    </x-badge>
                                                @else
                                                    <span class="text-xs text-slate-400 italic">Publik</span>
                                                @endif
                                            </td>

                                            <!-- Order -->
                                            <td class="px-4 py-2.5 text-center font-mono text-xs text-slate-500">
                                                {{ $child->order }}
                                            </td>

                                            <!-- Status -->
                                            <td class="px-4 py-2.5 text-center">
                                                @if ($child->is_active)
                                                    <span class="text-[10px] font-semibold text-emerald-500">Aktif</span>
                                                @else
                                                    <span class="text-[10px] font-semibold text-slate-400">Non-Aktif</span>
                                                @endif
                                            </td>

                                            <!-- Actions -->
                                            <td class="px-6 py-2.5 text-right">
                                                <div class="flex items-center justify-end gap-1">
                                                    <a
                                                        href="{{ route('admin.menus.edit', $child) }}"
                                                        class="p-1.5 rounded-lg text-slate-400 hover:text-[#00B7FF] transition-colors"
                                                        title="Ubah Submenu"
                                                    >
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                        </svg>
                                                    </a>

                                                    <button
                                                        type="button"
                                                        @click="openDeleteModal('{{ route('admin.menus.destroy', $child) }}', '{{ addslashes($child->title) }}')"
                                                        class="p-1.5 rounded-lg text-slate-400 hover:text-[#FF8383] transition-colors cursor-pointer"
                                                        title="Hapus Submenu"
                                                    >
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-card>
            @endforeach
        </div>

        <!-- Modal Konfirmasi Hapus Menu -->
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

                <h3 class="text-base font-bold text-slate-900 dark:text-white text-center">Konfirmasi Hapus Menu</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 text-center mt-2 leading-relaxed">
                    Apakah Anda yakin ingin menghapus menu <strong class="text-slate-800 dark:text-slate-200" x-text="deleteName"></strong>? Jika menu ini memiliki submenu, seluruh submenunya juga akan terhapus.
                </p>

                <form :action="deleteAction" method="POST" class="mt-6 flex items-center justify-end gap-3">
                    @csrf
                    @method('DELETE')

                    <x-button type="button" variant="secondary" size="md" @click="showDeleteModal = false">
                        Batal
                    </x-button>

                    <x-button type="submit" variant="danger" size="md" class="font-bold">
                        Ya, Hapus Menu
                    </x-button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
