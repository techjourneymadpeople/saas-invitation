document.addEventListener('DOMContentLoaded', () => {
    // 1. Cover Undangan
    document.querySelectorAll('[data-block="cover"]').forEach((section) => {
        const btn = section.querySelector('[data-action="open-invitation"]');
        btn?.addEventListener('click', () => {
            window.dispatchEvent(new CustomEvent('invitation-opened'));
            const target = document.getElementById('invitation-content');
            target?.scrollIntoView({ behavior: 'smooth' });
        });
    });

    // 2. Countdown Acara
    document.querySelectorAll('[data-block="countdown"]').forEach((section) => {
        const targetMs = Date.parse(section.dataset.target || '');
        const grid = section.querySelector('[data-countdown-grid]');
        const finishedEl = section.querySelector('[data-countdown-finished]');
        const daysEl = section.querySelector('[data-part="days"]');
        const hoursEl = section.querySelector('[data-part="hours"]');
        const minutesEl = section.querySelector('[data-part="minutes"]');
        const secondsEl = section.querySelector('[data-part="seconds"]');
        let timer = null;

        const update = () => {
            const diff = targetMs - Date.now();
            if (Number.isNaN(targetMs) || diff <= 0) {
                grid?.classList.add('hidden');
                finishedEl?.classList.remove('hidden');
                if (timer) clearInterval(timer);
                return;
            }

            grid?.classList.remove('hidden');
            finishedEl?.classList.add('hidden');
            if (daysEl) daysEl.textContent = String(Math.floor(diff / 86400000)).padStart(2, '0');
            if (hoursEl) hoursEl.textContent = String(Math.floor((diff % 86400000) / 3600000)).padStart(2, '0');
            if (minutesEl) minutesEl.textContent = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
            if (secondsEl) secondsEl.textContent = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
        };

        update();
        timer = setInterval(update, 1000);
    });

    // 3. Galeri & Lightbox
    document.querySelectorAll('[data-block="gallery"]').forEach((section) => {
        const slides = Array.from(section.querySelectorAll('[data-gallery-slide]'));
        const counter = section.querySelector('[data-gallery-counter]');
        const prevBtn = section.querySelector('[data-gallery-prev]');
        const nextBtn = section.querySelector('[data-gallery-next]');
        const lightbox = section.querySelector('[data-gallery-lightbox]');
        const lightboxImg = section.querySelector('[data-gallery-lightbox-img]');
        let activeIndex = 0;

        const renderSlides = () => {
            slides.forEach((slide, idx) => slide.classList.toggle('hidden', idx !== activeIndex));
            if (counter && slides.length > 0) {
                counter.textContent = `${activeIndex + 1} / ${slides.length}`;
            }
        };

        if (slides.length > 0) {
            renderSlides();
            prevBtn?.addEventListener('click', () => {
                activeIndex = (activeIndex - 1 + slides.length) % slides.length;
                renderSlides();
            });
            nextBtn?.addEventListener('click', () => {
                activeIndex = (activeIndex + 1) % slides.length;
                renderSlides();
            });
        }

        section.querySelectorAll('[data-gallery-open]').forEach((el) => {
            el.addEventListener('click', () => {
                if (!lightbox || !lightboxImg) return;
                lightboxImg.src = el.dataset.galleryOpen || '';
                lightbox.classList.remove('hidden');
            });
        });

        lightbox?.addEventListener('click', () => lightbox.classList.add('hidden'));
    });

    // 4. Amplop Digital (Tombol Salin)
    document.querySelectorAll('[data-block="gift"]').forEach((section) => {
        section.querySelectorAll('[data-copy-value]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const value = btn.dataset.copyValue || '';
                navigator.clipboard?.writeText(value);
                const def = btn.querySelector('[data-copy-default]');
                const done = btn.querySelector('[data-copy-done]');
                def?.classList.add('hidden');
                done?.classList.remove('hidden');
                setTimeout(() => {
                    def?.classList.remove('hidden');
                    done?.classList.add('hidden');
                }, 2000);
            });
        });
    });

    // 5. Musik Latar
    document.querySelectorAll('[data-block="music"]').forEach((wrap) => {
        const audio = wrap.querySelector('audio');
        const btn = wrap.querySelector('[data-music-toggle]');
        const label = wrap.querySelector('[data-music-label]');
        const autoplay = wrap.dataset.autoplay === '1';
        let playing = false;

        const setPlaying = (state) => {
            playing = state;
            btn?.setAttribute('aria-pressed', state ? 'true' : 'false');
            if (label) label.textContent = state ? 'Jeda Musik' : 'Putar Musik';
        };

        const play = () => {
            if (!audio) return;
            audio.play().then(() => setPlaying(true)).catch(() => setPlaying(false));
        };

        const pause = () => {
            if (!audio) return;
            audio.pause();
            setPlaying(false);
        };

        btn?.addEventListener('click', () => (playing ? pause() : play()));
        window.addEventListener('invitation-opened', () => {
            if (autoplay && audio && !playing) play();
        });
    });

    // 6. RSVP
    document.querySelectorAll('[data-block="rsvp"]').forEach((section) => {
        const form = section.querySelector('form');
        const statusSelect = form?.querySelector('[name="status"]');
        const paxGroup = form?.querySelector('[data-pax-group]');
        const errorEl = form?.querySelector('[data-rsvp-error]');
        const feedbackEl = form?.querySelector('[data-rsvp-feedback]');
        const submitBtn = form?.querySelector('button[type="submit"]');
        const endpoint = section.dataset.endpoint || '';
        const mockMode = section.dataset.mock === '1';
        const guestCode = section.dataset.guestCode || '';

        statusSelect?.addEventListener('change', () => {
            paxGroup?.classList.toggle('hidden', statusSelect.value === 'declined');
        });

        form?.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (errorEl) {
                errorEl.textContent = '';
                errorEl.classList.add('hidden');
            }
            if (feedbackEl) {
                feedbackEl.textContent = '';
                feedbackEl.classList.add('hidden');
            }
            if (submitBtn) submitBtn.disabled = true;

            if (mockMode) {
                if (feedbackEl) {
                    feedbackEl.textContent = 'Terima kasih, konfirmasi kehadiran (simulasi pratinjau) tercatat.';
                    feedbackEl.classList.remove('hidden');
                }
                if (submitBtn) submitBtn.disabled = false;
                return;
            }

            const sessionIds = Array.from(form.querySelectorAll('input[name="session_ids[]"]:checked')).map((i) => i.value);
            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        guest_code: guestCode || null,
                        guest_name: form.querySelector('[name="guest_name"]')?.value || '',
                        status: statusSelect?.value || 'attending',
                        pax: Number(form.querySelector('[name="pax"]')?.value || 1),
                        session_ids: sessionIds,
                        note: form.querySelector('[name="note"]')?.value || '',
                    }),
                });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'Gagal mengirim konfirmasi.');
                if (feedbackEl) {
                    feedbackEl.textContent = payload.message || 'Terima kasih, konfirmasi kehadiran Anda telah tersimpan.';
                    feedbackEl.classList.remove('hidden');
                }
            } catch (err) {
                if (errorEl) {
                    errorEl.textContent = err.message || 'Terjadi kesalahan saat mengirim RSVP.';
                    errorEl.classList.remove('hidden');
                }
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    });

    // 7. Buku Tamu (Wishes)
    document.querySelectorAll('[data-block="wishes"]').forEach((section) => {
        const form = section.querySelector('form');
        const listEl = section.querySelector('[data-wishes-list]');
        const errorEl = form?.querySelector('[data-wishes-error]');
        const noticeEl = form?.querySelector('[data-wishes-notice]');
        const submitBtn = form?.querySelector('button[type="submit"]');
        const endpoint = section.dataset.endpoint || '';
        const mockMode = section.dataset.mock === '1';
        const guestCode = section.dataset.guestCode || '';

        form?.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (errorEl) {
                errorEl.textContent = '';
                errorEl.classList.add('hidden');
            }
            if (noticeEl) {
                noticeEl.textContent = '';
                noticeEl.classList.add('hidden');
            }

            const authorInput = form.querySelector('[name="author_name"]');
            const messageInput = form.querySelector('[name="message"]');
            const authorName = authorInput?.value || '';
            const message = messageInput?.value || '';
            if (submitBtn) submitBtn.disabled = true;

            if (mockMode) {
                if (listEl) {
                    const article = document.createElement('article');
                    article.className = 'rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs space-y-1';
                    const head = document.createElement('div');
                    head.className = 'flex items-center justify-between gap-2';
                    const h3 = document.createElement('h3');
                    h3.className = 'text-xs font-bold text-slate-900';
                    h3.textContent = authorName || 'Tamu Undangan';
                    const time = document.createElement('span');
                    time.className = 'text-[11px] text-slate-400';
                    time.textContent = 'Baru saja (Pratinjau)';
                    const body = document.createElement('p');
                    body.className = 'text-xs text-slate-600 leading-relaxed';
                    body.textContent = message;
                    head.append(h3, time);
                    article.append(head, body);
                    listEl.prepend(article);
                }
                if (messageInput) messageInput.value = '';
                if (noticeEl) {
                    noticeEl.textContent = 'Ucapan ditambahkan pada mode pratinjau.';
                    noticeEl.classList.remove('hidden');
                }
                if (submitBtn) submitBtn.disabled = false;
                return;
            }

            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        guest_code: guestCode || null,
                        author_name: authorName,
                        message,
                    }),
                });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'Gagal mengirim ucapan.');
                if (messageInput) messageInput.value = '';
                if (noticeEl) {
                    noticeEl.textContent = payload.message || 'Ucapan Anda telah diterima dan menunggu moderasi.';
                    noticeEl.classList.remove('hidden');
                }
            } catch (err) {
                if (errorEl) {
                    errorEl.textContent = err.message || 'Terjadi kesalahan saat mengirim ucapan.';
                    errorEl.classList.remove('hidden');
                }
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    });
});
