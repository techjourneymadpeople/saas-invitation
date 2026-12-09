<x-layouts.admin title="Matriks Penetapan Hak Akses (Role-Permission Matrix)">
    <!-- Page Header -->
    <x-page-header
        title="Peran & Hak Akses"
        description="Bandingkan dan tetapkan izin hak akses (permissions) ke berbagai peran (roles) secara massal dalam satu tampilan matriks."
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

    <!-- Navigation Tabs -->
    @include('admin.roles._tabs', ['active' => 'matrix'])

    <form method="POST" action="{{ route('admin.roles.matrix.update') }}">
        @csrf

        <x-card :padding="false">
            <!-- Header bar with save button -->
            <div class="px-6 py-4 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50 dark:bg-slate-900/50">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Matriks Hak Akses</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Centang kotak pada perpotongan antara Izin dan Peran untuk memberikan akses.
                    </p>
                </div>
                <div>
                    <x-button type="submit" variant="gradient" size="sm" class="font-bold shadow-md shadow-[#00B7FF]/20">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Simpan Matriks Perubahan
                    </x-button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-100/75 dark:bg-slate-900">
                            <th class="px-6 py-3.5 font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider min-w-[240px]">
                                Hak Akses (Permission)
                            </th>
                            @foreach ($roles as $role)
                                <th class="px-4 py-3.5 font-bold uppercase tracking-wider text-center min-w-[120px]">
                                    <span class="block text-slate-900 dark:text-white capitalize">
                                        {{ str_replace('-', ' ', $role->name) }}
                                    </span>
                                    <span class="block text-[10px] text-slate-400 font-mono normal-case">
                                        {{ $role->guard_name }}
                                    </span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                        @foreach ($groupedPermissions as $groupName => $permissions)
                            <!-- Group Title Row -->
                            <tr class="bg-slate-100/50 dark:bg-slate-800/50">
                                <td colspan="{{ $roles->count() + 1 }}" class="px-6 py-2.5 font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider text-[11px]">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-[#00B7FF]"></span>
                                        <span>{{ $groupName }}</span>
                                        <span class="text-[10px] text-slate-400 font-normal">({{ $permissions->count() }} izin)</span>
                                    </div>
                                </td>
                            </tr>

                            <!-- Permission Rows -->
                            @foreach ($permissions as $permission)
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition-colors">
                                    <!-- Permission Name -->
                                    <td class="px-6 py-3">
                                        <span class="font-mono font-bold text-slate-900 dark:text-slate-100 block">
                                            {{ $permission->name }}
                                        </span>
                                        <span class="text-[10px] text-slate-400 capitalize block">
                                            {{ str_replace(['-', '_'], ' ', $permission->name) }}
                                        </span>
                                    </td>

                                    <!-- Role Checkbox Columns -->
                                    @foreach ($roles as $role)
                                        <td class="px-4 py-3 text-center">
                                            @if ($role->name === 'super-admin')
                                                <!-- Super Admin always has full bypass -->
                                                <input
                                                    type="checkbox"
                                                    checked
                                                    disabled
                                                    class="rounded text-[#FF8383] border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 cursor-not-allowed opacity-75"
                                                    title="Super Admin memiliki semua hak akses secara sistem"
                                                >
                                                <input type="hidden" name="matrix[{{ $role->id }}][]" value="{{ $permission->name }}">
                                            @else
                                                <label class="inline-flex items-center justify-center p-1 cursor-pointer">
                                                    <input
                                                        type="checkbox"
                                                        name="matrix[{{ $role->id }}][]"
                                                        value="{{ $permission->name }}"
                                                        {{ $role->hasPermissionTo($permission->name) ? 'checked' : '' }}
                                                        class="rounded text-[#00B7FF] focus:ring-[#00B7FF]/30 border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 cursor-pointer"
                                                    >
                                                </label>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Bottom save bar -->
            <div class="px-6 py-4 border-t border-slate-200/80 dark:border-slate-800 flex items-center justify-end gap-3 bg-slate-50/50 dark:bg-slate-900/50">
                <x-button type="button" variant="secondary" size="md" :href="route('admin.roles.index')">
                    Batal
                </x-button>
                <x-button type="submit" variant="gradient" size="md" class="font-bold shadow-md shadow-[#00B7FF]/20">
                    Simpan Matriks Perubahan &rarr;
                </x-button>
            </div>
        </x-card>
    </form>
</x-layouts.admin>
