<x-layouts.app title="Dashboard Pelanggan">
    <x-page-header
        title="Dashboard Workspace"
        subtitle="Kelola undangan digital dan tamu Anda dari satu tempat."
    />

    @if ($onboardingCompleted < $onboardingTotal)
        <div class="mb-6 rounded-3xl border border-sky-200/80 bg-gradient-to-br from-sky-50/90 via-white to-rose-50/50 p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#00B7FF]/10 text-[#00B7FF]">
                        Panduan Memulai ({{ $onboardingCompleted }}/{{ $onboardingTotal }})
                    </span>
                    <h2 class="text-lg font-extrabold text-slate-900 mt-1.5">
                        Selamat datang, {{ $tenant->name }}!
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Ikuti 4 langkah singkat berikut untuk menerbitkan undangan digital pertama Anda.
                        @if (!empty($tenant->branding['onboarding_event_type']))
                            Preferensi acara awal: <span class="font-semibold text-slate-700">{{ $tenant->branding['onboarding_event_type'] }}</span>.
                        @endif
                    </p>
                </div>
                <a
                    href="{{ route('app.events.create') }}"
                    class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-gradient-to-r from-[#00B7FF] to-[#009CE0] text-white text-xs font-bold shadow-md shadow-[#00B7FF]/20 hover:opacity-95 transition shrink-0"
                >
                    + Buat Acara Baru
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach ($onboardingSteps as $index => $stepItem)
                    <a
                        href="{{ $stepItem['url'] }}"
                        class="group rounded-2xl border p-4 transition-all flex flex-col justify-between {{ $stepItem['done'] ? 'border-emerald-200 bg-emerald-50/60' : 'border-slate-200/90 bg-white hover:border-[#00B7FF]/60 hover:shadow-md' }}"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="w-6 h-6 rounded-lg text-xs font-extrabold flex items-center justify-center {{ $stepItem['done'] ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-700 group-hover:bg-[#00B7FF] group-hover:text-white transition-colors' }}">
                                    @if ($stepItem['done'])
                                        ✓
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </span>
                                <span class="text-[11px] font-bold {{ $stepItem['done'] ? 'text-emerald-700' : 'text-[#00B7FF]' }}">
                                    {{ $stepItem['cta'] }} &rarr;
                                </span>
                            </div>
                            <h3 class="text-sm font-bold text-slate-900">{{ $stepItem['label'] }}</h3>
                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">{{ $stepItem['desc'] }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <x-card title="Informasi Workspace Aktif">
            <dl class="space-y-3 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-500">Nama Workspace</dt>
                    <dd class="font-semibold text-slate-900">{{ $tenant->name }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-500">Slug</dt>
                    <dd class="font-mono text-xs text-slate-700">{{ $tenant->slug }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-500">Tipe</dt>
                    <dd><x-badge variant="info">{{ $tenant->type->label() }}</x-badge></dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-500">Status</dt>
                    <dd><x-badge variant="success">{{ $tenant->status->label() }}</x-badge></dd>
                </div>
            </dl>
        </x-card>

        <x-card title="Media Library Workspace">
            <p class="text-sm text-slate-600 mb-4">
                Media yang Anda unggah di sini otomatis terisolasi untuk workspace <span class="font-semibold">{{ $tenant->name }}</span>.
            </p>
            <x-media-picker name="sample_media" label="Pratinjau Media Picker Tenant" />
        </x-card>
    </div>
</x-layouts.app>
