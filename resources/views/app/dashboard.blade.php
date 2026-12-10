<x-layouts.app title="Dashboard Pelanggan">
    <x-page-header
        title="Dashboard Workspace"
        subtitle="Kelola undangan digital dan tamu Anda dari satu tempat."
    />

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
