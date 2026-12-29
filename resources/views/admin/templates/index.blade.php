<x-layouts.admin title="Master Template Undangan">
    <x-page-header
        title="Master Template Undangan"
        subtitle="Kelola master template yang dibuat dengan AI Template Studio untuk digunakan oleh pelanggan."
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <x-button href="{{ route('admin.template-categories.index') }}" variant="secondary" size="sm">
                    Kategori &amp; Gaya
                </x-button>
                <x-button href="{{ route('admin.templates.create') }}" variant="gradient" size="sm">
                    + Buat Template dengan AI
                </x-button>
            </div>
        </x-slot:actions>
    </x-page-header>

    <x-card class="mb-6">
        <form method="GET" action="{{ route('admin.templates.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <x-input label="Cari Nama" name="q" :value="request('q')" placeholder="mis. Klasik Emas" />
            <x-select label="Status" name="status" :options="['' => 'Semua Status'] + $statusOptions" :selected="request('status')" />
            <x-select label="Kategori Acara" name="category" :options="['' => 'Semua Kategori'] + $categoryOptions" :selected="request('category')" />
            <div class="flex items-center gap-2">
                <x-button type="submit" variant="primary" size="sm">Filter</x-button>
                <x-button href="{{ route('admin.templates.index') }}" variant="ghost" size="sm">Reset</x-button>
            </div>
        </form>
    </x-card>

    @if ($templates->isEmpty())
        <x-card>
            <div class="py-10 text-center space-y-3">
                <p class="text-sm text-slate-500">Belum ada master template yang dibuat.</p>
                <x-button href="{{ route('admin.templates.create') }}" variant="gradient" size="sm">
                    + Buat Template Pertama dengan AI
                </x-button>
            </div>
        </x-card>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($templates as $template)
                <x-card class="flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">{{ $template->name }}</h3>
                                <p class="text-xs text-slate-500">
                                    {{ $template->categoryLabel() }}
                                    @if ($template->designStyleLabel())
                                        &bull; {{ $template->designStyleLabel() }}
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                @if ($template->is_premium)
                                    <x-badge variant="warning">Premium</x-badge>
                                @endif
                                <x-badge variant="{{ $template->status->value === 'published' ? 'success' : ($template->status->value === 'archived' ? 'secondary' : 'info') }}">
                                    {{ $template->status->label() }}
                                </x-badge>
                            </div>
                        </div>

                        <p class="text-[11px] font-mono text-slate-400">
                            /{{ $template->slug }} &bull; v{{ $template->currentVersion?->version ?? 1 }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                        <x-button href="{{ route('admin.templates.edit', $template) }}" variant="primary" size="sm">
                            Buka Studio
                        </x-button>
                        <x-button href="{{ route('admin.templates.preview', $template) }}" variant="secondary" size="sm" target="_blank">
                            Preview
                        </x-button>
                        <form method="POST" action="{{ route('admin.templates.destroy', $template) }}" onsubmit="return confirm('Hapus template ini?')" class="ml-auto">
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="danger" size="sm">Hapus</x-button>
                        </form>
                    </div>
                </x-card>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $templates->links() }}
        </div>
    @endif
</x-layouts.admin>
