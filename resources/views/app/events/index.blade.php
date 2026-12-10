<x-layouts.app title="Daftar Acara">
    <x-page-header
        title="Daftar Acara"
        subtitle="Kelola acara, jadwal sesi, dan undangan digital workspace Anda."
    >
        <x-slot:actions>
            <x-button href="{{ route('app.events.create') }}" variant="gradient">
                + Buat Acara Baru
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($events->isEmpty())
        <x-card>
            <x-empty-state
                title="Belum ada acara"
                description="Mulai buat acara pertama Anda untuk mengatur sesi dan undangan digital."
            >
                <x-button href="{{ route('app.events.create') }}" variant="primary">
                    Buat Acara Pertama
                </x-button>
            </x-empty-state>
        </x-card>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($events as $event)
                <x-card>
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div class="min-w-0">
                            <a href="{{ route('app.events.show', $event) }}" class="text-base font-bold text-slate-900 hover:text-[#00B7FF] truncate block">
                                {{ $event->name }}
                            </a>
                            <p class="text-xs font-mono text-slate-400 truncate">/{{ $event->slug }}</p>
                        </div>
                        <x-badge variant="{{ $event->status->value === 'published' ? 'success' : 'secondary' }}">
                            {{ $event->status->label() }}
                        </x-badge>
                    </div>

                    <div class="space-y-1.5 text-xs text-slate-600 mb-4">
                        <p>Jenis: <span class="font-semibold text-slate-800">{{ $event->type->label() }}</span></p>
                        <p>Sesi: <span class="font-semibold text-slate-800">{{ $event->sessions_count }} sesi</span></p>
                        <p>
                            Undangan:
                            @if ($event->primaryInvitation?->is_published)
                                <span class="text-emerald-600 font-semibold">Terbit</span>
                            @else
                                <span class="text-slate-500">Draf</span>
                            @endif
                        </p>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100">
                        <x-button href="{{ route('app.events.show', $event) }}" size="sm" variant="secondary">
                            Kelola Acara
                        </x-button>
                        <x-button href="{{ route('app.events.edit', $event) }}" size="sm" variant="ghost">
                            Ubah
                        </x-button>
                    </div>
                </x-card>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $events->links() }}
        </div>
    @endif
</x-layouts.app>
