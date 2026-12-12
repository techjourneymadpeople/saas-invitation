<x-layouts.admin :title="'Ubah Tenant: ' . $tenant->name">
    <x-page-header
        :title="'Ubah Tenant: ' . $tenant->name"
        subtitle="Atur nama workspace, tipe (Personal/WO/Reseller/Institusi), status, dan custom domain."
        :backUrl="route('admin.tenants.show', $tenant)"
    />

    <div class="max-w-2xl">
        <x-card title="Pengaturan Tenant">
            <form method="POST" action="{{ route('admin.tenants.update', $tenant) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <x-input label="Nama Tenant" name="name" :value="old('name', $tenant->name)" :required="true" />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-select label="Tipe Tenant" name="type" :options="$typeOptions" :selected="old('type', $tenant->type->value)" :required="true" />
                    <x-select label="Status" name="status" :options="$statusOptions" :selected="old('status', $tenant->status->value)" :required="true" />
                </div>

                <x-input
                    label="Custom Domain (Opsional)"
                    name="custom_domain"
                    placeholder="undangan.domainanda.com"
                    :value="old('custom_domain', $tenant->custom_domain)"
                    helper="Kosongkan jika belum memakai domain kustom."
                />

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <x-button href="{{ route('admin.tenants.show', $tenant) }}" variant="secondary">Batal</x-button>
                    <x-button type="submit" variant="gradient">Simpan Perubahan</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.admin>
