import grapesjs from 'grapesjs';
import 'grapesjs/dist/css/grapes.min.css';
import { registerInvitationBlocks } from './builder/invitation-blocks';

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('template-builder-app');
    if (!root) return;

    const loadUrl = root.dataset.loadUrl;
    const saveUrl = root.dataset.saveUrl;
    const assetsUrl = root.dataset.assetsUrl;
    const uploadUrl = root.dataset.uploadUrl;
    const csrfToken = root.dataset.csrfToken;
    const statusEl = document.getElementById('builder-save-status');
    const versionBadge = document.getElementById('builder-version-badge');
    const saveBtn = document.getElementById('builder-save-btn');
    const deviceButtons = document.querySelectorAll('[data-device-btn]');
    const leftTabButtons = document.querySelectorAll('[data-left-tab]');
    const rightTabButtons = document.querySelectorAll('[data-right-tab]');

    const setStatus = (text, tone = 'muted') => {
        if (!statusEl) return;
        statusEl.textContent = text;
        statusEl.className = 'text-xs font-medium ' + (
            tone === 'success'
                ? 'text-emerald-600'
                : tone === 'error'
                    ? 'text-rose-600'
                    : 'text-slate-500'
        );
    };

    const editor = grapesjs.init({
        container: '#gjs-canvas',
        height: '100%',
        width: 'auto',
        fromElement: false,
        panels: { defaults: [] },
        deviceManager: {
            devices: [
                {
                    id: 'MobileS',
                    name: 'Mobile 360px',
                    width: '360px',
                    widthMedia: '480px',
                },
                {
                    id: 'Mobile',
                    name: 'Mobile 390px',
                    width: '390px',
                    widthMedia: '480px',
                },
                {
                    id: 'Tablet',
                    name: 'Tablet',
                    width: '768px',
                    widthMedia: '992px',
                },
                {
                    id: 'Desktop',
                    name: 'Desktop',
                    width: '',
                },
            ],
        },
        blockManager: {
            appendTo: '#gjs-blocks',
            blocks: [
                {
                    id: 'section-stack',
                    label: 'Bagian (Stack)',
                    category: 'Tata Letak',
                    content: '<section style="display:flex;flex-direction:column;gap:12px;padding:24px 16px;"><h2 style="margin:0;font-size:20px;">Judul Bagian</h2><p style="margin:0;font-size:14px;">Isi teks undangan di sini.</p></section>',
                },
                {
                    id: 'heading-text',
                    label: 'Judul',
                    category: 'Dasar',
                    content: '<h2 style="margin:0;font-size:22px;text-align:center;">{{couple.names}}</h2>',
                },
                {
                    id: 'paragraph-text',
                    label: 'Paragraf',
                    category: 'Dasar',
                    content: '<p style="margin:0;font-size:14px;line-height:1.6;text-align:center;">Dengan memohon rahmat Tuhan Yang Maha Esa, kami mengundang Bapak/Ibu/Saudara/i.</p>',
                },
                {
                    id: 'button-cta',
                    label: 'Tombol',
                    category: 'Dasar',
                    content: '<a href="#rsvp" style="display:inline-block;padding:10px 20px;background:#0f172a;color:#ffffff;border-radius:8px;text-decoration:none;font-size:14px;">Buka Undangan</a>',
                },
            ],
        },
        layerManager: {
            appendTo: '#gjs-layers',
        },
        styleManager: {
            appendTo: '#gjs-styles',
            sectors: [
                {
                    name: 'Tata Letak',
                    open: true,
                    buildProps: ['display', 'flex-direction', 'justify-content', 'align-items', 'gap', 'padding', 'margin'],
                },
                {
                    name: 'Tipografi',
                    open: false,
                    buildProps: ['font-family', 'font-size', 'font-weight', 'line-height', 'color', 'text-align'],
                },
                {
                    name: 'Latar & Garis',
                    open: false,
                    buildProps: ['background-color', 'border-radius', 'border'],
                },
            ],
        },
        traitManager: {
            appendTo: '#gjs-traits',
        },
        assetManager: {
            upload: uploadUrl,
            uploadName: 'files',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            autoAdd: true,
        },
        storageManager: {
            type: 'remote',
            autosave: false,
            autoload: true,
            options: {
                remote: {
                    urlLoad: loadUrl,
                    urlStore: saveUrl,
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    onStore: (data) => ({
                        data,
                        html: editor.getHtml(),
                        css: editor.getCss(),
                    }),
                    onLoad: (result) => {
                        if (result && result.version && versionBadge) {
                            versionBadge.textContent = 'v' + result.version;
                        }
                        return result?.data || {};
                    },
                },
            },
        },
    });

    // Muat daftar aset platform (tenant_id = null) ke Asset Manager
    if (assetsUrl) {
        fetch(assetsUrl, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then((res) => res.json())
            .then((result) => {
                if (result && Array.isArray(result.data)) {
                    editor.AssetManager.add(result.data);
                }
            })
            .catch((err) => console.error('Gagal memuat aset platform:', err));
    }

    // Daftarkan custom component blok dinamis undangan
    registerInvitationBlocks(editor);

    // Set viewport mobile sebagai default
    editor.setDevice('Mobile');

    const updateDeviceButtons = (activeDevice) => {
        deviceButtons.forEach((btn) => {
            const isActive = btn.dataset.deviceBtn === activeDevice;
            btn.classList.toggle('bg-[#00B7FF]', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('bg-slate-100', !isActive);
            btn.classList.toggle('text-slate-700', !isActive);
        });
    };

    updateDeviceButtons('Mobile');

    deviceButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetDevice = btn.dataset.deviceBtn;
            editor.setDevice(targetDevice);
            updateDeviceButtons(targetDevice);
        });
    });

    // Tab switcher panel kiri (Blok / Layer)
    leftTabButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.leftTab;
            leftTabButtons.forEach((b) => {
                const active = b.dataset.leftTab === target;
                b.classList.toggle('border-[#00B7FF]', active);
                b.classList.toggle('text-[#00B7FF]', active);
                b.classList.toggle('border-transparent', !active);
                b.classList.toggle('text-slate-500', !active);
            });
            document.getElementById('gjs-blocks')?.classList.toggle('hidden', target !== 'blocks');
            document.getElementById('gjs-layers')?.classList.toggle('hidden', target !== 'layers');
        });
    });

    // Tab switcher panel kanan (Gaya / Properti)
    rightTabButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.rightTab;
            rightTabButtons.forEach((b) => {
                const active = b.dataset.rightTab === target;
                b.classList.toggle('border-[#00B7FF]', active);
                b.classList.toggle('text-[#00B7FF]', active);
                b.classList.toggle('border-transparent', !active);
                b.classList.toggle('text-slate-500', !active);
            });
            document.getElementById('gjs-styles')?.classList.toggle('hidden', target !== 'styles');
            document.getElementById('gjs-traits')?.classList.toggle('hidden', target !== 'traits');
        });
    });

    const triggerSave = async () => {
        setStatus('Menyimpan...', 'muted');
        if (saveBtn) saveBtn.disabled = true;

        try {
            const response = await editor.store();
            if (response && response.version && versionBadge) {
                versionBadge.textContent = 'v' + response.version;
            }
            setStatus('Tersimpan', 'success');
        } catch (error) {
            console.error('Gagal menyimpan project_data:', error);
            setStatus('Gagal menyimpan', 'error');
        } finally {
            if (saveBtn) saveBtn.disabled = false;
        }
    };

    saveBtn?.addEventListener('click', triggerSave);

    editor.on('storage:start:load', () => setStatus('Memuat desain...', 'muted'));
    editor.on('storage:end:load', () => setStatus('Desain dimuat', 'muted'));
    editor.on('storage:error', () => setStatus('Gagal sinkronisasi', 'error'));
    editor.on('change:changesCount', () => setStatus('Belum disimpan', 'muted'));

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            triggerSave();
        }
    });
});
