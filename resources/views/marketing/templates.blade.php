<x-layouts.marketing
    :title="'Galeri Template — ' . config('app.name')"
    description="Galeri template undangan digital."
    :headerMenus="$headerMenus"
    :footerMenus="$footerMenus"
>
    <section class="mx-auto max-w-4xl px-4 py-20 text-center space-y-4">
        <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
            Segera Hadir
        </span>
        <h1 class="text-3xl font-extrabold text-slate-900">Galeri Template Sedang Diperbarui</h1>
        <p class="text-sm text-slate-600 max-w-xl mx-auto">
            Sistem template undangan kami sedang disiapkan ulang agar lebih mudah digunakan. Silakan buat acara terlebih dahulu atau hubungi kami untuk informasi lebih lanjut.
        </p>
        <div class="pt-4 flex justify-center gap-3">
            <a href="{{ route('register') }}" class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                Mulai Buat Undangan
            </a>
            <a href="{{ route('home') }}" class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Kembali ke Beranda
            </a>
        </div>
    </section>
</x-layouts.marketing>
