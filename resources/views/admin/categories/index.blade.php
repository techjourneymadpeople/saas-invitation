<x-layouts.admin title="Kategori Artikel">
    <div
        x-data="{
            showCreateModal: false,
            showEditModal: false,
            editCategory: {
                id: null,
                name: '',
                slug: '',
                description: '',
                color: '#00B7FF',
                is_active: true,
                order: 0
            },
            openEdit(cat) {
                this.editCategory = { ...cat };
                this.showEditModal = true;
            }
        }"
        class="space-y-6"
    >
        <!-- Page Header -->
        <x-page-header
            title="Kategori Artikel"
            description="Kelola kategori untuk pengelompokan artikel berita, blog, dan publikasi website."
        >
            <x-slot:actions>
                <x-button
                    type="button"
                    variant="primary"
                    size="sm"
                    @click="showCreateModal = true"
                    class="shadow-md shadow-[#00B7FF]/20"
                >
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Kategori
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <!-- Notification Alerts -->
        @if (session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-3 shadow-xs">
                <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-bold">Berhasil!</p>
                    <p class="text-xs">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if (isset($errors) && $errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 flex items-start gap-3 shadow-xs">
                <div class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <p class="text-sm font-bold">Terjadi kesalahan validasi:</p>
                    <ul class="text-xs list-disc list-inside mt-1 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <!-- Filter & Search Bar -->
        <x-card>
            <form method="GET" action="{{ route('admin.categories.index') }}" class="flex flex-col sm:flex-row items-center gap-3">
                <div class="relative w-full sm:w-72">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari kategori..."
                        class="w-full pl-9 pr-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#00B7FF]/30 focus:border-[#00B7FF]"
                    />
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>

                <div class="w-full sm:w-48">
                    <select
                        name="status"
                        class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#00B7FF]/30"
                    >
                        <option value="">Semua Status</option>
                        <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <x-button type="submit" variant="primary" size="sm">
                        Filter
                    </x-button>
                    @if (request()->hasAny(['search', 'status']))
                        <x-button variant="outline" size="sm" :href="route('admin.categories.index')">
                            Reset
                        </x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <!-- Categories Table -->
        <x-card class="overflow-hidden p-0">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4 w-12 text-center">Urutan</th>
                            <th class="py-3.5 px-4">Kategori</th>
                            <th class="py-3.5 px-4">Slug</th>
                            <th class="py-3.5 px-4">Deskripsi</th>
                            <th class="py-3.5 px-4 text-center">Jumlah Artikel</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($categories as $cat)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3.5 px-4 text-center font-mono text-slate-400">
                                    {{ $cat->order }}
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-slate-800 flex items-center gap-2">
                                    <span class="w-3 h-3 rounded-full shrink-0 shadow-xs" style="background-color: {{ $cat->color ?: '#00B7FF' }}"></span>
                                    <span>{{ $cat->name }}</span>
                                </td>
                                <td class="py-3.5 px-4 font-mono text-slate-500">
                                    {{ $cat->slug }}
                                </td>
                                <td class="py-3.5 px-4 text-slate-500 max-w-xs truncate">
                                    {{ $cat->description ?: '-' }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                                        {{ $cat->articles_count }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @if ($cat->is_active)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-600 border border-emerald-200">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            @click="openEdit({{ json_encode($cat) }})"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-cyan-600 hover:bg-cyan-50 transition-colors"
                                            title="Edit Kategori"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </button>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.categories.destroy', $cat) }}"
                                            data-confirm="Apakah Anda yakin ingin menghapus kategori '{{ addslashes($cat->name) }}'? Artikel terkait tidak akan terhapus, melainkan diatur menjadi tanpa kategori."
                                            data-confirm-title="Hapus Kategori Artikel"
                                            data-confirm-type="danger"
                                            class="inline-block"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                                title="Hapus Kategori"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto mb-2 text-slate-400">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                        </svg>
                                    </div>
                                    <p class="font-semibold text-slate-600">Belum ada kategori artikel</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Klik tombol "Tambah Kategori" di atas untuk menambahkan kategori baru.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($categories->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">
                    {{ $categories->links() }}
                </div>
            @endif
        </x-card>

        <!-- Modal Tambah Kategori -->
        <div
            x-show="showCreateModal"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 flex items-center justify-center"
        >
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="showCreateModal = false"></div>

            <div class="relative w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200 p-6 z-10 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Tambah Kategori Baru</h3>
                    <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-4">
                    @csrf
                    <x-input name="name" label="Nama Kategori" placeholder="Contoh: Teknologi, Wirausaha" required />
                    <x-input name="slug" label="Slug (Opsional)" placeholder="Dibuat otomatis jika kosong" helper="Hanya huruf kecil, angka, dan tanda hubung (-)" />
                    
                    <div>
                        <label for="create_description" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Deskripsi</label>
                        <textarea id="create_description" name="description" rows="2" class="w-full rounded-xl bg-white text-slate-900 text-sm p-3 border border-slate-200 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none" placeholder="Deskripsi singkat seputar kategori..."></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Warna Label</label>
                            <input type="color" name="color" value="#00B7FF" class="w-full h-10 rounded-xl cursor-pointer p-1 bg-white border border-slate-200" />
                        </div>
                        <x-input type="number" name="order" label="Urutan" value="0" />
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" name="is_active" value="1" id="create_is_active" checked class="rounded-md border-slate-300 text-[#00B7FF] focus:ring-[#00B7FF]/30 w-4 h-4" />
                        <label for="create_is_active" class="text-xs font-semibold text-slate-700 cursor-pointer">Kategori Aktif</label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <x-button type="button" variant="outline" size="sm" @click="showCreateModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Simpan Kategori</x-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Kategori -->
        <div
            x-show="showEditModal"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 flex items-center justify-center"
        >
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="showEditModal = false"></div>

            <div class="relative w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200 p-6 z-10 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Edit Kategori</h3>
                    <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form :action="'{{ url('admin/categories') }}/' + editCategory.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Nama Kategori <span class="text-[#FF8383] font-bold">*</span></label>
                        <input type="text" name="name" x-model="editCategory.name" required class="w-full rounded-xl bg-white text-slate-900 text-sm py-2.5 px-3.5 border border-slate-200 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Slug</label>
                        <input type="text" name="slug" x-model="editCategory.slug" class="w-full rounded-xl bg-white text-slate-900 text-sm py-2.5 px-3.5 border border-slate-200 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Deskripsi</label>
                        <textarea name="description" x-model="editCategory.description" rows="2" class="w-full rounded-xl bg-white text-slate-900 text-sm p-3 border border-slate-200 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Warna Label</label>
                            <input type="color" name="color" x-model="editCategory.color" class="w-full h-10 rounded-xl cursor-pointer p-1 bg-white border border-slate-200" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Urutan</label>
                            <input type="number" name="order" x-model="editCategory.order" class="w-full rounded-xl bg-white text-slate-900 text-sm py-2.5 px-3.5 border border-slate-200 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none" />
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" name="is_active" value="1" id="edit_is_active" :checked="editCategory.is_active" class="rounded-md border-slate-300 text-[#00B7FF] focus:ring-[#00B7FF]/30 w-4 h-4" />
                        <label for="edit_is_active" class="text-xs font-semibold text-slate-700 cursor-pointer">Kategori Aktif</label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <x-button type="button" variant="outline" size="sm" @click="showEditModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" size="sm">Perbarui Kategori</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
