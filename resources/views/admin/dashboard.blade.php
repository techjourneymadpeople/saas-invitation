<x-layouts.admin title="Dashboard">
    <div class="space-y-6">
        <!-- Welcome Card -->
        <div class="relative overflow-hidden rounded-3xl bg-white border border-slate-200/80 p-8 sm:p-12 shadow-xs">
            <!-- Background Subtle Gradient Accents -->
            <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-gradient-to-br from-[#00B7FF]/10 to-[#FF8383]/10 blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-24 w-80 h-80 rounded-full bg-gradient-to-tr from-[#00B7FF]/5 to-sky-100/50 blur-2xl pointer-events-none"></div>

            <div class="relative z-10 max-w-2xl">
                <!-- User Avatar Badge -->
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold mb-6 border border-slate-200/70">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Sistem Aktif & Siap Digunakan</span>
                    <span class="text-slate-300">•</span>
                    <span class="text-slate-500">{{ format_datetime(now()) }}</span>
                </div>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    Selamat Datang, <br>
                    <span class="bg-gradient-to-r from-[#00B7FF] to-[#FF8383] bg-clip-text text-transparent">
                        {{ auth()->user()->name }}!
                    </span>
                </h1>

                <p class="mt-4 text-base sm:text-lg text-slate-500 leading-relaxed">
                    di Admin Panel <strong>{{ $branding->app_name ?? config('app.name', 'MAD PANEL') }}</strong>. Anda masuk sebagai 
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold uppercase tracking-wider bg-slate-100 text-slate-800 border border-slate-200">
                        {{ auth()->user()->roles->pluck('name')->implode(', ') ?: 'Pengguna Terdaftar' }}
                    </span>.
                </p>

                <div class="mt-8 pt-8 border-t border-slate-100 flex flex-wrap items-center gap-4 text-xs text-slate-400">
                    <span class="flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Status Server Normal
                    </span>
                    <span>•</span>
                    <span class="flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-[#00B7FF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Zona Waktu: {{ config('app.timezone') }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
