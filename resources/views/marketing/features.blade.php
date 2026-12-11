<x-layouts.marketing
    :title="'Fitur Lengkap — ' . config('app.name')"
    description="Fitur undangan digital: manajemen tamu CSV/XLSX, link personal, RSVP, amplop digital, QR check-in PWA offline, dan white-label WO/Reseller."
    :headerMenus="$headerMenus"
    :footerMenus="$footerMenus"
>
    <section class="mx-auto max-w-6xl px-4 py-14 space-y-10">
        <div class="text-center space-y-3">
            <h1 class="text-3xl font-extrabold text-slate-900">Fitur Lengkap untuk Acara &amp; Event Organizer</h1>
            <p class="mx-auto max-w-2xl text-sm text-slate-600">Dirancang cepat di ponsel tamu dan tangguh untuk tim panitia di lapangan.</p>
        </div>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['Template Siap Pakai', 'Pilih template responsif mobile-first, isi form otomatis, atur musik latar, dan pratinjau langsung.'],
                ['Manajemen Tamu & Import CSV', 'Import ribuan tamu lewat CSV/XLSX dengan deteksi duplikat serta ekspor Excel dan PDF.'],
                ['Link Personal & Meta OG', 'Setiap tamu mendapat kode acak unik dan pratinjau WhatsApp yang rapi.'],
                ['RSVP, Ucapan & Amplop Digital', 'Moderasi ucapan tamu, notifikasi RSVP baru, dan dukungan rekening bank, e-wallet, serta QRIS.'],
                ['QR Check-In PWA Offline', 'Pindai tiket QR tamu saat hari H dengan sinkronisasi otomatis saat sinyal kembali.'],
                ['Multi-Tenant WO & Reseller', 'Satu akun untuk banyak acara dengan isolasi data ketat dan paket fleksibel.'],
            ] as [$heading, $desc])
                <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-2">
                    <h2 class="font-bold text-slate-900">{{ $heading }}</h2>
                    <p class="text-sm text-slate-600">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </section>
</x-layouts.marketing>
