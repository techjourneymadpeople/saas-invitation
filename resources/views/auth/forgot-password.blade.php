<x-layouts.guest title="Lupa Kata Sandi">
    <div class="bg-white/95 backdrop-blur-xl border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/50 relative overflow-hidden">
        <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-[#00B7FF] to-[#FF8383]"></div>

        <div class="text-center mb-5 sm:mb-6">
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Lupa Kata Sandi?</h2>
            <p class="text-xs text-slate-500 mt-1">Masukkan email Anda dan kami akan mengirimkan tautan reset kata sandi</p>
        </div>

        @if (session('status'))
            <x-alert variant="success" class="mb-4">
                {{ session('status') }}
            </x-alert>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <x-input
                label="Alamat Email"
                name="email"
                type="email"
                placeholder="nama@perusahaan.com"
                :required="true"
                autocomplete="email"
            >
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/></svg>
                </x-slot:icon>
            </x-input>

            <div class="pt-2">
                <x-button
                    type="submit"
                    variant="gradient"
                    size="md"
                    class="w-full justify-center shadow-lg shadow-[#00B7FF]/20 font-bold"
                >
                    Kirim Tautan Reset &rarr;
                </x-button>
            </div>
        </form>

        <div class="mt-6 pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
            Kembali ke
            <a href="{{ route('login') }}" class="text-[#00B7FF] font-bold hover:underline ml-1">
                Halaman Masuk
            </a>
        </div>
    </div>
</x-layouts.guest>
