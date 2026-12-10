/**
 * Daftarkan custom component blok dinamis undangan pada GrapesJS.
 * Di editor, komponen hanya berupa blok flow yang dapat diatur gaya dan trait-nya;
 * logika interaktif dikunci di Blade & Alpine.js.
 */
export function registerInvitationBlocks(editor) {
    const domc = editor.DomComponents;
    const bm = editor.BlockManager;

    const flowBaseStyle = {
        display: 'flex',
        'flex-direction': 'column',
        gap: '12px',
        padding: '24px 16px',
        width: '100%',
        'box-sizing': 'border-box',
    };

    // 1. Cover Undangan
    domc.addType('invite-cover', {
        isComponent: (el) => el.getAttribute?.('data-block') === 'cover',
        model: {
            defaults: {
                tagName: 'section',
                droppable: false,
                attributes: {
                    'data-block': 'cover',
                    'data-variant': 'centered',
                    'data-title': '{{couple.names}}',
                    'data-subtitle': '{{event.title}}',
                    'data-cta': 'Buka Undangan',
                },
                style: {
                    ...flowBaseStyle,
                    'align-items': 'center',
                    'text-align': 'center',
                    'background-color': '#f8fafc',
                    'border-radius': '12px',
                },
                components: `
                    <p style="margin:0;font-size:12px;letter-spacing:0.1em;text-transform:uppercase;color:#64748b;">{{event.title}}</p>
                    <h1 style="margin:0;font-size:28px;font-weight:700;color:#0f172a;">{{couple.names}}</h1>
                    <p style="margin:0;font-size:13px;color:#475569;">Kepada Yth. {{guest.name}}</p>
                    <span style="display:inline-block;padding:10px 20px;background:#0f172a;color:#ffffff;border-radius:9999px;font-size:13px;font-weight:600;">Buka Undangan</span>
                `,
                traits: [
                    {
                        type: 'select',
                        name: 'data-variant',
                        label: 'Gaya Cover',
                        options: [
                            { id: 'centered', name: 'Tengah (Centered)' },
                            { id: 'split', name: 'Split' },
                            { id: 'full-bleed', name: 'Full Bleed' },
                        ],
                    },
                    { type: 'text', name: 'data-title', label: 'Judul / Mempelai' },
                    { type: 'text', name: 'data-subtitle', label: 'Subjudul Acara' },
                    { type: 'text', name: 'data-cta', label: 'Teks Tombol' },
                ],
            },
        },
    });

    // 2. Countdown Acara
    domc.addType('invite-countdown', {
        isComponent: (el) => el.getAttribute?.('data-block') === 'countdown',
        model: {
            defaults: {
                tagName: 'section',
                droppable: false,
                attributes: {
                    'data-block': 'countdown',
                    'data-title': 'Menuju Hari Bahagia',
                    'data-target': '{{event.starts_at}}',
                    'data-variant': 'cards',
                },
                style: {
                    ...flowBaseStyle,
                    'align-items': 'center',
                    'text-align': 'center',
                    'background-color': '#ffffff',
                },
                components: `
                    <h2 style="margin:0;font-size:18px;font-weight:700;color:#0f172a;">Menuju Hari Bahagia</h2>
                    <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
                        <div style="padding:10px 14px;border:1px solid #e2e8f0;border-radius:10px;min-width:60px;"><strong>00</strong><div style="font-size:11px;color:#64748b;">Hari</div></div>
                        <div style="padding:10px 14px;border:1px solid #e2e8f0;border-radius:10px;min-width:60px;"><strong>00</strong><div style="font-size:11px;color:#64748b;">Jam</div></div>
                        <div style="padding:10px 14px;border:1px solid #e2e8f0;border-radius:10px;min-width:60px;"><strong>00</strong><div style="font-size:11px;color:#64748b;">Menit</div></div>
                        <div style="padding:10px 14px;border:1px solid #e2e8f0;border-radius:10px;min-width:60px;"><strong>00</strong><div style="font-size:11px;color:#64748b;">Detik</div></div>
                    </div>
                `,
                traits: [
                    { type: 'text', name: 'data-title', label: 'Judul Blok' },
                    { type: 'text', name: 'data-target', label: 'Token Tanggal Target' },
                    {
                        type: 'select',
                        name: 'data-variant',
                        label: 'Tampilan',
                        options: [
                            { id: 'cards', name: 'Kartu' },
                            { id: 'inline', name: 'Sebaris' },
                            { id: 'minimal', name: 'Minimalis' },
                        ],
                    },
                ],
            },
        },
    });

    // 3. Daftar Sesi Acara
    domc.addType('invite-sessions', {
        isComponent: (el) => el.getAttribute?.('data-block') === 'sessions',
        model: {
            defaults: {
                tagName: 'section',
                droppable: false,
                attributes: {
                    'data-block': 'sessions',
                    'data-title': 'Rangkaian Acara',
                    'data-variant': 'cards',
                    'data-show-map': '1',
                },
                style: {
                    ...flowBaseStyle,
                    'background-color': '#f8fafc',
                },
                components: `
                    <h2 style="margin:0;font-size:18px;font-weight:700;text-align:center;color:#0f172a;">Rangkaian Acara</h2>
                    <div style="padding:14px;border:1px solid #e2e8f0;border-radius:12px;background:#ffffff;">
                        <p style="margin:0 0 4px;font-weight:700;font-size:14px;">[Blok Dinamis: Daftar Sesi Acara]</p>
                        <p style="margin:0;font-size:12px;color:#64748b;">Otomatis menampilkan sesi, waktu, lokasi, peta, dan livestream acara.</p>
                    </div>
                `,
                traits: [
                    { type: 'text', name: 'data-title', label: 'Judul Blok' },
                    {
                        type: 'select',
                        name: 'data-variant',
                        label: 'Tata Letak',
                        options: [
                            { id: 'cards', name: 'Kartu' },
                            { id: 'timeline', name: 'Timeline' },
                        ],
                    },
                    {
                        type: 'checkbox',
                        name: 'data-show-map',
                        label: 'Tampilkan Tombol Peta',
                        valueTrue: '1',
                        valueFalse: '0',
                    },
                ],
            },
        },
    });

    // 4. Galeri Foto (Masonry, Carousel, Polaroid)
    domc.addType('invite-gallery', {
        isComponent: (el) => el.getAttribute?.('data-block') === 'gallery',
        model: {
            defaults: {
                tagName: 'section',
                droppable: false,
                attributes: {
                    'data-block': 'gallery',
                    'data-title': 'Galeri Momen',
                    'data-layout': 'masonry',
                    'data-columns': '2',
                },
                style: {
                    ...flowBaseStyle,
                    'background-color': '#ffffff',
                },
                components: `
                    <h2 style="margin:0;font-size:18px;font-weight:700;text-align:center;color:#0f172a;">Galeri Momen</h2>
                    <div style="padding:14px;border:1px dashed #cbd5e1;border-radius:12px;text-align:center;">
                        <p style="margin:0 0 4px;font-weight:700;font-size:14px;">[Blok Dinamis: Galeri]</p>
                        <p style="margin:0;font-size:12px;color:#64748b;">Mendukung tata letak Masonry, Carousel, dan Polaroid.</p>
                    </div>
                `,
                traits: [
                    { type: 'text', name: 'data-title', label: 'Judul Galeri' },
                    {
                        type: 'select',
                        name: 'data-layout',
                        label: 'Tata Letak Galeri',
                        options: [
                            { id: 'masonry', name: 'Masonry' },
                            { id: 'carousel', name: 'Carousel' },
                            { id: 'polaroid', name: 'Polaroid' },
                        ],
                    },
                    {
                        type: 'select',
                        name: 'data-columns',
                        label: 'Jumlah Kolom',
                        options: [
                            { id: '2', name: '2 Kolom' },
                            { id: '3', name: '3 Kolom' },
                        ],
                    },
                ],
            },
        },
    });

    bm.add('invite-cover-block', {
        label: 'Cover Undangan',
        category: 'Blok Dinamis',
        content: { type: 'invite-cover' },
    });

    bm.add('invite-countdown-block', {
        label: 'Countdown',
        category: 'Blok Dinamis',
        content: { type: 'invite-countdown' },
    });

    bm.add('invite-sessions-block', {
        label: 'Daftar Sesi Acara',
        category: 'Blok Dinamis',
        content: { type: 'invite-sessions' },
    });

    bm.add('invite-gallery-block', {
        label: 'Galeri Foto',
        category: 'Blok Dinamis',
        content: { type: 'invite-gallery' },
    });
}
