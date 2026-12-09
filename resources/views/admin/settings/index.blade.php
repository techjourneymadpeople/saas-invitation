<x-layouts.admin title="Pusat Pengaturan">
    <div x-data="{
        activeTab: '{{ in_array(request('tab'), ['system', 'localization']) ? 'system' : (request('tab') === 'branding' ? 'branding' : 'web') }}',
        switchTab(tab) {
            this.activeTab = tab;
            const url = new URL(window.location);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url);
        }
    }">
        <!-- Page Header -->
        <x-page-header
            title="Pusat Pengaturan"
            description="Konfigurasi terpadu website publik, performa operasional sistem & kuota penyimpanan, serta identitas visual white-label."
        >
            <x-slot:actions>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-cyan-100 dark:bg-cyan-900/40 text-cyan-700 dark:text-cyan-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-cyan-500 mr-1.5 animate-pulse"></span>
                        Database Dynamic Mode
                    </span>
                </div>
            </x-slot:actions>
        </x-page-header>

        <!-- Category Tabs Navigation -->
        <div class="mb-6 flex flex-wrap items-center p-1.5 bg-slate-100 dark:bg-slate-800/80 rounded-2xl border border-slate-200/80 dark:border-slate-800 max-w-fit shadow-xs gap-1">
            <button
                type="button"
                @click="switchTab('web')"
                :class="activeTab === 'web' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium'"
                class="px-5 py-2.5 rounded-xl text-xs transition-all flex items-center gap-2"
            >
                <svg class="w-4 h-4 text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                </svg>
                <span>1. Pengaturan Web</span>
                <span class="text-[10px] uppercase tracking-wider px-1.5 py-0.5 rounded-md bg-cyan-50 dark:bg-cyan-950 text-cyan-600 dark:text-cyan-400 font-bold">Standard</span>
            </button>

            <button
                type="button"
                @click="switchTab('system')"
                :class="activeTab === 'system' || activeTab === 'localization' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium'"
                class="px-5 py-2.5 rounded-xl text-xs transition-all flex items-center gap-2"
            >
                <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span>2. Pengaturan Sistem</span>
                <span class="text-[10px] uppercase tracking-wider px-1.5 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400 font-bold">Standard</span>
            </button>

            <button
                type="button"
                @click="switchTab('branding')"
                :class="activeTab === 'branding' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm font-bold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium'"
                class="px-5 py-2.5 rounded-xl text-xs transition-all flex items-center gap-2"
            >
                <svg class="w-4 h-4 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
                </svg>
                <span>3. Branding Admin Panel</span>
                <span class="text-[10px] uppercase tracking-wider px-1.5 py-0.5 rounded-md bg-purple-50 dark:bg-purple-950 text-purple-600 dark:text-purple-400 font-bold">White Label</span>
            </button>
        </div>

        <!-- TAB 1: PENGATURAN WEB (PUBLIC WEBSITE CONFIGURATION) -->
        <div x-show="activeTab === 'web'" x-cloak class="space-y-6">
            <form action="{{ route('admin.settings.web.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div
                    x-data="{
                        siteName: @js(old('site_name', $website->site_name ?? '')),
                        siteUrl: @js(old('site_url', $website->site_url ?? config('app.url'))),
                        metaTitle: @js(old('meta_title', $website->meta_title ?? '')),
                        metaDescription: @js(old('meta_description', $website->meta_description ?? '')),
                        metaSiteName: @js(old('meta_site_name', $website->meta_site_name ?? '')),
                        metaOgImage: @js(old('meta_og_image', $website->meta_og_image ?? '')),
                        siteFavicon: @js(old('site_favicon', $website->site_favicon ?? '')),
                        previewTab: 'google',
                        get displayTitle() {
                            return (this.metaTitle && this.metaTitle.trim()) ? this.metaTitle.trim() : ((this.siteName && this.siteName.trim()) ? this.siteName.trim() + ' — Solusi Digital Modern' : 'Judul Halaman Website Publik');
                        },
                        get displaySiteName() {
                            return (this.metaSiteName && this.metaSiteName.trim()) ? this.metaSiteName.trim() : ((this.siteName && this.siteName.trim()) ? this.siteName.trim() : 'Nama Website');
                        },
                        get displayDesc() {
                            return (this.metaDescription && this.metaDescription.trim()) ? this.metaDescription.trim() : 'Deskripsi cuplikan website publik Anda akan tampil di sini. Pastikan menyusun ringkasan yang menarik dan informatif antara 50 hingga 160 karakter untuk hasil SEO maksimal.';
                        },
                        get displayHostname() {
                            try {
                                const parsed = new URL(this.siteUrl || window.location.origin);
                                return parsed.hostname;
                            } catch(e) {
                                return this.siteUrl || window.location.hostname;
                            }
                        }
                    }"
                    class="space-y-6"
                >
                    <!-- 1.1 UMUM & IDENTITAS WEBSITE PUBLIK -->
                    <x-card title="1.1 Umum & Identitas Website Publik" subtitle="Informasi fundamental website publik, nama organisasi, tautan domain, aset logo, dan kontak resmi pengunjung.">
                        <div class="space-y-6">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <x-input
                                        label="Nama Website Publik"
                                        name="site_name"
                                        :value="old('site_name', $website->site_name)"
                                        placeholder="Contoh: Mad Tech Journey"
                                        :required="true"
                                        helper="Nama resmi website publik yang muncul di judul halaman dan header."
                                        @input="siteName = $event.target.value"
                                    />
                                </div>

                                <div>
                                    <x-input
                                        label="Nama Organisasi / Perusahaan"
                                        name="organization_name"
                                        :value="old('organization_name', $website->organization_name)"
                                        placeholder="Contoh: PT Mad Tech Indonesia"
                                        :required="true"
                                        helper="Entitas resmi atau badan hukum pemilik website publik ini."
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <x-input
                                        label="URL Website Publik (Domain Utama)"
                                        name="site_url"
                                        type="url"
                                        :value="old('site_url', $website->site_url ?? config('app.url'))"
                                        placeholder="https://domainanda.com"
                                        helper="URL basis website publik lengkap dengan protokol https://."
                                        @input="siteUrl = $event.target.value"
                                    >
                                        <x-slot:icon>
                                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                            </svg>
                                        </x-slot:icon>
                                    </x-input>
                                </div>

                                <div>
                                    <x-input
                                        label="Teks Hak Cipta / Footer (Copyright)"
                                        name="copyright_text"
                                        :value="old('copyright_text', $website->copyright_text)"
                                        placeholder="Contoh: © 2026 Tech Journey Mad People. All rights reserved."
                                        helper="Kalimat hak cipta yang dicantumkan pada bagian footer website."
                                    />
                                </div>
                            </div>

                            <div>
                                <x-form.textarea
                                    label="Deskripsi Profil Singkat Website"
                                    name="site_description"
                                    :value="old('site_description', $website->site_description)"
                                    rows="3"
                                    placeholder="Jelaskan ringkasan profil, visi, atau layanan yang disediakan oleh website publik Anda..."
                                    helper="Digunakan oleh frontend publik untuk ringkasan profil atau pengantar landing page."
                                />
                            </div>

                            <!-- Logo & Favicon Media Pickers -->
                            <div class="p-5 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-800">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-4 flex items-center gap-2">
                                    <svg class="w-4 h-4 text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    Aset Visual: Logo & Favicon Website Publik
                                </h4>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                    <div>
                                        <x-media-picker
                                            name="site_logo"
                                            label="Logo Website Publik"
                                            :value="old('site_logo', $website->site_logo)"
                                            buttonText="Pilih Logo dari Media Library"
                                            helper="Format: SVG, WebP, PNG transparan. Rekomendasi dimensi 250x60px."
                                        />
                                    </div>
                                    <div>
                                        <x-media-picker
                                            name="site_favicon"
                                            label="Favicon Tab Browser"
                                            :value="old('site_favicon', $website->site_favicon)"
                                            buttonText="Pilih Favicon dari Media Library"
                                            helper="Format: ICO, PNG 32x32 atau 64x64, SVG. Ditampilkan pada tab browser pengunjung."
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Kontak Publik -->
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-4 flex items-center gap-2">
                                    <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                    Kontak Publik & Alamat Kantor
                                </h4>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                                    <x-input
                                        label="Email Kontak Publik"
                                        name="contact_email"
                                        type="email"
                                        :value="old('contact_email', $website->contact_email)"
                                        placeholder="halo@domainanda.com"
                                        helper="Alamat email kontak resmi untuk pengunjung publik."
                                    >
                                        <x-slot:icon>
                                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                                            </svg>
                                        </x-slot:icon>
                                    </x-input>

                                    <x-input
                                        label="Telepon / WhatsApp Resmi"
                                        name="contact_phone"
                                        :value="old('contact_phone', $website->contact_phone)"
                                        placeholder="+62 812-3456-7890"
                                        helper="Nomor saluran telepon layanan pelanggan atau WhatsApp."
                                    >
                                        <x-slot:icon>
                                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                            </svg>
                                        </x-slot:icon>
                                    </x-input>

                                    <x-input
                                        label="Alamat Kantor Fisik"
                                        name="office_address"
                                        :value="old('office_address', $website->office_address)"
                                        placeholder="Gedung Cyber 2 Lt. 15, Jakarta"
                                        helper="Alamat lokasi fisik kantor yang ditampilkan di website."
                                    >
                                        <x-slot:icon>
                                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                        </x-slot:icon>
                                    </x-input>
                                </div>
                            </div>
                        </div>
                    </x-card>

                    <!-- 1.2 SEO & METADATA PENCARIAN -->
                    <x-card title="1.2 SEO & Metadata Pencarian" subtitle="Konfigurasi optimasi mesin pencari (SEO), cuplikan hasil pencarian (SERP), Open Graph image, dan data terstruktur Schema.org.">
                        <div class="space-y-6">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <x-input
                                        label="Meta Title Default"
                                        name="meta_title"
                                        :value="old('meta_title', $website->meta_title)"
                                        placeholder="Contoh: Platform Digital Terpadu & Solusi Kreatif"
                                        helper="Judul utama website yang muncul di tab browser dan hasil pencarian Google (Rekomendasi: 50-60 karakter)."
                                        @input="metaTitle = $event.target.value"
                                    />
                                </div>

                                <div>
                                    <x-input
                                        label="Nama Situs di Pencarian (Meta Site Name)"
                                        name="meta_site_name"
                                        :value="old('meta_site_name', $website->meta_site_name)"
                                        placeholder="Contoh: Mad Tech Journey"
                                        helper="Nama brand situs yang ditampilkan oleh Google SERP di atas judul snippet dan tag og:site_name."
                                        @input="metaSiteName = $event.target.value"
                                    />
                                </div>
                            </div>

                            <!-- Meta Description with Character Counter -->
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                                        Meta Description Default
                                    </label>
                                    <span
                                        class="text-xs font-mono font-medium px-2 py-0.5 rounded-md"
                                        :class="metaDescription.length > 160 ? 'bg-rose-100 text-rose-600 dark:bg-rose-950 dark:text-rose-400 font-bold' : (metaDescription.length >= 50 ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400')"
                                        x-text="metaDescription.length + ' / 160 karakter (Rekomendasi 50 - 160)'"
                                    ></span>
                                </div>
                                <textarea
                                    name="meta_description"
                                    rows="3"
                                    placeholder="Tuliskan rangkuman menarik tentang website Anda yang mengundang pengunjung mengklik tautan dari Google..."
                                    class="w-full rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm transition-all duration-150 p-3.5 border border-slate-200 dark:border-slate-700 hover:border-slate-300 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 focus:outline-none resize-y"
                                    @input="metaDescription = $event.target.value"
                                >{{ old('meta_description', $website->meta_description) }}</textarea>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Cuplikan teks ringkasan yang menjelaskan isi website saat muncul di halaman hasil pencarian.</p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <x-media-picker
                                        name="meta_og_image"
                                        label="Default Open Graph / Social Share Image"
                                        :value="old('meta_og_image', $website->meta_og_image)"
                                        buttonText="Pilih Gambar OG dari Media Library"
                                        helper="Gambar thumbnail saat link website dibagikan ke WhatsApp, LinkedIn, Facebook, dan X. Rasio 1.91:1 (Rekomendasi 1200x630px)."
                                    />
                                </div>

                                <div>
                                    <x-input
                                        label="Token Verifikasi Google Search Console"
                                        name="google_search_console_token"
                                        :value="old('google_search_console_token', $website->google_search_console_token)"
                                        placeholder="Contoh: gsc-verify-token-xyz123"
                                        helper="Nilai kode verifikasi kepemilikan situs dari Google Search Console (content attribute dari meta tag)."
                                    >
                                        <x-slot:icon>
                                            <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                            </svg>
                                        </x-slot:icon>
                                    </x-input>
                                </div>
                            </div>

                            <!-- Robots Indexing Switch -->
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-800">
                                <x-form.toggle
                                    name="robots_indexing"
                                    label="Izinkan Mesin Pencari Mengindeks Website (Search Engine Indexing)"
                                    description="Jika diaktifkan, robot perayap Google akan membaca dan menaruh website Anda pada indeks pencarian (index, follow). Nonaktifkan jika website masih dalam tahap pengembangan (noindex, nofollow)."
                                    :checked="old('robots_indexing', $website->robots_indexing ?? true)"
                                />
                            </div>

                            <!-- Schema.org JSON-LD Structured Data -->
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                                    Data Terstruktur Schema.org (JSON-LD)
                                </label>
                                <textarea
                                    name="schema_org_json"
                                    rows="4"
                                    placeholder='{
  "@@context": "https://schema.org",
  "@@type": "Organization",
  "name": "Tech Journey Mad People",
  "url": "https://domainanda.com"
}'
                                    class="w-full rounded-xl bg-slate-900 text-emerald-400 font-mono text-xs transition-all duration-150 p-4 border border-slate-700 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:outline-none resize-y"
                                >{{ old('schema_org_json', $website->schema_org_json) }}</textarea>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Format JSON-LD standar schema.org untuk membantu Google memahami struktur data entitas website Anda.</p>
                            </div>

                            <!-- LIVE PREVIEW CONTAINER (SERP & SOCIAL CARD) -->
                            <div class="mt-8 pt-6 border-t border-slate-200 dark:border-slate-800">
                                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-4">
                                    <div>
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full bg-cyan-500 animate-ping"></span>
                                            Pratinjau Langsung (Live Visual Previews)
                                        </h4>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">Simulasi tampilan website publik saat ditemukan di mesin pencari atau dibagikan ke jejaring sosial.</p>
                                    </div>
                                    <div class="flex items-center p-1 bg-slate-100 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 text-xs">
                                        <button
                                            type="button"
                                            @click="previewTab = 'google'"
                                            :class="previewTab === 'google' ? 'bg-white dark:bg-slate-700 text-cyan-600 dark:text-cyan-400 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400'"
                                            class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1.5"
                                        >
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M12.48 10.92v3.28h7.84c-.24 1.84-.853 3.187-1.787 4.133-1.147 1.147-2.933 2.4-6.053 2.4-4.827 0-8.6-3.893-8.6-8.72s3.773-8.72 8.6-8.72c2.6 0 4.507 1.027 5.907 2.347l2.307-2.307C18.747 1.44 16.133 0 12.48 0 5.867 0 .307 5.387.307 12s5.56 12 12.173 12c3.573 0 6.267-1.173 8.373-3.36 2.16-2.16 2.84-5.213 2.84-7.667 0-.76-.053-1.467-.173-2.053H12.48z"/>
                                            </svg>
                                            Google SERP
                                        </button>
                                        <button
                                            type="button"
                                            @click="previewTab = 'social'"
                                            :class="previewTab === 'social' ? 'bg-white dark:bg-slate-700 text-cyan-600 dark:text-cyan-400 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400'"
                                            class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1.5"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                                            </svg>
                                            Social Share Card
                                        </button>
                                    </div>
                                </div>

                                <!-- Tab Google SERP Mockup -->
                                <div x-show="previewTab === 'google'" class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm transition-all max-w-2xl">
                                    <div class="flex items-center gap-3 mb-2">
                                        <div class="w-7 h-7 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center shrink-0 border border-slate-200 dark:border-slate-700 overflow-hidden">
                                            <template x-if="siteFavicon">
                                                <img :src="siteFavicon" class="w-4 h-4 object-contain" alt="Favicon">
                                            </template>
                                            <template x-if="!siteFavicon">
                                                <svg class="w-3.5 h-3.5 text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                                                </svg>
                                            </template>
                                        </div>
                                        <div class="flex flex-col min-w-0">
                                            <span class="text-xs font-medium text-slate-800 dark:text-slate-200 truncate" x-text="displaySiteName"></span>
                                            <span class="text-[11px] text-slate-500 dark:text-slate-400 font-mono truncate" x-text="'https://' + displayHostname"></span>
                                        </div>
                                    </div>
                                    <a href="javascript:void(0)" class="block text-lg font-medium text-[#1a0dab] dark:text-[#8ab4f8] hover:underline mb-1 transition-colors leading-snug line-clamp-1" x-text="displayTitle"></a>
                                    <p class="text-xs text-[#4d5156] dark:text-[#bdc1c6] leading-relaxed line-clamp-2" x-text="displayDesc"></p>
                                </div>

                                <!-- Tab Social Share Card Mockup -->
                                <div x-show="previewTab === 'social'" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden shadow-sm transition-all max-w-lg">
                                    <div class="h-48 w-full bg-slate-100 dark:bg-slate-800 relative flex items-center justify-center overflow-hidden border-b border-slate-200 dark:border-slate-800">
                                        <template x-if="metaOgImage">
                                            <img :src="metaOgImage" class="w-full h-full object-cover" alt="OG Preview">
                                        </template>
                                        <template x-if="!metaOgImage">
                                            <div class="flex flex-col items-center justify-center text-slate-400 gap-2 p-6 text-center">
                                                <div class="w-12 h-12 rounded-2xl bg-cyan-50 dark:bg-cyan-950/60 text-cyan-500 flex items-center justify-center">
                                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                    </svg>
                                                </div>
                                                <span class="text-xs font-medium">Belum ada Default Open Graph Image dipilih</span>
                                                <span class="text-[10px] text-slate-400">Pilih gambar rasio 1200x630px di atas untuk mengaktifkan preview</span>
                                            </div>
                                        </template>
                                    </div>
                                    <div class="p-4 space-y-1 bg-slate-50/50 dark:bg-slate-900/50">
                                        <span class="text-[10px] font-mono uppercase tracking-wider text-slate-400 font-semibold block" x-text="displayHostname"></span>
                                        <h5 class="text-sm font-bold text-slate-900 dark:text-white line-clamp-1" x-text="displayTitle"></h5>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed" x-text="displayDesc"></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </x-card>

                    <!-- 1.3 MEDIA SOSIAL -->
                    <x-card title="1.3 Tautan Media Sosial Resmi" subtitle="Tautan saluran profil media sosial resmi organisasi yang ditampilkan di header, footer, atau landing page.">
                        <div class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <x-input
                                    label="Instagram"
                                    name="social_instagram"
                                    :value="old('social_instagram', $website->social_instagram)"
                                    placeholder="https://instagram.com/madtechpeople"
                                    helper="URL profil Instagram resmi."
                                >
                                    <x-slot:icon>
                                        <svg class="w-4 h-4 text-pink-500" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                                        </svg>
                                    </x-slot:icon>
                                </x-input>

                                <x-input
                                    label="Facebook"
                                    name="social_facebook"
                                    :value="old('social_facebook', $website->social_facebook)"
                                    placeholder="https://facebook.com/madtechpeople"
                                    helper="URL halaman Facebook resmi."
                                >
                                    <x-slot:icon>
                                        <svg class="w-4 h-4 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                                        </svg>
                                    </x-slot:icon>
                                </x-input>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <x-input
                                    label="TikTok"
                                    name="social_tiktok"
                                    :value="old('social_tiktok', $website->social_tiktok)"
                                    placeholder="https://tiktok.com/@madtechpeople"
                                    helper="URL profil TikTok resmi."
                                >
                                    <x-slot:icon>
                                        <svg class="w-4 h-4 text-slate-800 dark:text-slate-100" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.24 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/>
                                        </svg>
                                    </x-slot:icon>
                                </x-input>

                                <x-input
                                    label="YouTube"
                                    name="social_youtube"
                                    :value="old('social_youtube', $website->social_youtube)"
                                    placeholder="https://youtube.com/@madtechpeople"
                                    helper="URL channel YouTube resmi."
                                >
                                    <x-slot:icon>
                                        <svg class="w-4 h-4 text-red-600" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                                        </svg>
                                    </x-slot:icon>
                                </x-input>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <x-input
                                    label="LinkedIn"
                                    name="social_linkedin"
                                    :value="old('social_linkedin', $website->social_linkedin)"
                                    placeholder="https://linkedin.com/company/madtechpeople"
                                    helper="URL profil LinkedIn organisasi atau perusahaan."
                                >
                                    <x-slot:icon>
                                        <svg class="w-4 h-4 text-sky-600" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/>
                                        </svg>
                                    </x-slot:icon>
                                </x-input>

                                <x-input
                                    label="X (Twitter)"
                                    name="social_x"
                                    :value="old('social_x', $website->social_x)"
                                    placeholder="https://x.com/madtechpeople"
                                    helper="URL akun resmi di platform X / Twitter."
                                >
                                    <x-slot:icon>
                                        <svg class="w-4 h-4 text-slate-900 dark:text-white" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                                        </svg>
                                    </x-slot:icon>
                                </x-input>
                            </div>

                            <div>
                                <x-input
                                    label="Tautan WhatsApp Chat Resmi"
                                    name="social_whatsapp"
                                    :value="old('social_whatsapp', $website->social_whatsapp)"
                                    placeholder="https://wa.me/6281234567890?text=Halo%20Admin"
                                    helper="Tautan langsung wa.me atau kontak WhatsApp resmi untuk tombol chat cepat di website publik."
                                >
                                    <x-slot:icon>
                                        <svg class="w-4 h-4 text-emerald-500" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                                        </svg>
                                    </x-slot:icon>
                                </x-input>
                            </div>
                        </div>
                    </x-card>

                    <!-- 1.4 MODE PEMELIHARAAN WEBSITE PUBLIK -->
                    <x-card title="1.4 Mode Pemeliharaan Website Publik" subtitle="Kontrol status pemeliharaan khusus pengunjung frontend publik tanpa mematikan sistem backend atau akses Admin Panel.">
                        <div class="space-y-5">
                            <!-- Info Alert Clarification -->
                            <div class="p-4 rounded-2xl bg-cyan-50 dark:bg-cyan-950/40 border border-cyan-200/80 dark:border-cyan-800 flex items-start gap-3">
                                <div class="w-8 h-8 rounded-xl bg-cyan-500/10 text-cyan-600 dark:text-cyan-400 flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div class="text-xs text-slate-600 dark:text-slate-300 space-y-1">
                                    <span class="font-bold text-slate-800 dark:text-white block">Perbedaan Mode Pemeliharaan:</span>
                                    <p>Saklar ini hanya mengontrol tampilan frontend website publik (Landing Page / Web Pengunjung). Seluruh dashboard Admin Panel, API, dan sistem autentikasi tetap berjalan normal tanpa kendala. Untuk mematikan seluruh aplikasi secara global via HTTP 503, gunakan <strong>Mode Maintenance Sistem</strong> di Tab 2.</p>
                                </div>
                            </div>

                            <!-- Maintenance Toggle -->
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-800">
                                <x-form.toggle
                                    name="maintenance_enabled"
                                    label="Aktifkan Pemeliharaan Website Publik"
                                    description="Tampilkan halaman pemberitahuan pemeliharaan untuk semua pengunjung yang mengakses halaman depan website."
                                    :checked="old('maintenance_enabled', $website->maintenance_enabled ?? false)"
                                />
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <x-input
                                        label="Judul Pengumuman Pemeliharaan"
                                        name="maintenance_title"
                                        :value="old('maintenance_title', $website->maintenance_title ?? 'Website Sedang Dalam Pemeliharaan')"
                                        placeholder="Website Sedang Dalam Pemeliharaan"
                                        helper="Headline utama yang menyapa pengunjung saat halaman dibuka."
                                    />
                                </div>

                                <div>
                                    <x-input
                                        label="Estimasi Waktu Selesai (Opsional)"
                                        name="maintenance_estimated_end"
                                        :value="old('maintenance_estimated_end', $website->maintenance_estimated_end)"
                                        placeholder="Contoh: 25 Oktober 2026 pukul 18:00 WIB"
                                        helper="Perkiraan waktu hingga website dapat diakses kembali oleh publik."
                                    />
                                </div>
                            </div>

                            <div>
                                <x-form.textarea
                                    label="Pesan Informasi Pemeliharaan untuk Pengunjung"
                                    name="maintenance_message"
                                    :value="old('maintenance_message', $website->maintenance_message ?? 'Kami sedang melakukan pemeliharaan berkala untuk meningkatkan kualitas layanan dan performa website. Silakan berkunjung kembali dalam beberapa saat.')"
                                    rows="3"
                                    placeholder="Tuliskan instruksi atau permohonan maaf kepada pengunjung..."
                                    helper="Pesan penjelasan rinci yang muncul di bawah headline pengumuman pemeliharaan."
                                />
                            </div>
                        </div>
                    </x-card>

                    <!-- Action Button -->
                    <div class="flex items-center justify-end">
                        <x-button
                            type="submit"
                            variant="gradient"
                            size="md"
                            class="font-bold shadow-lg shadow-cyan-500/25"
                        >
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Simpan Pengaturan Web
                        </x-button>
                    </div>
                </div>
            </form>
        </div>

        <!-- TAB 2: PENGATURAN SISTEM (SYSTEM, STORAGE & LOCALIZATION) -->
        <div x-show="activeTab === 'system' || activeTab === 'localization'" x-cloak class="space-y-6">
            @if ($isDown ?? false)
                <!-- Maintenance Alert Banner -->
                <div class="p-4 rounded-2xl bg-amber-500 text-white shadow-lg shadow-amber-500/25 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 animate-pulse">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-sm font-black">Mode Pemeliharaan (Maintenance) Saat Ini AKTIF!</h4>
                            <p class="text-xs text-amber-100">Pengunjung umum melihat halaman 503. Panel admin tetap bisa diakses.</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="text-amber-100">Bypass URL:</span>
                        <a href="{{ $bypassUrl ?? url('/') }}" target="_blank" class="px-3 py-1 bg-white text-amber-900 rounded-xl font-bold font-mono text-[11px] hover:bg-amber-50 transition-colors">
                            {{ $bypassUrl ?? url('/') }} &rarr;
                        </a>
                    </div>
                </div>
            @endif

            <!-- Storage Capacity Warning Banner (if threshold reached) -->
            @if ($storageSummary['is_warning'] ?? false)
                <div class="p-4 rounded-2xl {{ $storageSummary['is_full'] ? 'bg-rose-500 text-white shadow-rose-500/25' : 'bg-amber-500 text-white shadow-amber-500/25' }} shadow-lg flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold">
                                {{ $storageSummary['is_full'] ? 'Peringatan Kritis: Kapasitas Penyimpanan Telah Penuh!' : 'Perhatian: Kapasitas Penyimpanan Mendekati Batas Maksimal!' }}
                            </h4>
                            <p class="text-xs {{ $storageSummary['is_full'] ? 'text-rose-100' : 'text-amber-100' }}">
                                Terpakai {{ $storageSummary['used_formatted'] }} ({{ $storageSummary['percentage'] }}%) dari kuota {{ $storageSummary['limit_formatted'] }}.
                            </p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-white/20 text-xs font-mono font-bold">
                        Sisa: {{ $storageSummary['remaining_formatted'] }}
                    </span>
                </div>
            @endif

            <form
                action="{{ route('admin.settings.system.update') }}"
                method="POST"
                x-data="{
                    storagePreset: '{{ in_array($systemStorageLimitMb, [512, 1024, 2048, 5120, 10240, 20480]) ? $systemStorageLimitMb : 'custom' }}',
                    storageCustomMb: {{ old('storage_limit_mb', $systemStorageLimitMb) }},
                    maxUploadPreset: '{{ in_array($systemMaxUploadMb, [2, 5, 10, 20, 50, 100]) ? $systemMaxUploadMb : 'custom' }}',
                    maxUploadCustomMb: {{ old('max_upload_file_mb', $systemMaxUploadMb) }},
                    warningPercent: {{ old('storage_warning_threshold_percent', $storageSummary['warning_threshold'] ?? 80) }},
                    isRegOpen: {{ old('allow_registration', $system->allow_registration) ? 'true' : 'false' }},
                    isDown: {{ old('maintenance_mode', $isDown ?? $system->maintenance_mode) ? 'true' : 'false' }},
                    setStoragePreset(val) {
                        this.storagePreset = val;
                        if (val !== 'custom') {
                            this.storageCustomMb = val;
                        }
                    },
                    setMaxUploadPreset(val) {
                        this.maxUploadPreset = val;
                        if (val !== 'custom') {
                            this.maxUploadCustomMb = val;
                        }
                    }
                }"
            >
                @csrf
                @method('PUT')

                <div class="space-y-6">
                    <!-- SECTION 2.2: ANTARMUKA PENYIMPANAN & KAPASITAS (STORAGE & CAPACITY) -->
                    <x-card
                        title="2.2 Antarmuka Penyimpanan & Kapasitas Berkas"
                        subtitle="Pantau volume penggunaan media secara real-time, atur kuota total penyimpanan, batas ukuran unggahan, dan disk storage aktif."
                    >
                        <div class="space-y-6">
                            <!-- Live Storage KPI Cards -->
                            <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                <!-- Card 1: Used Storage -->
                                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800 relative overflow-hidden">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            Ruang Terpakai
                                        </span>
                                        <span class="w-7 h-7 rounded-lg bg-cyan-100 dark:bg-cyan-900/40 text-cyan-600 dark:text-cyan-400 flex items-center justify-center">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7zM9 12h6m-6 4h4" />
                                            </svg>
                                        </span>
                                    </div>
                                    <p class="text-xl font-extrabold text-slate-900 dark:text-slate-100 font-mono">
                                        {{ $storageSummary['used_formatted'] }}
                                    </p>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 block mt-1">
                                        {{ $storageSummary['percentage'] }}% dari kuota total
                                    </span>
                                </div>

                                <!-- Card 2: Total Storage Limit -->
                                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800 relative overflow-hidden">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            Batas Kuota
                                        </span>
                                        <span class="w-7 h-7 rounded-lg bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                                            </svg>
                                        </span>
                                    </div>
                                    <p class="text-xl font-extrabold text-slate-900 dark:text-slate-100 font-mono">
                                        {{ $storageSummary['limit_formatted'] }}
                                    </p>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 block mt-1">
                                        Kuota Maksimal Aplikasi
                                    </span>
                                </div>

                                <!-- Card 3: Remaining Space -->
                                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800 relative overflow-hidden">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            Sisa Ruang
                                        </span>
                                        <span class="w-7 h-7 rounded-lg bg-purple-100 dark:bg-purple-900/40 text-purple-600 dark:text-purple-400 flex items-center justify-center">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                            </svg>
                                        </span>
                                    </div>
                                    <p class="text-xl font-extrabold text-slate-900 dark:text-slate-100 font-mono">
                                        {{ $storageSummary['remaining_formatted'] }}
                                    </p>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 block mt-1">
                                        Ruang kosong tersedia
                                    </span>
                                </div>

                                <!-- Card 4: Total Managed Media Files -->
                                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800 relative overflow-hidden">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            Total Berkas Media
                                        </span>
                                        <span class="w-7 h-7 rounded-lg bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                        </span>
                                    </div>
                                    <p class="text-xl font-extrabold text-slate-900 dark:text-slate-100 font-mono">
                                        {{ number_format($storageSummary['total_files_count']) }} Berkas
                                    </p>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 block mt-1">
                                        Tersimpan di disk <code class="text-cyan-600 dark:text-cyan-400 font-bold">{{ $storageSummary['active_disk'] }}</code>
                                    </span>
                                </div>
                            </div>

                            <!-- Live Animated Storage Progress Gauge -->
                            <div class="p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/80 space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                            Pengukur Kapasitas Media (Storage Gauge)
                                        </h4>
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold
                                            {{ $storageSummary['status'] === 'danger' ? 'bg-rose-100 dark:bg-rose-900/40 text-rose-600 dark:text-rose-400' : ($storageSummary['status'] === 'warning' ? 'bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400' : 'bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400') }}">
                                            {{ $storageSummary['status_label'] }} ({{ $storageSummary['percentage'] }}%)
                                        </span>
                                    </div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 flex items-center gap-2">
                                        <span>Ambang Peringatan:</span>
                                        <span class="font-mono font-bold text-amber-600 dark:text-amber-400" x-text="warningPercent + '%'">{{ $storageSummary['warning_threshold'] }}%</span>
                                    </div>
                                </div>

                                <!-- Progress Bar with Warning Marker -->
                                <div class="relative w-full bg-slate-200 dark:bg-slate-700 rounded-full h-4 overflow-hidden shadow-inner">
                                    <div
                                        class="h-4 rounded-full transition-all duration-700 ease-out {{ $storageSummary['status'] === 'danger' ? 'bg-gradient-to-r from-rose-500 to-red-600 shadow-md shadow-rose-500/30' : ($storageSummary['status'] === 'warning' ? 'bg-gradient-to-r from-amber-500 to-orange-500 shadow-md shadow-amber-500/30' : 'bg-gradient-to-r from-emerald-500 to-teal-500 shadow-md shadow-emerald-500/30') }}"
                                        style="width: {{ min(100, max(2, $storageSummary['percentage'])) }}%"
                                    ></div>
                                </div>

                                <div class="flex items-center justify-between text-[11px] text-slate-400 font-mono">
                                    <span>0 MB</span>
                                    <span class="text-amber-600 dark:text-amber-400 font-bold flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Peringatan (<span x-text="warningPercent + '%'">{{ $storageSummary['warning_threshold'] }}%</span>)
                                    </span>
                                    <span>{{ $storageSummary['limit_formatted'] }} (100%)</span>
                                </div>
                            </div>

                            <!-- Form Controls: Limits, Uploads & Storage Disk -->
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-2">
                                <!-- Storage Limit (MB) -->
                                <div class="space-y-3">
                                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                        Kapasitas Total Penyimpanan <span class="text-rose-500">*</span>
                                    </label>

                                    <!-- Quick Presets -->
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($storageLimitPresets as $presetMb => $presetLabel)
                                            <button
                                                type="button"
                                                @click="setStoragePreset({{ $presetMb }})"
                                                :class="storagePreset == {{ $presetMb }} ? 'bg-emerald-600 text-white font-bold shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                                                class="px-2.5 py-1.5 rounded-xl text-xs transition-colors font-mono"
                                            >
                                                {{ $presetLabel }}
                                            </button>
                                        @endforeach
                                        <button
                                            type="button"
                                            @click="setStoragePreset('custom')"
                                            :class="storagePreset === 'custom' ? 'bg-emerald-600 text-white font-bold shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                                            class="px-2.5 py-1.5 rounded-xl text-xs transition-colors font-medium"
                                        >
                                            Kustom
                                        </button>
                                    </div>

                                    <!-- Custom Input in MB -->
                                    <div class="relative">
                                        <input
                                            type="number"
                                            name="storage_limit_mb"
                                            min="100"
                                            max="1048576"
                                            required
                                            x-model.number="storageCustomMb"
                                            @input="storagePreset = 'custom'"
                                            class="w-full text-sm px-4 py-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 font-mono pr-14"
                                            placeholder="Contoh: 1024"
                                        />
                                        <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none text-xs font-bold text-slate-400">
                                            MB
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                                        <span>Konversi Kuota:</span>
                                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400" x-text="(storageCustomMb >= 1024 ? (storageCustomMb / 1024).toFixed(2) + ' GB' : storageCustomMb + ' MB')"></span>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        Batas total seluruh file media yang dapat disimpan. Jika penuh, sistem menolak upload baru.
                                    </p>
                                </div>

                                <!-- Max Upload File Size (MB) -->
                                <div class="space-y-3">
                                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                        Batas Maksimal Ukuran per Berkas <span class="text-rose-500">*</span>
                                    </label>

                                    <!-- Quick Presets -->
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($maxUploadPresets as $maxMb => $maxLabel)
                                            <button
                                                type="button"
                                                @click="setMaxUploadPreset({{ $maxMb }})"
                                                :class="maxUploadPreset == {{ $maxMb }} ? 'bg-cyan-600 text-white font-bold shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                                                class="px-2.5 py-1.5 rounded-xl text-xs transition-colors font-mono"
                                            >
                                                {{ $maxLabel }}
                                            </button>
                                        @endforeach
                                        <button
                                            type="button"
                                            @click="setMaxUploadPreset('custom')"
                                            :class="maxUploadPreset === 'custom' ? 'bg-cyan-600 text-white font-bold shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                                            class="px-2.5 py-1.5 rounded-xl text-xs transition-colors font-medium"
                                        >
                                            Kustom
                                        </button>
                                    </div>

                                    <!-- Custom Input in MB -->
                                    <div class="relative">
                                        <input
                                            type="number"
                                            name="max_upload_file_mb"
                                            min="1"
                                            max="500"
                                            required
                                            x-model.number="maxUploadCustomMb"
                                            @input="maxUploadPreset = 'custom'"
                                            class="w-full text-sm px-4 py-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-cyan-500/30 font-mono pr-14"
                                            placeholder="Contoh: 10"
                                        />
                                        <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none text-xs font-bold text-slate-400">
                                            MB
                                        </div>
                                    </div>

                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        Ukuran terbesar untuk 1 berkas media yang diizinkan untuk diunggah pada Media Library atau form lainnya.
                                    </p>
                                </div>

                                <!-- Warning Threshold Percentage -->
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between">
                                        <label class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                            Ambang Batas Peringatan Kapasitas <span class="text-rose-500">*</span>
                                        </label>
                                        <span class="px-2.5 py-0.5 rounded-lg bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 font-mono font-bold text-xs" x-text="warningPercent + '%'">
                                            {{ $storageSummary['warning_threshold'] }}%
                                        </span>
                                    </div>

                                    <input
                                        type="range"
                                        name="storage_warning_threshold_percent"
                                        min="50"
                                        max="95"
                                        step="5"
                                        required
                                        x-model.number="warningPercent"
                                        class="w-full h-2 bg-slate-200 dark:bg-slate-700 rounded-lg appearance-none cursor-pointer accent-amber-500"
                                    />

                                    <div class="flex items-center justify-between text-[11px] text-slate-400 font-mono">
                                        <span>50% (Aman)</span>
                                        <span>75%</span>
                                        <span>95% (Kritis)</span>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        Sistem akan menampilkan indikator peringatan warna kuning di dashboard saat penggunaan mencapai persentase ini.
                                    </p>
                                </div>

                                <!-- Active Storage Disk Selector -->
                                <div class="space-y-3">
                                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                        Lokasi Disk Penyimpanan Aktif <span class="text-rose-500">*</span>
                                    </label>

                                    <select
                                        name="active_storage_disk"
                                        required
                                        class="w-full text-sm px-4 py-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 font-medium"
                                    >
                                        @foreach ($storageDisks as $diskKey => $diskName)
                                            <option value="{{ $diskKey }}" {{ old('active_storage_disk', $system->active_storage_disk ?? 'public') === $diskKey ? 'selected' : '' }}>
                                                {{ $diskName }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <div class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-xs">
                                        <span class="text-slate-400 text-[11px]">Driver Bawaan Laravel:</span>
                                        <code class="font-mono text-cyan-600 dark:text-cyan-400 font-bold text-[11px]">{{ config('filesystems.default') }}</code>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </x-card>

                    <!-- SECTION 2.1: UMUM & LOKALISASI (GENERAL & LOCALIZATION) -->
                    <x-card
                        title="2.1 Umum & Preferensi Regional"
                        subtitle="Atur zona waktu server, bahasa antarmuka sistem, format tanggal, format jam, pemisah angka, dan mata uang acuan."
                    >
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <!-- Timezone Select -->
                                <div>
                                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mb-1">
                                        Zona Waktu (Timezone) <span class="text-rose-500">*</span>
                                    </label>
                                    <select
                                        name="timezone"
                                        required
                                        class="w-full text-sm px-4 py-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 font-medium"
                                    >
                                        @foreach ($timezones as $tzValue => $tzLabel)
                                            <option value="{{ $tzValue }}" {{ old('timezone', $system->timezone ?? $localization->timezone) === $tzValue ? 'selected' : '' }}>
                                                {{ $tzLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Zona waktu default untuk pencatatan riwayat audit dan log aktivitas.</p>
                                </div>

                                <!-- Default Locale Select -->
                                <div>
                                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mb-1">
                                        Bahasa Default Aplikasi <span class="text-rose-500">*</span>
                                    </label>
                                    <select
                                        name="default_locale"
                                        required
                                        class="w-full text-sm px-4 py-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 font-medium"
                                    >
                                        @foreach ($locales as $locValue => $locLabel)
                                            <option value="{{ $locValue }}" {{ old('default_locale', $system->default_locale ?? $localization->default_locale) === $locValue ? 'selected' : '' }}>
                                                {{ $locLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Bahasa antarmuka default yang dimuat saat pengguna pertama kali masuk.</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                                <!-- Date Format -->
                                <div>
                                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mb-1">
                                        Format Tampilan Tanggal <span class="text-rose-500">*</span>
                                    </label>
                                    <select
                                        name="date_format"
                                        required
                                        class="w-full text-sm px-4 py-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 font-mono text-xs"
                                    >
                                        @foreach ($dateFormats as $dfValue => $dfLabel)
                                            <option value="{{ $dfValue }}" {{ old('date_format', $system->date_format ?? $localization->date_format) === $dfValue ? 'selected' : '' }}>
                                                {{ $dfLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Time Format -->
                                <div>
                                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mb-1">
                                        Format Waktu / Jam <span class="text-rose-500">*</span>
                                    </label>
                                    <select
                                        name="time_format"
                                        required
                                        class="w-full text-sm px-4 py-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 font-mono text-xs"
                                    >
                                        @foreach ($timeFormats as $tfValue => $tfLabel)
                                            <option value="{{ $tfValue }}" {{ old('time_format', $system->time_format ?? $localization->time_format) === $tfValue ? 'selected' : '' }}>
                                                {{ $tfLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Number Format -->
                                <div>
                                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mb-1">
                                        Format Pemisah Angka <span class="text-rose-500">*</span>
                                    </label>
                                    <select
                                        name="number_format"
                                        required
                                        class="w-full text-sm px-4 py-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 font-mono text-xs"
                                    >
                                        @foreach ($numberFormats as $nfValue => $nfLabel)
                                            <option value="{{ $nfValue }}" {{ old('number_format', $system->number_format ?? 'id_ID') === $nfValue ? 'selected' : '' }}>
                                                {{ $nfLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                                <!-- Currency Code -->
                                <div>
                                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mb-1">
                                        Mata Uang Utama <span class="text-rose-500">*</span>
                                    </label>
                                    <select
                                        name="currency_code"
                                        required
                                        class="w-full text-sm px-4 py-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 font-medium"
                                    >
                                        @foreach ($currencies as $currValue => $currLabel)
                                            <option value="{{ $currValue }}" {{ old('currency_code', $system->currency_code ?? $localization->currency) === $currValue ? 'selected' : '' }}>
                                                {{ $currLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Currency Symbol -->
                                <div>
                                    <x-input
                                        label="Simbol Mata Uang"
                                        name="currency_symbol"
                                        :value="old('currency_symbol', $system->currency_symbol ?? $localization->currency_symbol)"
                                        placeholder="Contoh: Rp"
                                        :required="true"
                                        helper="Simbol moneter sebelum angka (contoh: Rp, $, €)."
                                    />
                                </div>

                                <!-- Default Per Page -->
                                <div>
                                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mb-1">
                                        Data Default Per Halaman <span class="text-rose-500">*</span>
                                    </label>
                                    <select
                                        name="default_per_page"
                                        required
                                        class="w-full text-sm px-4 py-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 font-medium"
                                    >
                                        @foreach ($perPageOptions as $ppValue => $ppLabel)
                                            <option value="{{ $ppValue }}" {{ old('default_per_page', $system->default_per_page ?? 25) == $ppValue ? 'selected' : '' }}>
                                                {{ $ppLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pagination default pada seluruh tabel data admin.</p>
                                </div>
                            </div>

                            <!-- Live Format Preview Cards -->
                            <div class="pt-3 border-t border-slate-100 dark:border-slate-800">
                                <h5 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-3">
                                    Pratinjau Format Langsung (Live Format Preview)
                                </h5>
                                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                                    <!-- Date Preview -->
                                    <div class="p-3 rounded-2xl bg-rose-50/50 dark:bg-rose-950/20 border border-rose-100 dark:border-rose-900/40">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400 block mb-1">Tanggal</span>
                                        <p class="text-xs font-extrabold text-slate-900 dark:text-slate-100 font-mono">{{ format_date(now()) }}</p>
                                    </div>

                                    <!-- Time Preview -->
                                    <div class="p-3 rounded-2xl bg-sky-50/50 dark:bg-sky-950/20 border border-sky-100 dark:border-sky-900/40">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#00B7FF] block mb-1">Waktu / Jam</span>
                                        <p class="text-xs font-extrabold text-slate-900 dark:text-slate-100 font-mono">{{ format_time(now()) }}</p>
                                    </div>

                                    <!-- Combined DateTime Preview -->
                                    <div class="p-3 rounded-2xl bg-purple-50/50 dark:bg-purple-950/20 border border-purple-100 dark:border-purple-900/40">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-purple-600 dark:text-purple-400 block mb-1">Tanggal & Jam</span>
                                        <p class="text-xs font-bold text-slate-900 dark:text-slate-100 font-mono truncate" title="{{ format_datetime(now()) }}">{{ format_datetime(now()) }}</p>
                                    </div>

                                    <!-- Number Format Preview -->
                                    <div class="p-3 rounded-2xl bg-indigo-50/50 dark:bg-indigo-950/20 border border-indigo-100 dark:border-indigo-900/40">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 block mb-1">Format Angka</span>
                                        <p class="text-xs font-extrabold text-slate-900 dark:text-slate-100 font-mono">{{ format_number(1234567.89) }}</p>
                                    </div>

                                    <!-- Currency Preview -->
                                    <div class="p-3 rounded-2xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-100 dark:border-emerald-900/40">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 block mb-1">Mata Uang</span>
                                        <p class="text-xs font-extrabold text-slate-900 dark:text-slate-100 font-mono">{{ format_currency(1750000) }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </x-card>

                    <!-- SECTION 2.3: OPERASIONAL & KEAMANAN SISTEM (OPERATIONAL & SECURITY) -->
                    <x-card
                        title="2.3 Operasional & Keamanan Sistem"
                        subtitle="Kendalikan mode pemeliharaan, pendaftaran akun mandiri, kebijakan keamanan brute-force, dan masa aktif sesi login."
                    >
                        <div class="space-y-4">
                            <!-- Toggle Maintenance Mode -->
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/80 flex items-center justify-between">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">Status Mode Pemeliharaan (Maintenance Mode)</h4>
                                        <span
                                            class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                            :class="isDown ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300' : 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300'"
                                            x-text="isDown ? 'AKTIF (503 DOWN)' : 'NONAKTIF (LIVE)'"
                                        >
                                            {{ ($isDown ?? false) ? 'AKTIF (503 DOWN)' : 'NONAKTIF (LIVE)' }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Tutup akses publik sementara untuk perbaikan tanpa mengunci keluar panel admin.</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="maintenance_mode"
                                        value="1"
                                        x-model="isDown"
                                        class="sr-only peer"
                                    />
                                    <div class="w-11 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-amber-500"></div>
                                </label>
                            </div>

                            <!-- Maintenance Fields (shown/styled conditionally) -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mb-1">
                                        Pesan Pemeliharaan Publik
                                    </label>
                                    <textarea
                                        name="maintenance_message"
                                        rows="2"
                                        placeholder="Pesan yang tampil pada halaman 503 publik saat maintenance..."
                                        class="w-full text-sm px-4 py-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/30"
                                    >{{ old('maintenance_message', $system->maintenance_message) }}</textarea>
                                </div>

                                <div>
                                    <x-input
                                        label="Kunci Bypass Rahasia (Bypass Secret Token)"
                                        name="maintenance_secret"
                                        :value="old('maintenance_secret', $system->maintenance_secret)"
                                        placeholder="Contoh: madtech-admin-bypass"
                                        helper="Akses URL rahasia untuk membuka website saat mode pemeliharaan aktif."
                                    >
                                        <x-slot:icon>
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                            </svg>
                                        </x-slot:icon>
                                    </x-input>

                                    @if (!empty($bypassUrl))
                                        <div class="mt-2 flex items-center gap-2 p-2.5 rounded-xl bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-xs">
                                            <span class="text-slate-400 text-[11px]">Tautan Bypass:</span>
                                            <code class="font-mono text-[#00B7FF] font-semibold text-[11px] truncate select-all">{{ $bypassUrl }}</code>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Pendaftaran Akun Pengguna (Registration Toggle) -->
                            <div
                                class="p-4 rounded-2xl border transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                                :class="isRegOpen
                                    ? 'bg-emerald-50/60 dark:bg-emerald-950/20 border-emerald-200 dark:border-emerald-800/60'
                                    : 'bg-rose-50/60 dark:bg-rose-950/20 border-rose-200 dark:border-rose-800/60'"
                            >
                                <div class="flex items-start gap-3">
                                    <div
                                        class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors"
                                        :class="isRegOpen ? 'bg-emerald-100 dark:bg-emerald-900/50 text-emerald-600 dark:text-emerald-400' : 'bg-rose-100 dark:bg-rose-900/50 text-rose-600 dark:text-rose-400'"
                                    >
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                                Status Pendaftaran Akun Pengguna
                                            </h4>
                                            <span
                                                class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                                :class="isRegOpen ? 'bg-emerald-500 text-white' : 'bg-rose-500 text-white'"
                                                x-text="isRegOpen ? 'DIBUKA' : 'DITUTUP'"
                                            ></span>
                                        </div>
                                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                                            <span x-show="isRegOpen">Pengguna umum dapat mendaftar mandiri via form registrasi.</span>
                                            <span x-show="!isRegOpen">Pendaftaran publik dinonaktifkan (403 Forbidden). Akun hanya dapat dibuat oleh Admin.</span>
                                        </p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                    <input
                                        type="checkbox"
                                        name="allow_registration"
                                        value="1"
                                        x-model="isRegOpen"
                                        class="sr-only peer"
                                    />
                                    <div class="w-11 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-emerald-500"></div>
                                </label>
                            </div>

                            <!-- Access Policies & Security -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                                <x-input
                                    label="Batas Maksimal Percobaan Login Gagal (Rate Limit)"
                                    name="max_login_attempts"
                                    type="number"
                                    min="1"
                                    max="20"
                                    :value="old('max_login_attempts', $system->max_login_attempts)"
                                    :required="true"
                                    helper="Batas percobaan login gagal sebelum sistem menerapkan throttling (1-20 kali)."
                                />

                                <x-input
                                    label="Masa Berlaku Sesi Pengguna (Session Lifetime)"
                                    name="session_lifetime"
                                    type="number"
                                    min="5"
                                    max="10080"
                                    :value="old('session_lifetime', $system->session_lifetime)"
                                    :required="true"
                                    helper="Durasi sesi aktif dalam satuan menit (contoh: 120 menit = 2 jam)."
                                />
                            </div>

                            <div class="pt-2 border-t border-slate-100 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <!-- Force HTTPS -->
                                <label class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 flex items-start gap-3 cursor-pointer hover:bg-slate-100/70 transition-colors">
                                    <input
                                        type="checkbox"
                                        name="force_https"
                                        value="1"
                                        {{ old('force_https', $system->force_https) ? 'checked' : '' }}
                                        class="rounded text-emerald-600 focus:ring-emerald-500 w-4 h-4 mt-0.5"
                                    />
                                    <div>
                                        <span class="text-xs font-bold text-slate-900 dark:text-slate-100 block">Wajibkan HTTPS / SSL</span>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block mt-0.5">Otomatis alihkan HTTP ke koneksi aman HTTPS.</span>
                                    </div>
                                </label>

                                <!-- Enable Activity Log -->
                                <label class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 flex items-start gap-3 cursor-pointer hover:bg-slate-100/70 transition-colors">
                                    <input
                                        type="checkbox"
                                        name="enable_activity_log"
                                        value="1"
                                        {{ old('enable_activity_log', $system->enable_activity_log) ? 'checked' : '' }}
                                        class="rounded text-emerald-600 focus:ring-emerald-500 w-4 h-4 mt-0.5"
                                    />
                                    <div>
                                        <span class="text-xs font-bold text-slate-900 dark:text-slate-100 block">Catat Log Aktivitas Audit</span>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block mt-0.5">Simpan jejak aksi CRUD seluruh pengguna untuk audit keamanan.</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </x-card>

                    <!-- Save System Settings Button -->
                    <div class="flex items-center justify-end">
                        <x-button
                            type="submit"
                            variant="gradient"
                            size="md"
                            class="font-bold shadow-lg shadow-emerald-500/25"
                        >
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Simpan Pengaturan Sistem
                        </x-button>
                    </div>
                </div>
            </form>

            <!-- Cache Management Card -->
            <x-card title="Pembersihan & Optimalisasi Cache Sistem" subtitle="Bersihkan memori sementara cache aplikasi, rute, konfigurasi, dan view jika terjadi ketidaksesuaian data.">
                <div class="space-y-4">
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Jika Anda baru saja memperbarui konfigurasi atau tampilan Blade dan perubahan belum langsung muncul, jalankan salah satu aksi pembersihan cache berikut:
                    </p>

                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                        <!-- All / Optimize -->
                        <form action="{{ route('admin.settings.cache.clear') }}" method="POST" class="w-full">
                            @csrf
                            <input type="hidden" name="type" value="all" />
                            <button
                                type="submit"
                                class="w-full p-3 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white shadow-md text-center transition-all flex flex-col items-center justify-center gap-1.5"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span class="text-xs font-bold">Semua Cache</span>
                            </button>
                        </form>

                        <!-- Config Cache -->
                        <form action="{{ route('admin.settings.cache.clear') }}" method="POST" class="w-full">
                            @csrf
                            <input type="hidden" name="type" value="config" />
                            <button
                                type="submit"
                                class="w-full p-3 rounded-2xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-center transition-all border border-slate-200 dark:border-slate-700 flex flex-col items-center justify-center gap-1.5"
                            >
                                <svg class="w-5 h-5 text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span class="text-xs font-semibold">Config Cache</span>
                            </button>
                        </form>

                        <!-- Route Cache -->
                        <form action="{{ route('admin.settings.cache.clear') }}" method="POST" class="w-full">
                            @csrf
                            <input type="hidden" name="type" value="route" />
                            <button
                                type="submit"
                                class="w-full p-3 rounded-2xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-center transition-all border border-slate-200 dark:border-slate-700 flex flex-col items-center justify-center gap-1.5"
                            >
                                <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                                </svg>
                                <span class="text-xs font-semibold">Route Cache</span>
                            </button>
                        </form>

                        <!-- View Cache -->
                        <form action="{{ route('admin.settings.cache.clear') }}" method="POST" class="w-full">
                            @csrf
                            <input type="hidden" name="type" value="view" />
                            <button
                                type="submit"
                                class="w-full p-3 rounded-2xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-center transition-all border border-slate-200 dark:border-slate-700 flex flex-col items-center justify-center gap-1.5"
                            >
                                <svg class="w-5 h-5 text-pink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <span class="text-xs font-semibold">View Cache</span>
                            </button>
                        </form>

                        <!-- App Cache -->
                        <form action="{{ route('admin.settings.cache.clear') }}" method="POST" class="w-full">
                            @csrf
                            <input type="hidden" name="type" value="cache" />
                            <button
                                type="submit"
                                class="w-full p-3 rounded-2xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-center transition-all border border-slate-200 dark:border-slate-700 flex flex-col items-center justify-center gap-1.5"
                            >
                                <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                </svg>
                                <span class="text-xs font-semibold">App Cache</span>
                            </button>
                        </form>

                        <!-- Settings Cache -->
                        <form action="{{ route('admin.settings.cache.clear') }}" method="POST" class="w-full">
                            @csrf
                            <input type="hidden" name="type" value="settings" />
                            <button
                                type="submit"
                                class="w-full p-3 rounded-2xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-center transition-all border border-slate-200 dark:border-slate-700 flex flex-col items-center justify-center gap-1.5"
                            >
                                <svg class="w-5 h-5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                                </svg>
                                <span class="text-xs font-semibold">Settings Cache</span>
                            </button>
                        </form>
                    </div>
                </div>
            </x-card>

            <!-- Environment Diagnostics Card -->
            <x-card title="Diagnostik Lingkungan Server & Framework" subtitle="Spesifikasi teknis platform server tempat aplikasi Laravel berjalan.">
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 text-xs">
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800">
                        <span class="text-slate-400 block text-[11px]">Laravel Version</span>
                        <span class="font-bold text-slate-900 dark:text-slate-100 text-sm mt-0.5 block font-mono">{{ $systemInfo['laravel_version'] }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800">
                        <span class="text-slate-400 block text-[11px]">PHP Version</span>
                        <span class="font-bold text-slate-900 dark:text-slate-100 text-sm mt-0.5 block font-mono">{{ $systemInfo['php_version'] }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800">
                        <span class="text-slate-400 block text-[11px]">Environment Mode</span>
                        <span class="font-bold text-cyan-600 dark:text-cyan-400 text-sm mt-0.5 block uppercase font-mono">{{ $systemInfo['app_env'] }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800">
                        <span class="text-slate-400 block text-[11px]">Debug Mode</span>
                        <span class="font-bold text-slate-900 dark:text-slate-100 text-sm mt-0.5 block">{{ $systemInfo['app_debug'] }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800">
                        <span class="text-slate-400 block text-[11px]">Database Driver</span>
                        <span class="font-bold text-slate-900 dark:text-slate-100 text-sm mt-0.5 block uppercase font-mono">{{ $systemInfo['db_connection'] }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800">
                        <span class="text-slate-400 block text-[11px]">Cache Driver</span>
                        <span class="font-bold text-slate-900 dark:text-slate-100 text-sm mt-0.5 block font-mono">{{ $systemInfo['cache_driver'] }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800">
                        <span class="text-slate-400 block text-[11px]">Filesystem Default</span>
                        <span class="font-bold text-slate-900 dark:text-slate-100 text-sm mt-0.5 block font-mono">{{ $systemInfo['filesystem_disk'] }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-800">
                        <span class="text-slate-400 block text-[11px]">Waktu Server Saat Ini</span>
                        <span class="font-bold text-slate-900 dark:text-slate-100 text-xs mt-0.5 block truncate" title="{{ $systemInfo['server_time'] }}">{{ $systemInfo['server_time'] }}</span>
                    </div>
                </div>
            </x-card>
        </div>

        <!-- TAB 3: BRANDING ADMIN PANEL (WHITE LABEL) -->
        <div x-show="activeTab === 'branding'" x-cloak class="space-y-6">
            <form action="{{ route('admin.settings.branding.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div
                    x-data="{
                        appName: @js(old('app_name', $branding->app_name ?? config('app.name'))),
                        appShortName: @js(old('app_short_name', $branding->app_short_name ?? 'MadAdmin')),
                        appTagline: @js(old('app_tagline', $branding->app_tagline ?? '')),
                        logoLight: @js(old('logo_light', $branding->logo_light ?? '')),
                        logoDark: @js(old('logo_dark', $branding->logo_dark ?? '')),
                        logoCompact: @js(old('logo_compact', $branding->logo_compact ?? '')),
                        adminFavicon: @js(old('admin_favicon', $branding->admin_favicon ?? '')),
                        authHeading: @js(old('auth_heading', $branding->auth_heading ?? 'Selamat Datang Kembali')),
                        authTagline: @js(old('auth_tagline', $branding->auth_tagline ?? 'Masuk untuk mengelola sistem dan data perusahaan')),
                        authBgImage: @js(old('auth_background_image', $branding->auth_background_image ?? '')),
                        authFooterText: @js(old('auth_footer_text', $branding->auth_footer_text ?? ''))
                    }"
                    class="space-y-6"
                >
                    <!-- White Label Banner Information -->
                    <div class="p-6 rounded-2xl bg-gradient-to-br from-purple-500/10 via-slate-50 to-cyan-500/10 dark:from-purple-950/30 dark:via-slate-900 dark:to-cyan-950/20 border border-purple-200/80 dark:border-purple-800/40 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-purple-600 to-indigo-600 text-white flex items-center justify-center shrink-0 shadow-lg shadow-purple-600/30">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
                                </svg>
                            </div>
                            <div>
                                <span class="text-[10px] uppercase tracking-wider px-2 py-0.5 rounded-md bg-purple-100 dark:bg-purple-950 text-purple-700 dark:text-purple-300 font-bold">
                                    Fitur White Label Khusus Klien
                                </span>
                                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mt-1">
                                    Kustomisasi Branding & Antarmuka Panel Admin
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Ubah identitas visual dasbor, logo aplikasi, dan informasi halaman masuk menjadi brand klien secara instan.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- 3.1 IDENTITAS APLIKASI PANEL -->
                    <x-card title="3.1 Identitas Aplikasi Admin Panel" subtitle="Informasi judul panel admin, nama ringkas untuk sidebar collapsed, slogan, dan data vendor pengembang.">
                        <div class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <x-input
                                    label="Nama Aplikasi Admin Panel"
                                    name="app_name"
                                    :value="old('app_name', $branding->app_name)"
                                    placeholder="Contoh: Admin Panel Tech Journey"
                                    :required="true"
                                    helper="Nama utama yang tampil di title bar browser, header atas, dan sidebar."
                                    @input="appName = $event.target.value"
                                />

                                <x-input
                                    label="Nama Ringkas / Inisial (Short Name)"
                                    name="app_short_name"
                                    :value="old('app_short_name', $branding->app_short_name)"
                                    placeholder="Contoh: MadAdmin / Pico"
                                    :required="true"
                                    helper="Nama pendek saat sidebar diciutkan (collapsed) atau pada layar perangkat seluler."
                                    @input="appShortName = $event.target.value"
                                />
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <x-input
                                    label="Tagline / Slogan Panel"
                                    name="app_tagline"
                                    :value="old('app_tagline', $branding->app_tagline)"
                                    placeholder="Contoh: Empowering Digital Innovation"
                                    helper="Slogan kecil di bawah logo pada sidebar navigasi."
                                    @input="appTagline = $event.target.value"
                                />

                                <x-input
                                    label="Teks Hak Cipta Panel (Copyright)"
                                    name="copyright_text"
                                    :value="old('copyright_text', $branding->copyright_text)"
                                    placeholder="Contoh: © 2026 Tech Journey Mad People. All rights reserved."
                                    helper="Dicantumkan di footer bawah dashboard admin."
                                />
                            </div>

                            <div>
                                <x-form.textarea
                                    label="Deskripsi Ringkas Aplikasi"
                                    name="app_description"
                                    :value="old('app_description', $branding->app_description)"
                                    rows="2"
                                    placeholder="Deskripsi singkat mengenai peruntukan sistem ini..."
                                    helper="Deskripsi sistem yang digunakan untuk metadata dashboard."
                                />
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-2 border-t border-slate-100 dark:border-slate-800">
                                <x-input
                                    label="Nama Vendor / Developer Pengembang"
                                    name="vendor_name"
                                    :value="old('vendor_name', $branding->vendor_name)"
                                    placeholder="Contoh: Tech Journey Mad People"
                                    helper="Nama agensi software atau perusahaan pengembang sistem."
                                />

                                <x-input
                                    label="Tautan Website Vendor (URL)"
                                    name="vendor_url"
                                    type="url"
                                    :value="old('vendor_url', $branding->vendor_url)"
                                    placeholder="https://madtech.my.id"
                                    helper="Tautan yang disematkan pada nama vendor di footer dashboard."
                                />
                            </div>
                        </div>
                    </x-card>

                    <!-- 3.2 LOGO & FAVICON ADMIN PANEL -->
                    <x-card title="3.2 Logo & Favicon Admin Panel" subtitle="Aset grafis logo utama dashboard dalam berbagai variasi mode terang, gelap, ikon ringkas, dan favicon.">
                        <div class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div>
                                    <x-media-picker
                                        name="logo_light"
                                        label="Logo Panel - Mode Terang (Default)"
                                        :value="old('logo_light', $branding->logo_light)"
                                        buttonText="Pilih Logo Terang dari Library"
                                        helper="Logo horizontal untuk latar terang (disarankan format SVG atau WebP transparan)."
                                    />
                                </div>

                                <div>
                                    <x-media-picker
                                        name="logo_dark"
                                        label="Logo Panel - Mode Gelap (Dark Mode)"
                                        :value="old('logo_dark', $branding->logo_dark)"
                                        buttonText="Pilih Logo Gelap dari Library"
                                        helper="Logo horizontal dengan warna teks putih/terang untuk tema mode gelap."
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-3 border-t border-slate-100 dark:border-slate-800">
                                <div>
                                    <x-media-picker
                                        name="logo_compact"
                                        label="Logo Ikon Ringkas (Collapsed Sidebar)"
                                        :value="old('logo_compact', $branding->logo_compact)"
                                        buttonText="Pilih Logo Ikon dari Library"
                                        helper="Logo persegi rasio 1:1 (simbol atau monogram brand) saat sidebar diciutkan."
                                    />
                                </div>

                                <div>
                                    <x-media-picker
                                        name="admin_favicon"
                                        label="Favicon Tab Browser Panel"
                                        :value="old('admin_favicon', $branding->admin_favicon)"
                                        buttonText="Pilih Favicon dari Library"
                                        helper="Ikon tab khusus halaman panel admin (disarankan format ICO, PNG 32x32, atau SVG)."
                                    />
                                </div>
                            </div>
                        </div>
                    </x-card>

                    <!-- 3.3 HALAMAN AUTENTIKASI (WHITE LABEL AUTH) -->
                    <x-card title="3.3 Halaman Autentikasi (White Label Login)" subtitle="Kustomisasi tampilan teks sapaan, latar belakang, dan catatan footer pada seluruh layar autentikasi admin.">
                        <div class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <x-input
                                    label="Judul Sapaan Login (Heading)"
                                    name="auth_heading"
                                    :value="old('auth_heading', $branding->auth_heading ?? 'Selamat Datang Kembali')"
                                    placeholder="Selamat Datang Kembali"
                                    helper="Teks headline utama di atas form masuk autentikasi."
                                    @input="authHeading = $event.target.value"
                                />

                                <x-input
                                    label="Sub-judul / Tagline Autentikasi"
                                    name="auth_tagline"
                                    :value="old('auth_tagline', $branding->auth_tagline ?? 'Masuk untuk mengelola sistem dan data perusahaan')"
                                    placeholder="Masuk untuk mengelola sistem dan data perusahaan"
                                    helper="Instruksi singkat di bawah headline sapaan login."
                                    @input="authTagline = $event.target.value"
                                />
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div>
                                    <x-media-picker
                                        name="auth_background_image"
                                        label="Latar Belakang Khusus Halaman Login"
                                        :value="old('auth_background_image', $branding->auth_background_image)"
                                        buttonText="Pilih Banner Latar dari Library"
                                        helper="Gambar latar belakang halaman login (JPG/WebP resolusi 1920x1080px disarankan)."
                                    />
                                </div>

                                <div>
                                    <x-input
                                        label="Teks Footer Tambahan Autentikasi"
                                        name="auth_footer_text"
                                        :value="old('auth_footer_text', $branding->auth_footer_text)"
                                        placeholder="Dilindungi dengan enkripsi enterprise & 2FA."
                                        helper="Catatan keamanan atau ketentuan layanan yang ditampilkan di bawah form login."
                                        @input="authFooterText = $event.target.value"
                                    />
                                </div>
                            </div>
                        </div>
                    </x-card>

                    <!-- Action Button -->
                    <div class="flex items-center justify-end">
                        <x-button
                            type="submit"
                            variant="gradient"
                            size="md"
                            class="font-bold shadow-lg shadow-purple-500/25"
                        >
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Simpan Branding Admin Panel
                        </x-button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-layouts.admin>
