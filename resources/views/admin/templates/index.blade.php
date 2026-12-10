<x-layouts.admin title="Daftar Template Undangan">
    <x-page-header
        title="Template Undangan"
        subtitle="Buat dan kelola template undangan digital menggunakan GrapesJS Builder."
    />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <x-card title="Daftar Template">
                @if ($templates->isEmpty())
                    <x-empty-state
                        title="Belum ada template"
                        description="Buat template baru melalui formulir di samping untuk mulai mendesain di GrapesJS."
                    />
                @else
                    <div class="space-y-3">
                        @foreach ($templates as $template)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-xl border border-slate-200 bg-white">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <p class="font-bold text-slate-900 truncate">{{ $template->name }}</p>
                                        <x-badge variant="{{ $template->status->value === 'published' ? 'success' : 'secondary' }}">
                                            {{ $template->status->label() }}
                                        </x-badge>
                                        @if ($template->is_premium)
                                            <x-badge variant="warning">Premium</x-badge>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Slug: <code>{{ $template->slug }}</code> &bull; Versi v{{ $template->latestVersion?->version ?? 1 }}
                                    </p>
                                </div>

                                <x-button href="{{ route('admin.templates.builder', $template) }}" variant="primary" size="sm">
                                    Buka Builder
                                </x-button>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4">
                        {{ $templates->links() }}
                    </div>
                @endif
            </x-card>
        </div>

        <div>
            <x-card title="Buat Template Baru">
                <form method="POST" action="{{ route('admin.templates.store') }}" class="space-y-4">
                    @csrf

                    <x-input label="Nama Template" name="name" placeholder="Klasik Emas Nusantara" :required="true" />
                    <x-input label="Slug (Opsional)" name="slug" placeholder="klasik-emas-nusantara" />
                    <x-input label="Kategori" name="category" value="wedding" placeholder="wedding / khitan / corporate" />
                    <x-form.toggle label="Template Premium" name="is_premium" />

                    <x-button type="submit" variant="gradient" class="w-full justify-center">
                        Buat &amp; Buka Builder
                    </x-button>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.admin>
