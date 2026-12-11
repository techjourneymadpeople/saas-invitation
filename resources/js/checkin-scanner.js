import { Html5Qrcode } from 'html5-qrcode';

const DB_NAME = 'saas_checkin_db';
const DB_VERSION = 1;

function openDb() {
    return new Promise((resolve, reject) => {
        const req = indexedDB.open(DB_NAME, DB_VERSION);
        req.onupgradeneeded = () => {
            const db = req.result;
            if (!db.objectStoreNames.contains('rosters')) {
                db.createObjectStore('rosters', { keyPath: 'event_id' });
            }
            if (!db.objectStoreNames.contains('queue')) {
                db.createObjectStore('queue', { keyPath: 'client_uuid' });
            }
        };
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });
}

async function saveRoster(eventId, payload) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction('rosters', 'readwrite');
        tx.objectStore('rosters').put({
            event_id: Number(eventId),
            ends_at: payload.ends_at,
            guests: payload.guests || [],
            saved_at: Date.now(),
        });
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error);
    });
}

async function loadRoster(eventId) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction('rosters', 'readonly');
        const req = tx.objectStore('rosters').get(Number(eventId));
        req.onsuccess = () => resolve(req.result || null);
        req.onerror = () => reject(req.error);
    });
}

async function clearRosterAndQueue(eventId) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(['rosters', 'queue'], 'readwrite');
        if (eventId) {
            tx.objectStore('rosters').delete(Number(eventId));
        } else {
            tx.objectStore('rosters').clear();
        }
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error);
    });
}

async function enqueueScan(item) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction('queue', 'readwrite');
        tx.objectStore('queue').put(item);
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error);
    });
}

async function getQueuedScans(eventId) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction('queue', 'readonly');
        const req = tx.objectStore('queue').getAll();
        req.onsuccess = () => {
            const all = req.result || [];
            resolve(all.filter((item) => Number(item.event_id) === Number(eventId)));
        };
        req.onerror = () => reject(req.error);
    });
}

async function removeQueuedScans(uuids) {
    if (!uuids.length) return;
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction('queue', 'readwrite');
        const store = tx.objectStore('queue');
        uuids.forEach((id) => store.delete(id));
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error);
    });
}

window.createCheckinScanner = function (config) {
    return {
        eventId: config.eventId,
        selectedSessionId: config.defaultSessionId || '',
        online: navigator.onLine,
        scanning: false,
        scannerInstance: null,
        lastScannedText: '',
        lastScanTs: 0,
        searchQuery: '',
        searchResults: [],
        rosterCount: 0,
        pendingQueueCount: 0,
        syncing: false,
        dashboard: config.initialDashboard || { sessions: [], recent: [] },
        banner: null,
        csrfToken: config.csrfToken,
        urls: config.urls,
        deviceLabel: navigator.userAgent.slice(0, 80),

        async init() {
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('/sw-checkin.js').catch(() => {});
            }

            window.addEventListener('online', () => {
                this.online = true;
                this.syncPending();
            });
            window.addEventListener('offline', () => {
                this.online = false;
            });

            document.querySelectorAll('form[action*="logout"]').forEach((form) => {
                form.addEventListener('submit', () => {
                    clearRosterAndQueue(null).catch(() => {});
                });
            });

            await this.checkExpiryAndLoadRoster();
            await this.refreshQueueCount();

            if (this.online) {
                await this.syncPending();
            }

            setInterval(() => {
                if (this.online) {
                    this.pollDashboard();
                }
            }, 10000);
        },

        async checkExpiryAndLoadRoster() {
            const local = await loadRoster(this.eventId);
            if (local && local.ends_at) {
                const expireTime = new Date(local.ends_at).getTime() + 24 * 60 * 60 * 1000;
                if (Date.now() > expireTime) {
                    await clearRosterAndQueue(this.eventId);
                } else {
                    this.rosterCount = (local.guests || []).length;
                }
            }

            if (this.online) {
                try {
                    const res = await fetch(this.urls.roster, { headers: { Accept: 'application/json' } });
                    if (res.ok) {
                        const data = await res.json();
                        await saveRoster(this.eventId, data);
                        this.rosterCount = (data.guests || []).length;
                    }
                } catch (_) {}
            }
        },

        async refreshQueueCount() {
            const items = await getQueuedScans(this.eventId);
            this.pendingQueueCount = items.length;
        },

        async toggleCamera() {
            if (this.scanning) {
                await this.stopCamera();
                return;
            }
            this.scannerInstance = new Html5Qrcode('qr-reader');
            this.scanning = true;
            try {
                await this.scannerInstance.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 240, height: 240 } },
                    (decodedText) => {
                        const now = Date.now();
                        if (decodedText === this.lastScannedText && now - this.lastScanTs < 2500) {
                            return;
                        }
                        this.lastScannedText = decodedText;
                        this.lastScanTs = now;
                        this.handleQrScan(decodedText);
                    },
                    () => {}
                );
            } catch (err) {
                this.scanning = false;
                this.setBanner('red', 'Kamera Tidak Tersedia', err?.message || 'Izinkan akses kamera pada browser Anda.');
            }
        },

        async stopCamera() {
            if (this.scannerInstance) {
                try {
                    await this.scannerInstance.stop();
                    await this.scannerInstance.clear();
                } catch (_) {}
                this.scannerInstance = null;
            }
            this.scanning = false;
        },

        async handleQrScan(qrPayload) {
            if (!this.selectedSessionId) {
                this.setBanner('red', 'Pilih Sesi', 'Pilih sesi acara terlebih dahulu.');
                return;
            }

            const clientUuid = crypto.randomUUID ? crypto.randomUUID() : `${Date.now()}-${Math.random()}`;
            const checkedAt = new Date().toISOString();

            if (!this.online) {
                await this.handleOfflineScan({ qrPayload, clientUuid, checkedAt });
                return;
            }

            try {
                const res = await fetch(this.urls.scan, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({
                        event_session_id: Number(this.selectedSessionId),
                        method: 'qr',
                        qr_payload: qrPayload,
                        checked_at: checkedAt,
                        client_uuid: clientUuid,
                        device_label: this.deviceLabel,
                    }),
                });
                const data = await res.json();
                this.applyScanResponse(res.status, data);
                if (res.ok) {
                    await this.pollDashboard();
                }
            } catch (_) {
                await this.handleOfflineScan({ qrPayload, clientUuid, checkedAt });
            }
        },

        async handleOfflineScan({ qrPayload, guest = null, clientUuid, checkedAt }) {
            const roster = await loadRoster(this.eventId);
            const guests = roster?.guests || [];
            let matched = guest;

            if (!matched && qrPayload) {
                const parts = String(qrPayload).trim().split('.');
                const code = parts.length === 3 && parts[0] === 'v1' ? parts[1] : null;
                matched = code ? guests.find((g) => g.code === code) : null;
            }

            if (!matched) {
                this.setBanner('red', 'Tidak Valid (Offline)', 'Kode QR tidak ditemukan di roster acara ini.');
                return;
            }

            const sessionKey = String(this.selectedSessionId);
            const checkedSessions = matched.checked_sessions || {};
            if (checkedSessions[sessionKey]) {
                this.setBanner(
                    'yellow',
                    'Sudah Check-In',
                    `Sudah check-in pada ${new Date(checkedSessions[sessionKey]).toLocaleTimeString()}`,
                    matched
                );
                return;
            }

            checkedSessions[sessionKey] = checkedAt;
            matched.checked_sessions = checkedSessions;
            await saveRoster(this.eventId, { ends_at: roster?.ends_at, guests });

            await enqueueScan({
                event_id: Number(this.eventId),
                client_uuid: clientUuid,
                event_session_id: Number(this.selectedSessionId),
                method: guest ? 'manual' : 'qr',
                qr_payload: qrPayload || null,
                guest_id: matched.id,
                pax_in: matched.pax || 1,
                checked_at: checkedAt,
                device_label: this.deviceLabel,
            });
            await this.refreshQueueCount();

            this.setBanner('green', 'Berhasil (Offline - Menunggu Sinkron)', 'Tercatat di antrean lokal perangkat.', matched);
        },

        async searchGuests() {
            const q = this.searchQuery.trim();
            if (q.length < 2) {
                this.searchResults = [];
                return;
            }

            if (!this.online) {
                const roster = await loadRoster(this.eventId);
                const lower = q.toLowerCase();
                this.searchResults = (roster?.guests || [])
                    .filter((g) => g.name.toLowerCase().includes(lower))
                    .slice(0, 15);
                return;
            }

            const res = await fetch(`${this.urls.search}?q=${encodeURIComponent(q)}`, {
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                const data = await res.json();
                this.searchResults = data.guests || [];
            }
        },

        async manualCheckIn(guest) {
            if (!this.selectedSessionId) {
                this.setBanner('red', 'Pilih Sesi', 'Pilih sesi acara terlebih dahulu.');
                return;
            }

            const clientUuid = crypto.randomUUID ? crypto.randomUUID() : `${Date.now()}-${Math.random()}`;
            const checkedAt = new Date().toISOString();

            if (!this.online) {
                await this.handleOfflineScan({ qrPayload: null, guest, clientUuid, checkedAt });
                return;
            }

            const res = await fetch(this.urls.scan, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken,
                },
                body: JSON.stringify({
                    event_session_id: Number(this.selectedSessionId),
                    method: 'manual',
                    guest_id: guest.id,
                    pax_in: guest.pax || 1,
                    checked_at: checkedAt,
                    client_uuid: clientUuid,
                    device_label: this.deviceLabel,
                }),
            });
            const data = await res.json();
            this.applyScanResponse(res.status, data);
            if (res.ok) {
                await this.pollDashboard();
            }
        },

        async syncPending() {
            if (this.syncing || !this.online) return;
            const items = await getQueuedScans(this.eventId);
            if (!items.length) return;

            this.syncing = true;
            try {
                const res = await fetch(this.urls.sync, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({ scans: items }),
                });

                if (res.ok) {
                    const data = await res.json();
                    const syncedUuids = (data.results || []).map((r) => r.client_uuid).filter(Boolean);
                    await removeQueuedScans(syncedUuids);
                    await this.refreshQueueCount();
                    await this.pollDashboard();
                }
            } finally {
                this.syncing = false;
            }
        },

        async cancelCheckIn(checkInId) {
            const reason = window.prompt('Alasan pembatalan check-in (wajib):');
            if (!reason || reason.trim().length < 3) return;

            const url = this.urls.cancelTemplate.replace('__ID__', String(checkInId));
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken,
                },
                body: JSON.stringify({ reason: reason.trim() }),
            });

            if (res.ok) {
                await this.pollDashboard();
            } else {
                const data = await res.json().catch(() => ({}));
                alert(data.message || 'Gagal membatalkan check-in.');
            }
        },

        async pollDashboard() {
            try {
                const res = await fetch(this.urls.dashboard, { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    this.dashboard = await res.json();
                }
            } catch (_) {}
        },

        applyScanResponse(httpStatus, data) {
            if (httpStatus === 200 && data.status === 'success') {
                this.setBanner('green', 'Check-In Berhasil', data.message, data.guest);
            } else if (httpStatus === 409 || data.status === 'duplicate') {
                this.setBanner('yellow', 'Sudah Check-In', data.message, data.guest);
            } else {
                this.setBanner('red', 'Tidak Valid', data.message || 'Kode QR tidak valid.', data.guest || null);
            }
        },

        setBanner(color, title, message, guest = null) {
            this.banner = { color, title, message, guest };
        },

        activeSessionStats() {
            const list = this.dashboard?.sessions || [];
            return list.find((s) => Number(s.id) === Number(this.selectedSessionId)) || list[0] || null;
        },
    };
};
