<x-layouts.guest title="Otentikasi Dua Faktor (2FA)">
    <div
        x-data="{ recovery: false }"
        class="bg-white/95 backdrop-blur-xl border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/50 relative overflow-hidden"
    >
        <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-[#00B7FF] to-[#FF8383]"></div>

        <div class="text-center mb-5 sm:mb-6">
            <div class="w-10 h-10 rounded-2xl bg-[#00B7FF]/10 text-[#00B7FF] flex items-center justify-center mx-auto mb-2.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Otentikasi Dua Faktor</h2>
            <p class="text-xs text-slate-500 mt-1" x-show="!recovery">
                Buka aplikasi authenticator Anda dan masukkan 6 digit kode keamanan.
            </p>
            <p class="text-xs text-slate-500 mt-1" x-show="recovery" x-cloak>
                Masukkan salah satu kode pemulihan darurat Anda.
            </p>
        </div>

        <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-4">
            @csrf

            <div x-show="!recovery">
                <x-input
                    label="Kode Otentikasi (6 Digit)"
                    name="code"
                    type="text"
                    placeholder="123456"
                    autocomplete="one-time-code"
                    class="text-center tracking-widest text-lg font-mono font-bold"
                />
            </div>

            <div x-show="recovery" x-cloak>
                <x-input
                    label="Kode Pemulihan (Recovery Code)"
                    name="recovery_code"
                    type="text"
                    placeholder="xxxx-xxxx-xxxx"
                    autocomplete="one-time-code"
                    class="font-mono text-xs"
                />
            </div>

            <div class="flex items-center justify-center text-xs">
                <button
                    type="button"
                    @click="recovery = !recovery"
                    class="text-[#00B7FF] hover:underline font-semibold"
                >
                    <span x-show="!recovery">Gunakan kode pemulihan darurat</span>
                    <span x-show="recovery" x-cloak>Gunakan kode authenticator</span>
                </button>
            </div>

            <div class="pt-2">
                <x-button
                    type="submit"
                    variant="gradient"
                    size="md"
                    class="w-full justify-center shadow-lg shadow-[#00B7FF]/20 font-bold"
                >
                    Verifikasi Akun &rarr;
                </x-button>
            </div>
        </form>
    </div>
</x-layouts.guest>
