/**
 * Daftarkan komponen layout, tipografi, dan media standar untuk GrapesJS
 * menggunakan tag & CSS yang 100% kompatibel dengan TemplateSanitizer.
 */
export function registerStandardBlocks(editor) {
    const bm = editor.BlockManager;

    const blocks = [
        // 1. Layout
        {
            id: 'section-stack',
            label: 'Bagian (Stack)',
            category: 'Layout',
            content: '<section style="display:flex;flex-direction:column;gap:12px;padding:24px 16px;width:100%;box-sizing:border-box;"><h2 style="margin:0;font-size:20px;color:#0f172a;">Judul Bagian</h2><p style="margin:0;font-size:14px;line-height:1.6;color:#475569;">Isi teks undangan di sini.</p></section>',
        },
        {
            id: 'container-1col',
            label: '1 Kolom Container',
            category: 'Layout',
            content: '<div style="width:100%;max-width:480px;margin:0 auto;padding:16px;box-sizing:border-box;"><p style="margin:0;font-size:14px;color:#475569;">Kontainer 1 kolom</p></div>',
        },
        {
            id: 'columns-2',
            label: '2 Kolom',
            category: 'Layout',
            content: '<div style="display:flex;flex-wrap:wrap;gap:12px;padding:12px;width:100%;box-sizing:border-box;"><div style="flex:1 1 140px;min-height:60px;padding:10px;border:1px dashed #cbd5e1;border-radius:8px;box-sizing:border-box;">Kolom 1</div><div style="flex:1 1 140px;min-height:60px;padding:10px;border:1px dashed #cbd5e1;border-radius:8px;box-sizing:border-box;">Kolom 2</div></div>',
        },
        {
            id: 'columns-3',
            label: '3 Kolom',
            category: 'Layout',
            content: '<div style="display:flex;flex-wrap:wrap;gap:10px;padding:12px;width:100%;box-sizing:border-box;"><div style="flex:1 1 90px;min-height:60px;padding:10px;border:1px dashed #cbd5e1;border-radius:8px;box-sizing:border-box;">Kolom 1</div><div style="flex:1 1 90px;min-height:60px;padding:10px;border:1px dashed #cbd5e1;border-radius:8px;box-sizing:border-box;">Kolom 2</div><div style="flex:1 1 90px;min-height:60px;padding:10px;border:1px dashed #cbd5e1;border-radius:8px;box-sizing:border-box;">Kolom 3</div></div>',
        },
        {
            id: 'card-box',
            label: 'Kartu (Card)',
            category: 'Layout',
            content: '<article style="display:flex;flex-direction:column;gap:8px;padding:20px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 4px 16px rgba(15,23,42,0.06);box-sizing:border-box;"><h3 style="margin:0;font-size:17px;font-weight:700;color:#0f172a;">Judul Kartu</h3><p style="margin:0;font-size:14px;line-height:1.6;color:#475569;">Tulis detail informasi acara atau catatan penting di dalam kartu ini.</p></article>',
        },
        {
            id: 'hero-banner',
            label: 'Hero / Banner',
            category: 'Layout',
            content: '<section style="display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:12px;padding:48px 20px;background-color:#0f172a;color:#ffffff;border-radius:16px;box-sizing:border-box;"><span style="display:inline-block;padding:4px 12px;border-radius:9999px;background-color:rgba(255,255,255,0.14);font-size:11px;letter-spacing:0.08em;text-transform:uppercase;">Undangan Spesial</span><h1 style="margin:0;font-size:28px;font-weight:700;line-height:1.2;">{{couple.names}}</h1><p style="margin:0;font-size:14px;color:#cbd5e1;max-width:320px;">{{event.title}}</p><a href="#rsvp" style="display:inline-block;margin-top:6px;padding:10px 22px;background-color:#ffffff;color:#0f172a;border-radius:9999px;text-decoration:none;font-size:13px;font-weight:700;">Buka Undangan</a></section>',
        },

        // 2. Dasar (Konten & Tipografi)
        {
            id: 'heading-text',
            label: 'Judul',
            category: 'Dasar',
            content: '<h2 style="margin:0;font-size:22px;font-weight:700;text-align:center;color:#0f172a;">{{couple.names}}</h2>',
        },
        {
            id: 'paragraph-text',
            label: 'Paragraf',
            category: 'Dasar',
            content: '<p style="margin:0;font-size:14px;line-height:1.6;text-align:center;color:#334155;">Dengan memohon rahmat Tuhan Yang Maha Esa, kami mengundang Bapak/Ibu/Saudara/i untuk menghadiri acara kami.</p>',
        },
        {
            id: 'blockquote-text',
            label: 'Kutipan / Quote',
            category: 'Dasar',
            content: '<blockquote style="margin:0;padding:16px 20px;border-left:3px solid #0ea5e9;background-color:#f8fafc;border-radius:0 12px 12px 0;font-style:italic;font-size:14px;line-height:1.7;color:#334155;">"Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup dari jenismu sendiri."<footer style="margin-top:8px;font-style:normal;font-size:12px;font-weight:700;color:#0f172a;">— QS. Ar-Rum: 21</footer></blockquote>',
        },
        {
            id: 'list-items',
            label: 'Daftar (List)',
            category: 'Dasar',
            content: '<ul style="margin:0;padding-left:20px;font-size:14px;line-height:1.8;color:#334155;"><li>Hadir tepat waktu sesuai jadwal sesi</li><li>Tunjukkan QR Tiket saat registrasi</li><li>Patuhi protokol dan dresscode acara</li></ul>',
        },
        {
            id: 'link-text',
            label: 'Link Teks',
            category: 'Dasar',
            content: '<a href="#lokasi" style="color:#0284c7;font-size:14px;font-weight:600;text-decoration:underline;">Lihat Lokasi Acara</a>',
        },
        {
            id: 'button-cta',
            label: 'Tombol',
            category: 'Dasar',
            content: '<a href="#rsvp" style="display:inline-block;padding:10px 20px;background-color:#0f172a;color:#ffffff;border-radius:8px;text-decoration:none;font-size:14px;font-weight:600;">Konfirmasi Kehadiran</a>',
        },
        {
            id: 'badge-pill',
            label: 'Badge / Label',
            category: 'Dasar',
            content: '<span style="display:inline-block;padding:4px 12px;background-color:#e0f2fe;color:#0369a1;border-radius:9999px;font-size:12px;font-weight:700;">Save The Date</span>',
        },
        {
            id: 'divider-line',
            label: 'Pembatas',
            category: 'Dasar',
            content: '<hr style="border:none;border-top:1px solid #cbd5e1;margin:16px 0;" />',
        },
        {
            id: 'spacer-box',
            label: 'Spasi (24px)',
            category: 'Dasar',
            content: '<div style="height:24px;width:100%;"></div>',
        },
        {
            id: 'spacer-lg',
            label: 'Spasi Besar (48px)',
            category: 'Dasar',
            content: '<div style="height:48px;width:100%;"></div>',
        },

        // 3. Media & Visual
        {
            id: 'image-block',
            label: 'Gambar',
            category: 'Media & Visual',
            select: true,
            content: { type: 'image' },
            activate: true,
        },
        {
            id: 'framed-photo',
            label: 'Foto Berbingkai',
            category: 'Media & Visual',
            content: '<figure style="margin:0;padding:8px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 4px 12px rgba(15,23,42,0.06);text-align:center;"><img src="https://placehold.co/600x400?text=Foto+Undangan" alt="Foto Undangan" style="width:100%;height:auto;border-radius:10px;display:block;object-fit:cover;" /><figcaption style="margin-top:8px;font-size:12px;color:#64748b;">Keterangan foto momen spesial</figcaption></figure>',
        },
        {
            id: 'icon-calendar',
            label: 'Ikon Kalender',
            category: 'Media & Visual',
            content: '<div style="display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:9999px;background-color:#e0f2fe;color:#0284c7;font-size:18px;">&#128197;</div>',
        },
        {
            id: 'icon-location',
            label: 'Ikon Lokasi',
            category: 'Media & Visual',
            content: '<div style="display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:9999px;background-color:#ffe4e6;color:#e11d48;font-size:18px;">&#128205;</div>',
        },
        {
            id: 'icon-heart',
            label: 'Ikon Hati',
            category: 'Media & Visual',
            content: '<div style="display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:9999px;background-color:#fce7f3;color:#db2777;font-size:18px;">&#9829;</div>',
        },
        {
            id: 'icon-clock',
            label: 'Ikon Jam',
            category: 'Media & Visual',
            content: '<div style="display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:9999px;background-color:#fef3c7;color:#d97706;font-size:18px;">&#128337;</div>',
        },
    ];

    blocks.forEach((block) => bm.add(block.id, block));
}
