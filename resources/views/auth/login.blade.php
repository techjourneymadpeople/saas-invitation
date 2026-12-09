<x-layouts.guest title="Masuk ke Akun">
    <div class="bg-white/95 backdrop-blur-xl border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/50 relative overflow-hidden">
        <!-- Accent Top Bar -->
        <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-cyan-500 to-rose-400"></div>

        <div class="text-center mb-5 sm:mb-6">
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                {{ !empty($branding->auth_heading) ? $branding->auth_heading : 'Selamat Datang Kembali' }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">
                {{ !empty($branding->auth_tagline) ? $branding->auth_tagline : 'Masukkan kredensial akun Anda untuk mengakses panel admin' }}
            </p>
        </div>

        @if (session('status'))
            <x-alert variant="primary" class="mb-4">
                {{ session('status') }}
            </x-alert>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <!-- Email Address -->
            <x-input
                label="Alamat Email"
                name="email"
                type="email"
                placeholder="nama@perusahaan.com"
                :required="true"
                autocomplete="username"
            >
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/></svg>
                </x-slot:icon>
            </x-input>

            <!-- Password -->
            <x-input
                label="Kata Sandi"
                name="password"
                type="password"
                placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                :required="true"
                autocomplete="current-password"
            >
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </x-slot:icon>
            </x-input>

            <!-- Remember Me & Forgot Password -->
            <div class="flex items-center justify-between text-xs pt-0.5">
                <label class="flex items-center gap-2 cursor-pointer select-none text-slate-600">
                    <input
                        type="checkbox"
                        name="remember"
                        class="rounded-md border-slate-300 bg-white text-[#00B7FF] focus:ring-[#00B7FF]/30 w-4 h-4"
                    />
                    <span>Ingat saya</span>
                </label>

                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-[#00B7FF] hover:underline font-semibold">
                        Lupa kata sandi?
                    </a>
                @endif
            </div>

            <!-- Submit Button -->
            <div class="pt-2">
                <x-button
                    type="submit"
                    variant="gradient"
                    size="md"
                    class="w-full justify-center shadow-lg shadow-[#00B7FF]/20 font-bold"
                >
                    Masuk ke Admin Panel &rarr;
                </x-button>
            </div>
        </form>

        <!-- Register Link -->
        @php
            $isRegOpen = Route::has('register') && (app(\App\Settings\SystemSettings::class)->allow_registration ?? false);
        @endphp
        @if ($isRegOpen)
            <div class="mt-5 pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
                Belum memiliki akun?
                <a href="{{ route('register') }}" class="text-[#FF8383] font-bold hover:underline ml-1">
                    Daftar di sini
                </a>
            </div>
        @endif
    </div>
</x-layouts.guest>
