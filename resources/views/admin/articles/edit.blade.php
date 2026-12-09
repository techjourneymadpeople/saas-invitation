<x-layouts.admin title="Edit Artikel: {{ $article->title }}">
    <div
        x-data="{
            title: @js(old('title', $article->title)),
            slug: @js(old('slug', $article->slug)),
            slugManuallyEdited: true,
            metaTitle: @js(old('meta_title', $article->meta_title ?? '')),
            metaDescription: @js(old('meta_description', $article->meta_description ?? '')),
            focusKeyword: @js(old('focus_keyword', $article->focus_keyword ?? '')),
            excerpt: @js(old('excerpt', $article->excerpt ?? '')),
            status: @js(old('status', $article->status)),

            slugify(text) {
                return text.toString().toLowerCase()
                    .replace(/\s+/g, '-')
                    .replace(/[^\w\-]+/g, '')
                    .replace(/\-\-+/g, '-')
                    .replace(/^-+/, '')
                    .replace(/-+$/, '');
            },

            regenerateSlug() {
                this.slug = this.slugify(this.title);
            },

            get computedMetaTitle() {
                return this.metaTitle ? this.metaTitle : (this.title ? this.title : 'Judul Artikel');
            },

            get computedMetaDescription() {
                if (this.metaDescription) return this.metaDescription;
                if (this.excerpt) return this.excerpt.substring(0, 160);
                return 'Deskripsi penelusuran artikel Anda akan muncul di hasil pencarian Google agar memikat pembaca...';
            },

            get isKeywordInTitle() {
                if (!this.focusKeyword || !this.title) return false;
                return this.title.toLowerCase().includes(this.focusKeyword.toLowerCase());
            },

            get isKeywordInDescription() {
                if (!this.focusKeyword) return false;
                const desc = this.metaDescription || this.excerpt || '';
                return desc.toLowerCase().includes(this.focusKeyword.toLowerCase());
            }
        }"
        class="space-y-6"
    >
        <form action="{{ route('admin.articles.update', $article) }}" method="POST" id="articleForm">
            @csrf
            @method('PUT')

            <!-- Blogspot-Style Top Action Bar -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
                <div class="flex items-center gap-3">
                    <a
                        href="{{ route('admin.articles.index') }}"
                        class="p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 transition-colors"
                        title="Kembali ke Daftar Artikel"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                    </a>

                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold text-slate-400">Artikel & Berita</span>
                            <span class="text-slate-300">/</span>
                            <span class="text-xs font-bold text-slate-700 truncate max-w-xs sm:max-w-md">Edit: {{ $article->title }}</span>
                        </div>
                        <div class="flex items-center gap-2 mt-0.5 text-[11px] text-slate-400">
                            <span>Penulis: <strong>{{ $article->author->name ?? 'Admin' }}</strong></span>
                            <span>•</span>
                            <span>Dilihat: <strong>{{ number_format($article->views_count) }} kali</strong></span>
                            <span>•</span>
                            <span>Dibuat: {{ format_date($article->created_at) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons: Draft & Update -->
                <div class="flex items-center gap-2.5 shrink-0">
                    <button
                        type="submit"
                        name="status"
                        value="draft"
                        class="px-4 py-2 rounded-xl text-xs font-semibold border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 shadow-xs transition-all flex items-center gap-1.5"
                    >
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                        </svg>
                        Simpan sebagai Draf
                    </button>

                    <button
                        type="submit"
                        name="status"
                        value="published"
                        class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-[#00B7FF] to-blue-600 hover:from-[#00a3e3] hover:to-blue-700 shadow-md shadow-[#00B7FF]/25 transition-all flex items-center gap-1.5"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Perbarui & Publikasikan
                    </button>
                </div>
            </div>

            <!-- Error Notification Alert -->
            @if ($errors->any())
                <div class="mt-4 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 flex items-start gap-3 shadow-xs">
                    <div class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-bold">Harap periksa kolom formulir berikut:</p>
                        <ul class="text-xs list-disc list-inside mt-1 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <!-- Main Layout: 2 Columns (Editor Workspace & Settings Sidebar) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start mt-6">
                <!-- LEFT COLUMN (8 cols): Main Content Editor & SEO Box -->
                <div class="lg:col-span-8 space-y-6">
                    <!-- Main Post Editor Card -->
                    <x-card class="space-y-4">
                        <!-- Post Title Input (Large Typography like Blogspot) -->
                        <div>
                            <input
                                type="text"
                                name="title"
                                x-model="title"
                                placeholder="Judul artikel atau postingan..."
                                required
                                class="w-full text-xl sm:text-2xl lg:text-3xl font-black text-slate-900 placeholder:text-slate-300 border-0 border-b border-slate-200 focus:border-[#00B7FF] focus:ring-0 px-0 pb-3 bg-transparent transition-colors"
                            />
                        </div>

                        <!-- Permalink Preview Bar -->
                        <div class="flex items-center gap-2 text-xs text-slate-500 bg-slate-50 p-2.5 rounded-xl border border-slate-200">
                            <span class="font-semibold text-slate-400 shrink-0">Tautan Permanen:</span>
                            <span class="font-mono text-slate-600 truncate">{{ url('/blog') }}/</span>
                            <input
                                type="text"
                                name="slug"
                                x-model="slug"
                                placeholder="slug-artikel"
                                class="flex-1 font-mono text-xs bg-white border border-slate-200 px-2 py-1 rounded-lg text-slate-800 focus:border-[#00B7FF] focus:outline-none"
                            />
                            <button
                                type="button"
                                @click="regenerateSlug()"
                                class="text-[11px] font-semibold text-[#00B7FF] hover:underline shrink-0"
                                title="Perbarui slug berdasarkan judul"
                            >
                                Reset Slug
                            </button>
                        </div>

                        <!-- TipTap WYSIWYG Editor (Spacious Canvas) -->
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-2">
                                Isi Konten Artikel <span class="text-[#FF8383] font-bold">*</span>
                            </label>
                            <x-form.wysiwyg
                                name="content"
                                minHeight="450px"
                                placeholder="Tuliskan cerita, artikel, panduan, atau berita selengkapnya di sini..."
                                :value="old('content', $article->content)"
                                :required="true"
                            />
                        </div>
                    </x-card>

                    <!-- SEO & Google SERP Preview Card -->
                    <x-card title="Optimalisasi Mesin Pencari (SEO)" subtitle="Atur tampilan cuplikan judul, tautan, dan deskripsi artikel pada hasil penelusuran Google.">
                        <div class="space-y-5">
                            <!-- Live Google SERP Card Preview -->
                            <div>
                                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Pratinjau Hasil Pencarian Google</p>
                                <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-sm max-w-xl space-y-1">
                                    <!-- Google URL & Breadcrumb snippet -->
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-full bg-slate-100 flex items-center justify-center text-xs font-bold text-slate-700">
                                            M
                                        </div>
                                        <div class="leading-tight truncate">
                                            <p class="text-[11px] font-semibold text-slate-800 truncate">{{ config('app.name', 'Mad Tech') }}</p>
                                            <p class="text-[10px] text-slate-500 font-mono truncate">{{ url('/blog') }}/<span x-text="slug || 'judul-artikel'"></span></p>
                                        </div>
                                    </div>

                                    <!-- Google Blue Title snippet -->
                                    <h4
                                        class="text-base font-medium text-[#1a0dab] hover:underline cursor-pointer line-clamp-1 pt-1"
                                        x-text="computedMetaTitle"
                                    ></h4>

                                    <!-- Google Description snippet -->
                                    <p
                                        class="text-xs text-slate-600 line-clamp-2 leading-relaxed"
                                        x-text="computedMetaDescription"
                                    ></p>
                                </div>
                            </div>

                            <!-- Focus Keyword & SEO Checklist -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                                <div>
                                    <x-input
                                        name="focus_keyword"
                                        label="Kata Kunci Utama (Focus Keyword)"
                                        x-model="focusKeyword"
                                        placeholder="Contoh: Laravel 12 Tutorial"
                                        helper="Kata kunci utama yang ditargetkan pada artikel."
                                    />
                                </div>

                                <!-- SEO Indicators List -->
                                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs space-y-2">
                                    <p class="font-bold text-slate-700 text-[11px] uppercase tracking-wider">Pemeriksaan SEO Otomatis:</p>
                                    <div class="space-y-1.5 text-[11px]">
                                        <div class="flex items-center gap-1.5">
                                            <span class="w-3.5 h-3.5 rounded-full flex items-center justify-center text-[9px] text-white" :class="isKeywordInTitle ? 'bg-emerald-500' : 'bg-slate-300'">
                                                ✓
                                            </span>
                                            <span :class="isKeywordInTitle ? 'text-emerald-700 font-semibold' : 'text-slate-500'">Kata kunci ada di Judul Artikel</span>
                                        </div>

                                        <div class="flex items-center gap-1.5">
                                            <span class="w-3.5 h-3.5 rounded-full flex items-center justify-center text-[9px] text-white" :class="isKeywordInDescription ? 'bg-emerald-500' : 'bg-slate-300'">
                                                ✓
                                            </span>
                                            <span :class="isKeywordInDescription ? 'text-emerald-700 font-semibold' : 'text-slate-500'">Kata kunci ada di Deskripsi Penelusuran</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Meta Title with Counter -->
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="meta_title" class="text-xs font-semibold uppercase tracking-wider text-slate-700">
                                        Judul Meta (Meta Title)
                                    </label>
                                    <span class="text-[11px] font-mono text-slate-400" :class="metaTitle.length > 60 ? 'text-rose-500 font-bold' : ''">
                                        <span x-text="metaTitle.length"></span> / 60 Karakter
                                    </span>
                                </div>
                                <input
                                    type="text"
                                    id="meta_title"
                                    name="meta_title"
                                    x-model="metaTitle"
                                    placeholder="Biarkan kosong untuk menggunakan judul utama secara otomatis"
                                    class="w-full rounded-xl bg-white text-slate-900 text-sm py-2.5 px-3.5 border border-slate-200 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all"
                                />
                                <p class="text-xs text-slate-400 mt-1">Disarankan antara 50 - 60 karakter agar tidak terpotong di Google.</p>
                            </div>

                            <!-- Meta Description with Counter -->
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="meta_description" class="text-xs font-semibold uppercase tracking-wider text-slate-700">
                                        Deskripsi Meta (Meta Description)
                                    </label>
                                    <span class="text-[11px] font-mono text-slate-400" :class="metaDescription.length > 160 ? 'text-rose-500 font-bold' : ''">
                                        <span x-text="metaDescription.length"></span> / 160 Karakter
                                    </span>
                                </div>
                                <textarea
                                    id="meta_description"
                                    name="meta_description"
                                    x-model="metaDescription"
                                    rows="3"
                                    placeholder="Ringkasan informatif yang akan dibaca oleh pengunjung pada hasil pencarian..."
                                    class="w-full rounded-xl bg-white text-slate-900 text-sm p-3.5 border border-slate-200 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none transition-all"
                                ></textarea>
                                <p class="text-xs text-slate-400 mt-1">Disarankan antara 120 - 160 karakter untuk tingkat klik (CTR) maksimal.</p>
                            </div>

                            <!-- Advanced SEO Options: Canonical URL & Noindex -->
                            <div class="pt-3 border-t border-slate-100 grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <x-input
                                        name="canonical_url"
                                        label="Canonical URL (Opsional)"
                                        :value="old('canonical_url', $article->canonical_url)"
                                        placeholder="https://..."
                                        helper="Gunakan jika artikel ini merupakan salinan dari URL lain."
                                    />
                                </div>

                                <div class="flex items-center gap-2 mt-6">
                                    <input
                                        type="checkbox"
                                        name="noindex"
                                        value="1"
                                        id="noindex"
                                        {{ old('noindex', $article->noindex) ? 'checked' : '' }}
                                        class="rounded-md border-slate-300 text-[#00B7FF] focus:ring-[#00B7FF]/30 w-4 h-4"
                                    />
                                    <label for="noindex" class="text-xs font-semibold text-slate-700 cursor-pointer">
                                        Sembunyikan dari Mesin Pencari (noindex)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </x-card>
                </div>

                <!-- RIGHT COLUMN (4 cols): Blogspot-Style Post Settings Sidebar -->
                <div class="lg:col-span-4 space-y-6">
                    <!-- Widget 1: Status & Jadwal Publikasi -->
                    <x-card title="Setelan Postingan" subtitle="Status dan jadwal visibilitas artikel">
                        <div class="space-y-4">
                            <!-- Status Selector -->
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Status Publikasi
                                </label>
                                <select
                                    name="status"
                                    x-model="status"
                                    class="w-full px-3 py-2 text-xs font-semibold rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#00B7FF]/30"
                                >
                                    <option value="draft">Draf (Disimpan privat)</option>
                                    <option value="published">Dipublikasikan (Publik)</option>
                                    <option value="archived">Diarsipkan</option>
                                </select>
                            </div>

                            <!-- Published At Date & Time -->
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Waktu Publikasi
                                </label>
                                <input
                                    type="datetime-local"
                                    name="published_at"
                                    value="{{ old('published_at', $article->published_at ? $article->published_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}"
                                    class="w-full px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#00B7FF]/30"
                                />
                                <p class="text-[11px] text-slate-400 mt-1">Biarkan saat ini untuk langsung tayang atau tentukan jadwal masa depan.</p>
                            </div>
                        </div>
                    </x-card>

                    <!-- Widget 2: Kategori Artikel -->
                    <x-card title="Kategori" subtitle="Kelompokkan artikel berdasarkan topik">
                        <div class="space-y-3">
                            <div>
                                <select
                                    name="category_id"
                                    class="w-full px-3 py-2.5 text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#00B7FF]/30"
                                >
                                    <option value="">Pilih Kategori...</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ old('category_id', $article->category_id) == $cat->id ? 'selected' : '' }}>
                                            {{ $cat->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="text-right">
                                <a
                                    href="{{ route('admin.categories.index') }}"
                                    target="_blank"
                                    class="text-xs font-semibold text-[#00B7FF] hover:underline inline-flex items-center gap-1"
                                >
                                    <span>+ Kelola Kategori</span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                            </div>
                        </div>
                    </x-card>

                    <!-- Widget 3: Label / Tag Artikel -->
                    <x-card title="Label / Tag" subtitle="Tanda tag topik artikel (seperti Blogspot labels)">
                        <div>
                            <x-input
                                name="tags"
                                placeholder="Laravel, Tutorial, Tips Web"
                                :value="old('tags', $article->tags_string)"
                                helper="Pisahkan beberapa tag dengan tanda koma (,)"
                            />
                        </div>
                    </x-card>

                    <!-- Widget 4: Gambar Utama / Featured Image -->
                    <x-card title="Gambar Utama" subtitle="Thumbnail tampilan artikel pada kartu blog">
                        <div>
                            <x-media-picker
                                name="featured_image"
                                label="Pilih Gambar Thumbnail"
                                :value="old('featured_image', $article->featured_image)"
                                buttonText="Pilih dari Media Library"
                                helper="Format WebP/JPG/PNG. Disarankan rasio 16:9."
                            />
                        </div>
                    </x-card>

                    <!-- Widget 5: Ringkasan Artikel (Excerpt) -->
                    <x-card title="Ringkasan (Excerpt)" subtitle="Cuplikan singkat teks pembuka artikel">
                        <div>
                            <textarea
                                name="excerpt"
                                x-model="excerpt"
                                rows="3"
                                placeholder="Tuliskan 1 - 2 kalimat ringkasan artikel..."
                                class="w-full rounded-xl bg-slate-50 text-slate-900 text-xs p-3 border border-slate-200 focus:border-[#00B7FF] focus:outline-none transition-all"
                            >{{ old('excerpt', $article->excerpt) }}</textarea>
                            <p class="text-[11px] text-slate-400 mt-1">Ditampilkan pada kartu daftar artikel sebelum pembaca membuka postingan penuh.</p>
                        </div>
                    </x-card>
                </div>
            </div>
        </form>
    </div>
</x-layouts.admin>
