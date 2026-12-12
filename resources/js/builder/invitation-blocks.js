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

    // 5. RSVP Tamu
    domc.addType('invite-rsvp', {
        isComponent: (el) => el.getAttribute?.('data-block') === 'rsvp',
        model: {
            defaults: {
                tagName: 'section',
                droppable: false,
                attributes: {
                    'data-block': 'rsvp',
                    'data-title': 'Konfirmasi Kehadiran (RSVP)',
                    'data-subtitle': 'Mohon konfirmasi kehadiran Anda.',
                    'data-allow-maybe': '1',
                },
                style: {
                    ...flowBaseStyle,
                    'background-color': '#f8fafc',
                },
                components: `
                    <h2 style="margin:0;font-size:18px;font-weight:700;text-align:center;color:#0f172a;">Konfirmasi Kehadiran (RSVP)</h2>
                    <div style="padding:14px;border:1px solid #e2e8f0;border-radius:12px;background:#ffffff;text-align:center;">
                        <p style="margin:0 0 4px;font-weight:700;font-size:14px;">[Blok Dinamis: Formulir RSVP]</p>
                        <p style="margin:0;font-size:12px;color:#64748b;">Terhubung ke endpoint publik RSVP pada undangan terbit.</p>
                    </div>
                `,
                traits: [
                    { type: 'text', name: 'data-title', label: 'Judul Blok' },
                    { type: 'text', name: 'data-subtitle', label: 'Subjudul' },
                    {
                        type: 'checkbox',
                        name: 'data-allow-maybe',
                        label: 'Izinkan Opsi Ragu-ragu',
                        valueTrue: '1',
                        valueFalse: '0',
                    },
                ],
            },
        },
    });

    // 6. Buku Tamu / Ucapan
    domc.addType('invite-wishes', {
        isComponent: (el) => el.getAttribute?.('data-block') === 'wishes',
        model: {
            defaults: {
                tagName: 'section',
                droppable: false,
                attributes: {
                    'data-block': 'wishes',
                    'data-title': 'Ucapan & Doa',
                    'data-placeholder': 'Tulis ucapan dan doa terbaik Anda...',
                    'data-per-page': '10',
                },
                style: {
                    ...flowBaseStyle,
                    'background-color': '#ffffff',
                },
                components: `
                    <h2 style="margin:0;font-size:18px;font-weight:700;text-align:center;color:#0f172a;">Ucapan &amp; Doa</h2>
                    <div style="padding:14px;border:1px solid #e2e8f0;border-radius:12px;background:#f8fafc;text-align:center;">
                        <p style="margin:0 0 4px;font-weight:700;font-size:14px;">[Blok Dinamis: Buku Tamu]</p>
                        <p style="margin:0;font-size:12px;color:#64748b;">Menampilkan ucapan terverifikasi dan formulir kirim ucapan.</p>
                    </div>
                `,
                traits: [
                    { type: 'text', name: 'data-title', label: 'Judul Blok' },
                    { type: 'text', name: 'data-placeholder', label: 'Placeholder Pesan' },
                    { type: 'number', name: 'data-per-page', label: 'Jumlah Per Halaman' },
                ],
            },
        },
    });

    // 7. Amplop Digital
    domc.addType('invite-gift', {
        isComponent: (el) => el.getAttribute?.('data-block') === 'gift',
        model: {
            defaults: {
                tagName: 'section',
                droppable: false,
                attributes: {
                    'data-block': 'gift',
                    'data-title': 'Amplop Digital',
                    'data-subtitle': 'Doa restu Anda merupakan karunia terindah bagi kami.',
                    'data-show-qris': '1',
                },
                style: {
                    ...flowBaseStyle,
                    'background-color': '#f8fafc',
                },
                components: `
                    <h2 style="margin:0;font-size:18px;font-weight:700;text-align:center;color:#0f172a;">Amplop Digital</h2>
                    <div style="padding:14px;border:1px solid #e2e8f0;border-radius:12px;background:#ffffff;text-align:center;">
                        <p style="margin:0 0 4px;font-weight:700;font-size:14px;">[Blok Dinamis: Amplop Digital]</p>
                        <p style="margin:0;font-size:12px;color:#64748b;">Rekening bank, e-wallet, dan QRIS dengan tombol salin.</p>
                    </div>
                `,
                traits: [
                    { type: 'text', name: 'data-title', label: 'Judul Blok' },
                    { type: 'text', name: 'data-subtitle', label: 'Subjudul' },
                    {
                        type: 'checkbox',
                        name: 'data-show-qris',
                        label: 'Tampilkan QRIS',
                        valueTrue: '1',
                        valueFalse: '0',
                    },
                ],
            },
        },
    });

    // 8. Peta Lokasi
    domc.addType('invite-map', {
        isComponent: (el) => el.getAttribute?.('data-block') === 'map',
        model: {
            defaults: {
                tagName: 'section',
                droppable: false,
                attributes: {
                    'data-block': 'map',
                    'data-title': 'Lokasi Acara',
                    'data-zoom': '15',
                },
                style: {
                    ...flowBaseStyle,
                    'background-color': '#ffffff',
                },
                components: `
                    <h2 style="margin:0;font-size:18px;font-weight:700;text-align:center;color:#0f172a;">Lokasi Acara</h2>
                    <div style="padding:14px;border:1px solid #e2e8f0;border-radius:12px;background:#f8fafc;text-align:center;">
                        <p style="margin:0 0 4px;font-weight:700;font-size:14px;">[Blok Dinamis: Peta Lokasi]</p>
                        <p style="margin:0;font-size:12px;color:#64748b;">Menampilkan koordinat lokasi dan tombol buka Google Maps.</p>
                    </div>
                `,
                traits: [
                    { type: 'text', name: 'data-title', label: 'Judul Blok' },
                    { type: 'number', name: 'data-zoom', label: 'Level Zoom (1-20)' },
                ],
            },
        },
    });

    // 9. Musik Latar
    domc.addType('invite-music', {
        isComponent: (el) => el.getAttribute?.('data-block') === 'music',
        model: {
            defaults: {
                tagName: 'section',
                droppable: false,
                attributes: {
                    'data-block': 'music',
                    'data-title': 'Musik Latar',
                    'data-autoplay': '1',
                    'data-loop': '1',
                },
                style: {
                    ...flowBaseStyle,
                    'align-items': 'center',
                    'background-color': '#f8fafc',
                },
                components: `
                    <div style="padding:10px 16px;border:1px solid #e2e8f0;border-radius:9999px;background:#ffffff;font-size:12px;font-weight:600;color:#0f172a;">
                        &#9835; [Blok Dinamis: Pemutar Musik Latar]
                    </div>
                `,
                traits: [
                    { type: 'text', name: 'data-title', label: 'Judul Lagu / Label' },
                    {
                        type: 'checkbox',
                        name: 'data-autoplay',
                        label: 'Putar Otomatis Saat Dibuka',
                        valueTrue: '1',
                        valueFalse: '0',
                    },
                    {
                        type: 'checkbox',
                        name: 'data-loop',
                        label: 'Ulangi Terus (Loop)',
                        valueTrue: '1',
                        valueFalse: '0',
                    },
                ],
            },
        },
    });

    bm.add('invite-rsvp-block', {
        label: 'RSVP',
        category: 'Blok Dinamis',
        content: { type: 'invite-rsvp' },
    });

    bm.add('invite-wishes-block', {
        label: 'Buku Tamu',
        category: 'Blok Dinamis',
        content: { type: 'invite-wishes' },
    });

    bm.add('invite-gift-block', {
        label: 'Amplop Digital',
        category: 'Blok Dinamis',
        content: { type: 'invite-gift' },
    });

    bm.add('invite-map-block', {
        label: 'Peta Lokasi',
        category: 'Blok Dinamis',
        content: { type: 'invite-map' },
    });

    bm.add('invite-music-block', {
        label: 'Musik Latar',
        category: 'Blok Dinamis',
        content: { type: 'invite-music' },
    });

    // 10. Tiket QR Check-In (Blok Dinamis)
    domc.addType('invite-qr-ticket', {
        isComponent: (el) => el.getAttribute?.('data-block') === 'qr-ticket',
        model: {
            defaults: {
                tagName: 'section',
                droppable: false,
                attributes: {
                    'data-block': 'qr-ticket',
                    'data-title': 'Tiket QR Check-In',
                    'data-subtitle': 'Tunjukkan QR ini kepada petugas saat registrasi di lokasi acara.',
                },
                style: {
                    ...flowBaseStyle,
                    'align-items': 'center',
                    'text-align': 'center',
                    'background-color': '#ffffff',
                },
                components: `
                    <div style="padding:18px;border:1px solid #e2e8f0;border-radius:16px;background:#f8fafc;max-width:300px;width:100%;">
                        <p style="margin:0 0 6px;font-weight:700;font-size:14px;color:#0f172a;">[Blok Dinamis: Tiket QR Check-In]</p>
                        <div style="width:96px;height:96px;margin:10px auto;border:2px dashed #94a3b8;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:11px;color:#64748b;background:#ffffff;">QR Tamu</div>
                        <p style="margin:0;font-size:11px;color:#64748b;">Otomatis tampil untuk tamu dengan tautan personal (?to=kode).</p>
                    </div>
                `,
                traits: [
                    { type: 'text', name: 'data-title', label: 'Judul Tiket QR' },
                    { type: 'text', name: 'data-subtitle', label: 'Keterangan Tiket' },
                ],
            },
        },
    });

    bm.add('invite-qr-ticket-block', {
        label: 'Tiket QR Check-In',
        category: 'Blok Dinamis',
        content: { type: 'invite-qr-ticket' },
    });

    // 11. Profil Mempelai / Tuan Rumah
    bm.add('invite-couple-profile', {
        label: 'Profil Mempelai',
        category: 'Konten Undangan',
        content: `
            <section style="display:flex;flex-direction:column;gap:16px;padding:24px 16px;width:100%;box-sizing:border-box;text-align:center;">
                <h2 style="margin:0;font-size:20px;font-weight:700;color:#0f172a;">Mempelai</h2>
                <div style="display:flex;flex-wrap:wrap;gap:14px;justify-content:center;">
                    <article style="flex:1 1 150px;padding:16px;border:1px solid #e2e8f0;border-radius:16px;background:#ffffff;box-sizing:border-box;">
                        <img src="https://placehold.co/240x240?text=Mempelai+Wanita" alt="Mempelai Wanita" style="width:88px;height:88px;border-radius:9999px;object-fit:cover;margin:0 auto 10px;display:block;" />
                        <h3 style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">{{couple.bride_name}}</h3>
                        <p style="margin:6px 0 0;font-size:12px;line-height:1.5;color:#64748b;">{{couple.bride_parents}}</p>
                        <p style="margin:6px 0 0;font-size:11px;font-weight:600;color:#0284c7;">{{couple.bride_instagram}}</p>
                    </article>
                    <article style="flex:1 1 150px;padding:16px;border:1px solid #e2e8f0;border-radius:16px;background:#ffffff;box-sizing:border-box;">
                        <img src="https://placehold.co/240x240?text=Mempelai+Pria" alt="Mempelai Pria" style="width:88px;height:88px;border-radius:9999px;object-fit:cover;margin:0 auto 10px;display:block;" />
                        <h3 style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">{{couple.groom_name}}</h3>
                        <p style="margin:6px 0 0;font-size:12px;line-height:1.5;color:#64748b;">{{couple.groom_parents}}</p>
                        <p style="margin:6px 0 0;font-size:11px;font-weight:600;color:#0284c7;">{{couple.groom_instagram}}</p>
                    </article>
                </div>
            </section>
        `,
    });

    // 12. Ayat Suci / Doa Pembuka
    bm.add('invite-quote-doa', {
        label: 'Ayat / Doa Pembuka',
        category: 'Konten Undangan',
        content: `
            <section style="padding:24px 16px;width:100%;box-sizing:border-box;">
                <blockquote style="margin:0;padding:20px;border:1px solid #e2e8f0;border-radius:16px;background:#f8fafc;text-align:center;">
                    <p style="margin:0;font-size:13px;line-height:1.8;font-style:italic;color:#334155;">"{{content.quote_text}}"</p>
                    <footer style="margin-top:10px;font-size:12px;font-weight:700;color:#0f172a;">— {{content.quote_source}}</footer>
                </blockquote>
            </section>
        `,
    });

    // 13. Kisah Cinta / Timeline
    bm.add('invite-love-story', {
        label: 'Kisah Cinta / Timeline',
        category: 'Konten Undangan',
        content: `
            <section style="display:flex;flex-direction:column;gap:12px;padding:24px 16px;width:100%;box-sizing:border-box;">
                <h2 style="margin:0;font-size:20px;font-weight:700;text-align:center;color:#0f172a;">Kisah Kami</h2>
                <div style="display:flex;flex-direction:column;gap:10px;">
                    <article style="padding:14px;border-left:3px solid #0284c7;background:#ffffff;border-radius:0 12px 12px 0;border-top:1px solid #e2e8f0;border-right:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;">
                        <span style="font-size:11px;font-weight:700;color:#0284c7;">{{story.step_1_date}}</span>
                        <h3 style="margin:2px 0 4px;font-size:14px;font-weight:700;color:#0f172a;">{{story.step_1_title}}</h3>
                        <p style="margin:0;font-size:12px;line-height:1.6;color:#475569;">{{story.step_1_text}}</p>
                    </article>
                    <article style="padding:14px;border-left:3px solid #0284c7;background:#ffffff;border-radius:0 12px 12px 0;border-top:1px solid #e2e8f0;border-right:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;">
                        <span style="font-size:11px;font-weight:700;color:#0284c7;">{{story.step_2_date}}</span>
                        <h3 style="margin:2px 0 4px;font-size:14px;font-weight:700;color:#0f172a;">{{story.step_2_title}}</h3>
                        <p style="margin:0;font-size:12px;line-height:1.6;color:#475569;">{{story.step_2_text}}</p>
                    </article>
                    <article style="padding:14px;border-left:3px solid #0284c7;background:#ffffff;border-radius:0 12px 12px 0;border-top:1px solid #e2e8f0;border-right:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;">
                        <span style="font-size:11px;font-weight:700;color:#0284c7;">{{story.step_3_date}}</span>
                        <h3 style="margin:2px 0 4px;font-size:14px;font-weight:700;color:#0f172a;">{{story.step_3_title}}</h3>
                        <p style="margin:0;font-size:12px;line-height:1.6;color:#475569;">{{story.step_3_text}}</p>
                    </article>
                </div>
            </section>
        `,
    });

    // 14. Turut Mengundang & Penutup
    bm.add('invite-closing-footer', {
        label: 'Penutup & Turut Mengundang',
        category: 'Konten Undangan',
        content: `
            <footer style="display:flex;flex-direction:column;gap:10px;padding:28px 16px;text-align:center;background:#0f172a;color:#ffffff;border-radius:16px 16px 0 0;box-sizing:border-box;">
                <p style="margin:0;font-size:13px;line-height:1.7;color:#cbd5e1;">{{content.closing_text}}</p>
                <h3 style="margin:4px 0 0;font-size:20px;font-weight:700;color:#ffffff;">{{couple.names}}</h3>
                <div style="margin-top:8px;padding-top:10px;border-top:1px solid rgba(255,255,255,0.12);">
                    <p style="margin:0;font-size:11px;text-transform:uppercase;letter-spacing:0.08em;color:#94a3b8;">Turut Mengundang</p>
                    <p style="margin:4px 0 0;font-size:12px;color:#e2e8f0;">{{content.turut_mengundang}}</p>
                </div>
            </footer>
        `,
    });
}
