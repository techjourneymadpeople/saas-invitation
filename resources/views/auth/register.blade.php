@php
    $initialStep = 1;
    if (! $errors->hasAny(['name', 'email', 'phone', 'password']) && $errors->hasAny(['tenant_type', 'workspace_name', 'preferred_event_type', 'terms'])) {
        $initialStep = 2;
    }

    $tenantOptions = [
        [
            'value' => 'personal',
            'title' => 'Personal',
            'desc' => 'Buat undangan untuk acara pribadi atau keluarga',
        ],
        [
            'value' => 'wo',
            'title' => 'Wedding / EO',
            'desc' => 'Kelola banyak undangan untuk berbagai klien',
        ],
        [
            'value' => 'reseller',
            'title' => 'Reseller',
            'desc' => 'Jual kembali layanan undangan digital',
        ],
        [
            'value' => 'institution',
            'title' => 'Institusi',
            'desc' => 'Acara resmi perusahaan, komunitas, atau kampus',
        ],
    ];

    $eventTypes = [
        'Pernikahan',
        'Khitanan & Aqiqah',
        'Ulang Tahun',
        'Corporate / Seminar',
        'Lainnya',
    ];
@endphp

<x-layouts.guest title="Daftar & Onboarding Akun" maxWidth="max-w-5xl">
    <div
        x-data="{
            step: {{ $initialStep }},
            tenantType: @js(old('tenant_type', 'personal')),
            preferredEvent: @js(old('preferred_event_type', '')),
            step1Error: '',
            nextStep() {
                this.step1Error = '';
                const nameEl = document.querySelector('input[name=name]');
                const emailEl = document.querySelector('input[name=email]');
                const phoneEl = document.querySelector('input[name=phone]');
                const passEl = document.querySelector('input[name=password]');
                const confirmEl = document.querySelector('input[name=password_confirmation]');

                if (!nameEl.value.trim() || !emailEl.value.trim() || !phoneEl.value.trim()) {
                    this.step1Error = 'Mohon lengkapi nama, email, dan nomor WhatsApp terlebih dahulu.';
                    return;
                }
                if (!emailEl.checkValidity()) {
                    emailEl.reportValidity();
                    return;
                }
                if (passEl.value.length < 8) {
                    this.step1Error = 'Kata sandi minimal 8 karakter.';
                    return;
                }
                if (passEl.value !== confirmEl.value) {
                    this.step1Error = 'Konfirmasi kata sandi tidak cocok.';
                    return;
                }
                this.step = 2;
            }
        }"
        class="bg-white/95 backdrop-blur-xl border border-slate-200/90 rounded-3xl shadow-xl shadow-slate-200/50 relative overflow-hidden grid grid-cols-1 lg:grid-cols-12"
    >
        <!-- Accent Top Bar -->
        <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-[#00B7FF] to-[#FF8383] z-10"></div>

        <!-- Left Onboarding Info Panel -->
        <div class="lg:col-span-5 bg-gradient-to-br from-slate-900 via-slate-900 to-sky-950 text-white p-6 sm:p-8 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -top-20 -right-20 w-56 h-56 rounded-full bg-[#00B7FF]/20 blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-16 w-56 h-56 rounded-full bg-[#FF8383]/20 blur-3xl pointer-events-none"></div>

            <div class="relative z-10 space-y-6">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-white/10 text-cyan-300 border border-white/10">
                        Onboarding Akun Baru
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight mt-3 leading-tight">
                        Siapkan Ruang Kerja Undangan Anda
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-300 mt-2 leading-relaxed">
                        Hanya butuh dua langkah singkat untuk membuat akun, mengatur workspace, dan mulai menyebar undangan digital.
                    </p>
                </div>

                <!-- Step Indicator -->
                <div class="space-y-3 pt-1">
                    <div
                        class="flex items-center gap-3 p-3 rounded-2xl border transition-all"
                        :class="step === 1 ? 'bg-white/12 border-cyan-400/50' : 'bg-white/5 border-white/10 opacity-80'"
                    >
                        <div
                            class="w-8 h-8 rounded-xl flex items-center justify-center text-xs font-extrabold shrink-0"
                            :class="step === 1 ? 'bg-[#00B7FF] text-white' : 'bg-emerald-500/20 text-emerald-300'"
                        >
                            <span x-show="step === 1">1</span>
                            <svg x-show="step > 1" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-white">1. Data Akun</p>
                            <p class="text-[11px] text-slate-300 truncate">Nama, email, WhatsApp &amp; kata sandi</p>
                        </div>
                    </div>

                    <div
                        class="flex items-center gap-3 p-3 rounded-2xl border transition-all"
                        :class="step === 2 ? 'bg-white/12 border-cyan-400/50' : 'bg-white/5 border-white/10 opacity-75'"
                    >
                        <div
                            class="w-8 h-8 rounded-xl flex items-center justify-center text-xs font-extrabold shrink-0"
                            :class="step === 2 ? 'bg-[#00B7FF] text-white' : 'bg-white/10 text-slate-300'"
                        >
                            2
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-white">2. Profil Ruang Kerja</p>
                            <p class="text-[11px] text-slate-300 truncate">Tipe penggunaan &amp; jenis acara</p>
                        </div>
                    </div>
                </div>

                @if (!empty($selectedTemplate))
                    <div class="p-3.5 rounded-2xl bg-white/10 border border-cyan-300/30 backdrop-blur-md">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-cyan-300">Template Pilihan Anda</p>
                        <p class="text-sm font-bold text-white mt-0.5">{{ $selectedTemplate->name }}</p>
                        <p class="text-[11px] text-slate-300 mt-1">
                            Setelah daftar, Anda langsung diarahkan ke pembuatan acara dengan template ini.
                        </p>
                    </div>
                @endif
            </div>

            <div class="relative z-10 hidden lg:block pt-6 mt-6 border-t border-white/10 space-y-2 text-xs text-slate-300">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-cyan-400"></span>
                    <span>Desain responsif &amp; siap dibagikan ke WhatsApp</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-cyan-400"></span>
                    <span>Manajemen daftar tamu, RSVP, ucapan &amp; QR check-in</span>
                </div>
            </div>
        </div>

        <!-- Right Form Panel -->
        <div class="lg:col-span-7 p-6 sm:p-8 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-3 mb-5">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight" x-text="step === 1 ? 'Buat Akun Anda' : 'Atur Ruang Kerja'">
                            Buat Akun Anda
                        </h2>
                        <p class="text-xs text-slate-500 mt-1" x-text="step === 1 ? 'Langkah 1 dari 2 — Informasi dasar untuk masuk ke panel' : 'Langkah 2 dari 2 — Sesuaikan workspace dengan kebutuhan Anda'">
                            Langkah 1 dari 2 — Informasi dasar untuk masuk ke panel
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-sky-50 text-[#00B7FF] border border-sky-100 shrink-0">
                        <span x-text="step"></span> / 2
                    </span>
                </div>

                <form method="POST" action="{{ route('register') }}" class="space-y-4">
                    @csrf

                    <!-- STEP 1: Account Data -->
                    <div x-show="step === 1" class="space-y-3.5">
                        <div
                            x-show="step1Error"
                            x-cloak
                            class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-medium text-rose-700"
                            x-text="step1Error"
                        ></div>

                        <x-input
                            label="Nama Lengkap"
                            name="name"
                            type="text"
                            placeholder="John Doe"
                            :required="true"
                            autocomplete="name"
                        >
                            <x-slot:icon>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            </x-slot:icon>
                        </x-input>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <x-input
                                label="Alamat Email"
                                name="email"
                                type="email"
                                placeholder="nama@email.com"
                                :required="true"
                                autocomplete="username"
                            >
                                <x-slot:icon>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/></svg>
                                </x-slot:icon>
                            </x-input>

                            <x-input
                                label="Nomor Telepon / WhatsApp"
                                name="phone"
                                type="tel"
                                placeholder="081234567890"
                                :required="true"
                                autocomplete="tel"
                            >
                                <x-slot:icon>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                </x-slot:icon>
                            </x-input>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <x-input
                                label="Kata Sandi"
                                name="password"
                                type="password"
                                placeholder="Minimal 8 karakter"
                                :required="true"
                                autocomplete="new-password"
                            >
                                <x-slot:icon>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                </x-slot:icon>
                            </x-input>

                            <x-input
                                label="Konfirmasi Kata Sandi"
                                name="password_confirmation"
                                type="password"
                                placeholder="Ulangi kata sandi"
                                :required="true"
                                autocomplete="new-password"
                            >
                                <x-slot:icon>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                </x-slot:icon>
                            </x-input>
                        </div>

                        <div class="pt-2">
                            <x-button
                                type="button"
                                @click="nextStep()"
                                variant="gradient"
                                size="md"
                                class="w-full justify-center shadow-lg shadow-[#00B7FF]/20 font-bold"
                            >
                                Lanjut ke Ruang Kerja &rarr;
                            </x-button>
                        </div>
                    </div>

                    <!-- STEP 2: Workspace Onboarding & Terms -->
                    <div x-show="step === 2" x-cloak class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">
                                Kategori Penggunaan
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach ($tenantOptions as $option)
                                    <label
                                        class="cursor-pointer rounded-2xl border p-3 transition-all flex items-start gap-2.5"
                                        :class="tenantType === '{{ $option['value'] }}' ? 'border-[#00B7FF] bg-sky-50/70 ring-2 ring-[#00B7FF]/20' : 'border-slate-200 hover:border-slate-300 bg-white'"
                                    >
                                        <input
                                            type="radio"
                                            name="tenant_type"
                                            value="{{ $option['value'] }}"
                                            x-model="tenantType"
                                            class="mt-0.5 text-[#00B7FF] focus:ring-[#00B7FF]"
                                        >
                                        <div class="min-w-0">
                                            <span class="block text-xs font-bold text-slate-900">{{ $option['title'] }}</span>
                                            <span class="block text-[11px] text-slate-500 leading-snug mt-0.5">{{ $option['desc'] }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            @error('tenant_type')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <x-input
                            label="Nama Ruang Kerja / Brand (Opsional)"
                            name="workspace_name"
                            type="text"
                            placeholder="Contoh: Aura Wedding Organizer"
                            helper="Jika dikosongkan, workspace otomatis memakai nama lengkap Anda."
                        >
                            <x-slot:icon>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            </x-slot:icon>
                        </x-input>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">
                                Jenis Acara Pertama (Opsional)
                            </label>
                            <input type="hidden" name="preferred_event_type" :value="preferredEvent">
                            <div class="flex flex-wrap gap-2">
                                @foreach ($eventTypes as $eventType)
                                    <button
                                        type="button"
                                        @click="preferredEvent = (preferredEvent === '{{ $eventType }}' ? '' : '{{ $eventType }}')"
                                        class="px-3 py-1.5 rounded-full text-xs font-semibold border transition-all"
                                        :class="preferredEvent === '{{ $eventType }}' ? 'bg-[#00B7FF] text-white border-[#00B7FF] shadow-sm' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
                                    >
                                        {{ $eventType }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="pt-1">
                            <label class="flex items-start gap-2.5 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    name="terms"
                                    value="1"
                                    {{ old('terms') ? 'checked' : '' }}
                                    required
                                    class="mt-0.5 rounded border-slate-300 text-[#00B7FF] focus:ring-[#00B7FF]"
                                >
                                <span class="text-xs text-slate-600 leading-relaxed">
                                    Saya menyetujui <span class="font-semibold text-slate-800">Syarat &amp; Ketentuan</span> serta <span class="font-semibold text-slate-800">Kebijakan Privasi</span> penggunaan layanan ini.
                                </span>
                            </label>
                            @error('terms')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="pt-2 flex items-center gap-3">
                            <button
                                type="button"
                                @click="step = 1"
                                class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors shrink-0"
                            >
                                &larr; Kembali
                            </button>
                            <x-button
                                type="submit"
                                variant="gradient"
                                size="md"
                                class="w-full justify-center shadow-lg shadow-[#00B7FF]/20 font-bold"
                            >
                                Buat Akun &amp; Mulai &rarr;
                            </x-button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
                Sudah memiliki akun?
                <a href="{{ route('login') }}" class="text-[#00B7FF] font-bold hover:underline ml-1">
                    Masuk di sini
                </a>
            </div>
        </div>
    </div>
</x-layouts.guest>
