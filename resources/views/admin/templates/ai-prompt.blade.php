@php
    $categoryFieldPresets = [
        'wedding' => [
            ['key' => 'couple.names', 'label' => 'Nama Panggilan Mempelai', 'type' => 'text', 'required' => true, 'default' => 'Rina & Budi'],
            ['key' => 'couple.photo', 'label' => 'Foto Utama Mempelai', 'type' => 'image', 'required' => false, 'default' => 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=800&q=80'],
            ['key' => 'couple.bride_name', 'label' => 'Nama Lengkap Mempelai Wanita', 'type' => 'text', 'required' => false, 'default' => 'Rina Kusuma, S.Kom'],
            ['key' => 'couple.bride_parents', 'label' => 'Orang Tua Mempelai Wanita', 'type' => 'text', 'required' => false, 'default' => 'Putri dari Bpk. Hendra & Ibu Sari'],
            ['key' => 'couple.bride_photo', 'label' => 'Foto Mempelai Wanita', 'type' => 'image', 'required' => false, 'default' => 'https://images.unsplash.com/photo-1522673607200-164d1b6ce486?auto=format&fit=crop&w=800&q=80'],
            ['key' => 'couple.groom_name', 'label' => 'Nama Lengkap Mempelai Pria', 'type' => 'text', 'required' => false, 'default' => 'Budi Santoso, S.T.'],
            ['key' => 'couple.groom_parents', 'label' => 'Orang Tua Mempelai Pria', 'type' => 'text', 'required' => false, 'default' => 'Putra dari Bpk. Ahmad & Ibu Dewi'],
            ['key' => 'couple.groom_photo', 'label' => 'Foto Mempelai Pria', 'type' => 'image', 'required' => false, 'default' => 'https://images.unsplash.com/photo-1511285560929-80b456fea0bc?auto=format&fit=crop&w=800&q=80'],
            ['key' => 'event.title', 'label' => 'Judul Acara', 'type' => 'text', 'required' => true, 'default' => 'The Wedding Celebration'],
            ['key' => 'event.starts_at', 'label' => 'Tanggal & Waktu Mulai', 'type' => 'datetime', 'required' => false, 'default' => ''],
            ['key' => 'event.location', 'label' => 'Lokasi Utama', 'type' => 'text', 'required' => false, 'default' => 'Gedung Nusantara, Jakarta'],
            ['key' => 'invitation.greeting', 'label' => 'Kalimat Pembuka Undangan', 'type' => 'textarea', 'required' => false, 'default' => 'Dengan memohon rahmat Tuhan Yang Maha Esa, kami mengundang Bapak/Ibu/Saudara/i untuk menghadiri hari bahagia kami.'],
            ['key' => 'content.quote_text', 'label' => 'Kutipan / Doa', 'type' => 'textarea', 'required' => false, 'default' => 'Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup dari jenismu sendiri.'],
            ['key' => 'content.closing_text', 'label' => 'Ucapan Penutup', 'type' => 'textarea', 'required' => false, 'default' => 'Merupakan kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.'],
        ],
        'khitan' => [
            ['key' => 'person.child_name', 'label' => 'Nama Anak yang Dikhitan', 'type' => 'text', 'required' => true, 'default' => 'Muhammad Rafa Pratama'],
            ['key' => 'person.parents', 'label' => 'Nama Orang Tua', 'type' => 'text', 'required' => false, 'default' => 'Putra dari Bpk. Hendra & Ibu Sari'],
            ['key' => 'person.photo', 'label' => 'Foto Anak', 'type' => 'image', 'required' => false, 'default' => 'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&w=800&q=80'],
            ['key' => 'event.title', 'label' => 'Judul Acara', 'type' => 'text', 'required' => true, 'default' => 'Walimatul Khitan'],
            ['key' => 'event.starts_at', 'label' => 'Tanggal & Waktu Mulai', 'type' => 'datetime', 'required' => false, 'default' => ''],
            ['key' => 'event.location', 'label' => 'Lokasi Acara', 'type' => 'text', 'required' => false, 'default' => 'Kediaman Keluarga, Bandung'],
            ['key' => 'invitation.greeting', 'label' => 'Kalimat Pembuka', 'type' => 'textarea', 'required' => false, 'default' => 'Dengan memohon rahmat dan ridho Allah SWT, kami mengundang Bapak/Ibu/Saudara/i untuk menghadiri syukuran khitanan putra kami.'],
            ['key' => 'content.closing_text', 'label' => 'Ucapan Penutup', 'type' => 'textarea', 'required' => false, 'default' => 'Atas kehadiran dan doa restunya, kami ucapkan terima kasih.'],
        ],
        'birthday' => [
            ['key' => 'person.celebrant_name', 'label' => 'Nama yang Berulang Tahun', 'type' => 'text', 'required' => true, 'default' => 'Nadia Putri'],
            ['key' => 'person.age', 'label' => 'Usia / Perayaan ke-', 'type' => 'text', 'required' => false, 'default' => 'Sweet 17th'],
            ['key' => 'person.photo', 'label' => 'Foto Utama', 'type' => 'image', 'required' => false, 'default' => 'https://images.unsplash.com/photo-1530103862676-de8c9debad1d?auto=format&fit=crop&w=800&q=80'],
            ['key' => 'event.title', 'label' => 'Judul Pesta', 'type' => 'text', 'required' => true, 'default' => 'Birthday Celebration'],
            ['key' => 'event.starts_at', 'label' => 'Tanggal & Waktu Mulai', 'type' => 'datetime', 'required' => false, 'default' => ''],
            ['key' => 'event.location', 'label' => 'Lokasi Acara', 'type' => 'text', 'required' => false, 'default' => 'Sky Garden Cafe, Jakarta'],
            ['key' => 'event.dresscode', 'label' => 'Tema / Dresscode', 'type' => 'text', 'required' => false, 'default' => 'Pastel Casual'],
            ['key' => 'invitation.greeting', 'label' => 'Sambutan', 'type' => 'textarea', 'required' => false, 'default' => 'Yuk datang dan rayakan momen spesial ulang tahunku bersama!'],
            ['key' => 'content.closing_text', 'label' => 'Penutup', 'type' => 'textarea', 'required' => false, 'default' => 'Kehadiranmu adalah kado terbaik. Sampai jumpa!'],
        ],
        'religious-family' => [
            ['key' => 'host.name', 'label' => 'Nama Keluarga / Sohibul Hajat', 'type' => 'text', 'required' => true, 'default' => 'Keluarga Besar Bpk. Ahmad'],
            ['key' => 'host.photo', 'label' => 'Foto / Banner Acara', 'type' => 'image', 'required' => false, 'default' => 'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&w=800&q=80'],
            ['key' => 'event.title', 'label' => 'Judul Acara', 'type' => 'text', 'required' => true, 'default' => 'Pengajian & Syukuran Keluarga'],
            ['key' => 'event.speaker', 'label' => 'Pemimpin Doa / Penceramah', 'type' => 'text', 'required' => false, 'default' => 'Ust. H. Fauzan'],
            ['key' => 'event.starts_at', 'label' => 'Tanggal & Waktu Mulai', 'type' => 'datetime', 'required' => false, 'default' => ''],
            ['key' => 'event.location', 'label' => 'Lokasi Acara', 'type' => 'text', 'required' => false, 'default' => 'Aula Al-Ikhlas, Jakarta'],
            ['key' => 'invitation.greeting', 'label' => 'Kalimat Undangan', 'type' => 'textarea', 'required' => false, 'default' => 'Dengan memohon ridho Tuhan Yang Maha Esa, kami mengundang Bapak/Ibu/Saudara/i untuk menghadiri acara doa dan syukuran keluarga kami.'],
            ['key' => 'content.quote_text', 'label' => 'Ayat / Doa', 'type' => 'textarea', 'required' => false, 'default' => 'Semoga Allah SWT senantiasa melimpahkan keberkahan dan kesehatan untuk kita semua.'],
            ['key' => 'content.closing_text', 'label' => 'Penutup', 'type' => 'textarea', 'required' => false, 'default' => 'Atas kehadiran dan doanya kami haturkan terima kasih.'],
        ],
        'corporate-community' => [
            ['key' => 'org.name', 'label' => 'Nama Perusahaan / Komunitas', 'type' => 'text', 'required' => true, 'default' => 'Tech Journey Indonesia'],
            ['key' => 'org.logo', 'label' => 'Logo / Banner Acara', 'type' => 'image', 'required' => false, 'default' => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=800&q=80'],
            ['key' => 'event.title', 'label' => 'Judul Seminar / Acara', 'type' => 'text', 'required' => true, 'default' => 'Annual Tech Summit 2026'],
            ['key' => 'event.speaker', 'label' => 'Pembicara / Narasumber', 'type' => 'text', 'required' => false, 'default' => 'Tim Inovasi & Praktisi Industri'],
            ['key' => 'event.starts_at', 'label' => 'Tanggal & Waktu Mulai', 'type' => 'datetime', 'required' => false, 'default' => ''],
            ['key' => 'event.location', 'label' => 'Lokasi / Venue', 'type' => 'text', 'required' => false, 'default' => 'Ballroom Nusantara, Jakarta'],
            ['key' => 'invitation.greeting', 'label' => 'Sambutan Resmi', 'type' => 'textarea', 'required' => false, 'default' => 'Dengan hormat, kami mengundang Anda untuk menghadiri acara resmi dan sesi networking kami.'],
            ['key' => 'content.closing_text', 'label' => 'Penutup', 'type' => 'textarea', 'required' => false, 'default' => 'Mohon konfirmasi kehadiran melalui form RSVP di bawah ini.'],
        ],
        'engagement-shower' => [
            ['key' => 'couple.names', 'label' => 'Nama Pasangan / Host Acara', 'type' => 'text', 'required' => true, 'default' => 'Sari & Dimas'],
            ['key' => 'couple.photo', 'label' => 'Foto Utama', 'type' => 'image', 'required' => false, 'default' => 'https://images.unsplash.com/photo-1520854221256-17451cc331bf?auto=format&fit=crop&w=800&q=80'],
            ['key' => 'event.title', 'label' => 'Judul Acara', 'type' => 'text', 'required' => true, 'default' => 'The Engagement'],
            ['key' => 'event.starts_at', 'label' => 'Tanggal & Waktu Mulai', 'type' => 'datetime', 'required' => false, 'default' => ''],
            ['key' => 'event.location', 'label' => 'Lokasi Acara', 'type' => 'text', 'required' => false, 'default' => 'The Patio Restaurant, Jakarta'],
            ['key' => 'event.dresscode', 'label' => 'Dresscode', 'type' => 'text', 'required' => false, 'default' => 'Earth Tone / White'],
            ['key' => 'invitation.greeting', 'label' => 'Kalimat Undangan', 'type' => 'textarea', 'required' => false, 'default' => 'Dengan penuh kebahagiaan, kami mengundang Anda untuk berbagi momen spesial di hari pertunangan kami.'],
            ['key' => 'content.closing_text', 'label' => 'Penutup', 'type' => 'textarea', 'required' => false, 'default' => 'Kehadiran dan doa restu Anda sangat berarti bagi kami.'],
        ],
    ];

    $defaultCategory = array_key_first($categoryOptions) ?? 'wedding';
    $defaultFields = $categoryFieldPresets[$defaultCategory] ?? $categoryFieldPresets['wedding'];

    $allBlocks = [
        'countdown' => 'Countdown Waktu Acara',
        'sessions' => 'Daftar Sesi Acara',
        'gallery' => 'Galeri Foto Pre-Wedding',
        'map' => 'Peta Lokasi',
        'rsvp' => 'Form RSVP Tamu',
        'wishes' => 'Buku Tamu & Ucapan',
        'gift' => 'Amplop Digital / QRIS',
        'qr_ticket' => 'Tiket QR Check-In',
        'music' => 'Pemutar Musik Latar',
    ];

    $builderConfig = [
        'defaultCategory' => $defaultCategory,
        'defaultStyle' => array_key_first($styleOptions) ?? 'luxury',
        'defaultFields' => $defaultFields,
        'categoryPresets' => $categoryFieldPresets,
        'categoryLabels' => $categoryOptions,
        'styleLabels' => $styleOptions,
    ];
@endphp

<x-layouts.admin title="Generator Base Prompt Template">
    <x-page-header
        title="Generator Base Prompt Template Pack"
        subtitle="Khusus Super Admin: susun spesifikasi template secara manual untuk menghasilkan prompt siap pakai (OpenCode, Google AI Studio, Qwen, Claude, DeepSeek)."
    >
        <x-slot:actions>
            <x-button href="{{ route('admin.templates.index') }}" variant="ghost" size="sm">
                &larr; Kembali ke Template
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <script type="application/json" id="ai-prompt-config">{!! json_encode($builderConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
    <script>
        window.aiPromptBuilder = function () {
            const cfg = JSON.parse(document.getElementById('ai-prompt-config')?.textContent || '{}');
            const cloneFields = (items) => JSON.parse(JSON.stringify(items || []));

            return {
                name: 'Klasik Emas Nusantara',
                slug: '',
                category: cfg.defaultCategory || 'wedding',
                designStyle: cfg.defaultStyle || 'luxury',
                isPremium: false,
                palette: 'Cream #fcfaf5, Emas #d97706, Coklat Tua #2c2115, Tipografi Serif untuk judul & Sans-serif untuk teks isi',
                notes: 'Gunakan desain responsif penuh di semua ukuran layar (mobile, tablet, dan desktop), tombol Buka Undangan dengan smooth scroll, serta animasi CSS ringan tanpa library eksternal.',
                supports: ['countdown', 'sessions', 'gallery', 'map', 'rsvp', 'wishes', 'gift', 'qr_ticket', 'music'],
                fields: cloneFields(cfg.defaultFields),
                copied: false,
                categoryPresets: cfg.categoryPresets || {},
                categoryLabels: cfg.categoryLabels || {},
                styleLabels: cfg.styleLabels || {},

                computedSlug() {
                    const raw = (this.slug || this.name || 'template-undangan').toLowerCase().trim();
                    return raw.replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'template-undangan';
                },
                addField() {
                    this.fields.push({ key: 'content.extra_text', label: 'Teks Tambahan', type: 'text', required: false, default: '' });
                },
                removeField(idx) {
                    this.fields.splice(idx, 1);
                },
                applyCategoryPreset() {
                    const preset = this.categoryPresets[this.category];
                    if (preset && Array.isArray(preset)) {
                        this.fields = cloneFields(preset);
                        return;
                    }
                    this.fields = [
                        { key: 'host.name', label: 'Nama Tuan Rumah / Penyelenggara', type: 'text', required: true, default: 'Keluarga Bpk. Hendra' },
                        { key: 'host.photo', label: 'Foto / Banner Acara', type: 'image', required: false, default: 'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&w=800&q=80' },
                        { key: 'event.title', label: 'Judul Acara', type: 'text', required: true, default: 'Undangan Acara Spesial' },
                        { key: 'event.starts_at', label: 'Tanggal & Waktu Mulai', type: 'datetime', required: false, default: '' },
                        { key: 'event.location', label: 'Lokasi Acara', type: 'text', required: false, default: 'Aula Utama, Jakarta' },
                        { key: 'invitation.greeting', label: 'Kalimat Undangan', type: 'textarea', required: false, default: 'Dengan hormat, kami mengundang Bapak/Ibu/Saudara/i untuk menghadiri acara kami.' },
                        { key: 'content.closing_text', label: 'Pesan Penutup', type: 'textarea', required: false, default: 'Atas perhatian dan kehadirannya kami ucapkan terima kasih.' },
                    ];
                },
                resetAll() {
                    this.name = 'Klasik Emas Nusantara';
                    this.slug = '';
                    this.category = cfg.defaultCategory || 'wedding';
                    this.designStyle = cfg.defaultStyle || 'luxury';
                    this.isPremium = false;
                    this.palette = 'Cream #fcfaf5, Emas #d97706, Coklat Tua #2c2115, Tipografi Serif untuk judul & Sans-serif untuk teks isi';
                    this.notes = 'Gunakan desain responsif penuh di semua ukuran layar (mobile, tablet, dan desktop), tombol Buka Undangan dengan smooth scroll, serta animasi CSS ringan tanpa library eksternal.';
                    this.supports = ['countdown', 'sessions', 'gallery', 'map', 'rsvp', 'wishes', 'gift', 'qr_ticket', 'music'];
                    this.applyCategoryPreset();
                },
                get generatedPrompt() {
                    const slug = this.computedSlug();
                    const catLabel = this.categoryLabels[this.category] || this.category;
                    const styleLabel = this.styleLabels[this.designStyle] || this.designStyle || '-';
                    const manifestJson = JSON.stringify({
                        schema_version: '1.0',
                        slug,
                        name: this.name || 'Template Undangan',
                        category: this.category,
                        design_style: this.designStyle || null,
                        is_premium: !!this.isPremium,
                        thumbnail: 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=800&q=80',
                        version: 1,
                        supports: this.supports,
                        fields: this.fields.map(f => ({
                            key: (f.key || '').trim(),
                            label: (f.label || '').trim(),
                            type: f.type || 'text',
                            required: !!f.required,
                            default: f.default ?? '',
                        })).filter(f => f.key !== ''),
                    }, null, 4);

                    const openBrace = '{' + '{';
                    const closeBrace = '}' + '}';

                    const blockMarkers = this.supports.map(b => {
                        if (b === 'countdown') {
                            return '<div data-block="countdown" data-target="' + openBrace + 'event.starts_at' + closeBrace + '"></div>';
                        }
                        return '<div data-block="' + b + '"></div>';
                    }).join('\n');

                    const sampleObj = {};
                    this.fields.forEach(f => {
                        const key = (f.key || '').trim();
                        if (!key) return;
                        const parts = key.split('.');
                        let cur = sampleObj;
                        for (let i = 0; i < parts.length - 1; i++) {
                            if (!cur[parts[i]] || typeof cur[parts[i]] !== 'object') cur[parts[i]] = {};
                            cur = cur[parts[i]];
                        }
                        cur[parts[parts.length - 1]] = f.default || f.label || '';
                    });

                    return [
                        'Buatkan 1 paket template undangan digital mandiri berbasis HTML, CSS, dan Vanilla JavaScript (TANPA React, TANPA PHP/Blade, TANPA framework/CDN eksternal) dalam folder ' + slug + '/ siap dikompres menjadi file ZIP.',
                        '',
                        '=== SPESIFIKASI TEMPLATE ===',
                        '- Nama: ' + (this.name || 'Template Undangan'),
                        '- Slug: ' + slug,
                        '- Kategori: ' + this.category + ' (' + catLabel + ')',
                        '- Gaya Desain: ' + (this.designStyle || '-') + ' (' + styleLabel + ')',
                        '- Paket: ' + (this.isPremium ? 'Premium' : 'Gratis'),
                        '- Palet Warna & Gaya: ' + this.palette,
                        this.notes ? ('- Catatan Desain: ' + this.notes) : '',
                        '',
                        '=== FILE YANG HARUS DIBUAT DI FOLDER ' + slug + '/ ===',
                        '- manifest.json',
                        '- index.html',
                        '- css/style.css',
                        '- js/main.js',
                        '- sample.json',
                        '',
                        '=== ATURAN WAJIB ===',
                        '1. Murni HTML5, CSS3, dan Vanilla JS. Dilarang menulis PHP (<' + '?php, <' + '?=), Blade (' + '@' + 'php, ' + '@' + 'if, {' + '!!), CDN eksternal, <script> inline, atau event inline (onclick=, onload=).',
                        '2. index.html hanya isi body undangan (dibungkus 1 <div class="pack-' + slug + '">...</div>), tanpa <!DOCTYPE>, <html>, <head>, atau <body>.',
                        '3. Desain harus responsif penuh di semua ukuran layar (mobile 360px/390px, tablet 768px, hingga desktop 1280px+ dengan tata letak adaptif yang nyaman dibaca).',
                        '4. Setiap placeholder ' + openBrace + 'key.path' + closeBrace + ' di index.html harus terdaftar di manifest.json -> fields, dan semua key di fields harus dipakai di index.html (kecuali ' + openBrace + 'guest.name' + closeBrace + ' sebagai token tamu).',
                        '5. Letakkan tag blok dinamis berikut dalam keadaan kosong di posisi yang sesuai pada index.html:',
                        blockMarkers || '(tidak ada blok dinamis)',
                        '6. Di js/main.js, baca data dari JSON.parse(document.getElementById("invitation-data")?.textContent || "{}") tanpa eval() atau innerHTML dengan data pengguna.',
                        '7. Jika membuat SVG di assets/, pastikan SVG bersih tanpa <script> atau on*.',
                        '8. Untuk foto-foto placeholder (foto mempelai, galeri, thumbnail, latar), gunakan URL foto HTTPS dari internet (mis. Unsplash https://images.unsplash.com/...) dan JANGAN mengarah ke file lokal yang tidak ada.',
                        '',
                        '=== ISI manifest.json ===',
                        manifestJson,
                        '',
                        '=== ISI sample.json ===',
                        JSON.stringify(sampleObj, null, 4),
                        '',
                        'Berikan kode lengkap dan utuh untuk kelima file di atas.',
                    ].filter(Boolean).join('\n');
                },
                copyPrompt() {
                    navigator.clipboard?.writeText(this.generatedPrompt);
                    this.copied = true;
                    setTimeout(() => { this.copied = false; }, 2200);
                },
            };
        };
    </script>

    <div
        x-data="aiPromptBuilder()"
        class="grid grid-cols-1 lg:grid-cols-12 gap-6"
    >
        <!-- Left: Manual Input Form -->
        <div class="lg:col-span-5 space-y-6">
            <x-card title="1. Identitas &amp; Gaya Template">
                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Template</label>
                            <input type="text" x-model="name" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 focus:border-[#00B7FF] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Slug (Opsional)</label>
                            <input type="text" x-model="slug" :placeholder="computedSlug()" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono text-slate-700 focus:border-[#00B7FF] focus:outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Utama (Acara)</label>
                            <select x-model="category" @change="applyCategoryPreset()" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 bg-white focus:border-[#00B7FF] focus:outline-none">
                                @foreach ($categoryOptions as $catSlug => $catLabel)
                                    <option value="{{ $catSlug }}">{{ $catLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Sub-Kategori (Gaya)</label>
                            <select x-model="designStyle" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 bg-white focus:border-[#00B7FF] focus:outline-none">
                                @foreach ($styleOptions as $stSlug => $stLabel)
                                    <option value="{{ $stSlug }}">{{ $stLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Palet Warna &amp; Tipografi</label>
                        <textarea rows="3" x-model="palette" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 focus:border-[#00B7FF] focus:outline-none"></textarea>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" x-model="isPremium" class="rounded border-slate-300 text-[#00B7FF] focus:ring-[#00B7FF]">
                        <span>Tandai sebagai Template Premium</span>
                    </label>
                </div>
            </x-card>

            <x-card title="2. Blok Dinamis Platform">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach ($allBlocks as $blockKey => $blockLabel)
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-700 cursor-pointer hover:bg-slate-50">
                            <input type="checkbox" value="{{ $blockKey }}" x-model="supports" class="rounded border-slate-300 text-[#00B7FF] focus:ring-[#00B7FF]">
                            <span class="font-medium">{{ $blockLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </x-card>

            <x-card title="3. Daftar Field Form Pelanggan (manifest.fields)">
                <div class="space-y-3">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="applyCategoryPreset()" class="px-2.5 py-1 rounded-lg bg-sky-50 text-[#00B7FF] text-[11px] font-bold hover:bg-sky-100">
                            Muat Ulang Preset Kategori
                        </button>
                        <button type="button" @click="addField()" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-[11px] font-bold hover:bg-emerald-100 ml-auto">
                            + Tambah Field
                        </button>
                    </div>

                    <div class="space-y-2.5 max-h-96 overflow-y-auto pr-1">
                        <template x-for="(field, idx) in fields" :key="idx">
                            <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <input type="text" x-model="field.key" placeholder="key.path (mis. couple.names)" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-mono text-slate-800">
                                    <select x-model="field.type" class="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-700">
                                        <option value="text">text</option>
                                        <option value="textarea">textarea</option>
                                        <option value="image">image</option>
                                        <option value="datetime">datetime</option>
                                        <option value="url">url</option>
                                        <option value="number">number</option>
                                        <option value="color">color</option>
                                    </select>
                                    <button type="button" @click="removeField(idx)" class="px-2 py-1 text-xs font-bold text-rose-600 hover:bg-rose-50 rounded-lg" title="Hapus">&times;</button>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <input type="text" x-model="field.label" placeholder="Label form" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                                    <input type="text" x-model="field.default" placeholder="Nilai default / contoh" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700">
                                </div>
                                <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-600 cursor-pointer">
                                    <input type="checkbox" x-model="field.required" class="rounded border-slate-300 text-[#00B7FF]">
                                    <span>Wajib diisi pelanggan</span>
                                </label>
                            </div>
                        </template>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Instruksi Desain Tambahan</label>
                        <textarea rows="2" x-model="notes" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 focus:border-[#00B7FF] focus:outline-none"></textarea>
                    </div>
                </div>
            </x-card>
        </div>

        <!-- Right: Generated Prompt Output -->
        <div class="lg:col-span-7">
            <x-card title="Hasil Base Prompt Siap Pakai">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs text-slate-500">
                            Salin prompt ini ke AI pilihan Anda (OpenCode, Google AI Studio, Qwen, Claude, DeepSeek), simpan 5 file hasilnya ke 1 folder, kompres jadi <code>.zip</code>, lalu unggah di menu Template.
                        </p>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="resetAll()" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                                Reset
                            </button>
                            <button type="button" @click="copyPrompt()" class="px-4 py-1.5 rounded-xl bg-gradient-to-r from-[#00B7FF] to-[#FF8383] text-white text-xs font-bold shadow-sm hover:opacity-95">
                                <span x-show="!copied">Salin Base Prompt</span>
                                <span x-show="copied" x-cloak>Tersalin!</span>
                            </button>
                        </div>
                    </div>

                    <textarea
                        readonly
                        rows="32"
                        x-model="generatedPrompt"
                        class="w-full rounded-2xl border border-slate-200 bg-slate-950 text-slate-100 font-mono text-xs leading-relaxed p-4 focus:outline-none"
                    ></textarea>
                </div>
            </x-card>
        </div>
    </div>
</x-layouts.admin>
