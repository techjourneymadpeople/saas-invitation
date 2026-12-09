@props([
    'active' => 'roles', // 'roles', 'permissions', or 'matrix'
])

<div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-800 mb-6 pb-px overflow-x-auto">
    <!-- Tab 1: Roles -->
    <a
        href="{{ route('admin.roles.index') }}"
        class="inline-flex items-center gap-2 px-4 py-2.5 text-xs sm:text-sm font-bold border-b-2 transition-all duration-150 whitespace-nowrap {{ $active === 'roles' ? 'border-[#00B7FF] text-[#00B7FF]' : 'border-transparent text-slate-500 hover:text-slate-900 dark:hover:text-white hover:border-slate-300 dark:hover:border-slate-700' }}"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
        </svg>
        <span>Peran (Roles)</span>
    </a>

    <!-- Tab 2: Permissions -->
    <a
        href="{{ route('admin.permissions.index') }}"
        class="inline-flex items-center gap-2 px-4 py-2.5 text-xs sm:text-sm font-bold border-b-2 transition-all duration-150 whitespace-nowrap {{ $active === 'permissions' ? 'border-[#00B7FF] text-[#00B7FF]' : 'border-transparent text-slate-500 hover:text-slate-900 dark:hover:text-white hover:border-slate-300 dark:hover:border-slate-700' }}"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
        </svg>
        <span>Hak Akses (Permissions)</span>
    </a>

    <!-- Tab 3: Matrix Assignment -->
    <a
        href="{{ route('admin.roles.matrix') }}"
        class="inline-flex items-center gap-2 px-4 py-2.5 text-xs sm:text-sm font-bold border-b-2 transition-all duration-150 whitespace-nowrap {{ $active === 'matrix' ? 'border-[#00B7FF] text-[#00B7FF]' : 'border-transparent text-slate-500 hover:text-slate-900 dark:hover:text-white hover:border-slate-300 dark:hover:border-slate-700' }}"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/>
        </svg>
        <span>Matriks Hak Akses (Assignment Matrix)</span>
    </a>
</div>
