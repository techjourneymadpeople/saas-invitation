import grapesjs from 'grapesjs';
import 'grapesjs/dist/css/grapes.min.css';
import { registerInvitationBlocks } from './builder/invitation-blocks';
import { registerStandardBlocks } from './builder/standard-blocks';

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

    const setStatus = (text, tone = 'muted') => {
        if (!statusEl) return;
        statusEl.textContent = text;
        statusEl.className = 'text-xs font-medium ' + (
            tone === 'success'
                ? 'text-emerald-400'
                : tone === 'error'
                    ? 'text-rose-400'
                    : 'text-slate-400'
        );
    };

    const editor = grapesjs.init({
        container: '#gjs',
        height: '100%',
        width: 'auto',
        fromElement: false,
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
            blocks: [],
        },
        styleManager: {
            sectors: [
                {
                    name: 'Dimensi',
                    open: false,
                    buildProps: ['width', 'height', 'max-width', 'min-height', 'margin', 'padding'],
                },
                {
                    name: 'Tata Letak',
                    open: true,
                    buildProps: ['display', 'flex-direction', 'justify-content', 'align-items', 'gap'],
                },
                {
                    name: 'Tipografi',
                    open: false,
                    buildProps: ['font-family', 'font-size', 'font-weight', 'letter-spacing', 'line-height', 'color', 'text-align', 'text-shadow'],
                },
                {
                    name: 'Dekorasi',
                    open: false,
                    buildProps: ['background-color', 'background-image', 'border-radius', 'border', 'box-shadow', 'opacity'],
                },
            ],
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

    // Daftarkan komponen layout/dasar/media & custom component blok dinamis undangan
    registerStandardBlocks(editor);
    registerInvitationBlocks(editor);

    // Set viewport mobile sebagai default & buka panel Blocks standar GrapesJS
    editor.setDevice('Mobile');
    editor.on('load', () => {
        const blocksBtn = editor.Panels.getButton('views', 'open-blocks');
        blocksBtn?.set('active', 1);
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
