<x-layouts.guest title="Reset Kata Sandi">
    <div class="bg-white/95 backdrop-blur-xl border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/50 relative overflow-hidden">
        <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-[#00B7FF] to-[#FF8383]"></div>

        <div class="text-center mb-5 sm:mb-6">
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Atur Kata Sandi Baru</h2>
            <p class="text-xs text-slate-500 mt-1">Masukkan kata sandi baru Anda di bawah ini</p>
        </div>

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <x-input
                label="Alamat Email"
                name="email"
                type="email"
                :value="old('email', $request->email)"
                :required="true"
                autocomplete="email"
            />

            <x-input
                label="Kata Sandi Baru"
                name="password"
                type="password"
                placeholder="Minimal 8 karakter"
                :required="true"
                autocomplete="new-password"
            />

            <x-input
                label="Konfirmasi Kata Sandi"
                name="password_confirmation"
                type="password"
                placeholder="Ulangi kata sandi baru"
                :required="true"
                autocomplete="new-password"
            />

            <div class="pt-2">
                <x-button
                    type="submit"
                    variant="gradient"
                    size="md"
                    class="w-full justify-center shadow-lg shadow-[#00B7FF]/20 font-bold"
                >
                    Simpan Kata Sandi Baru &rarr;
                </x-button>
            </div>
        </form>
    </div>
</x-layouts.guest>
