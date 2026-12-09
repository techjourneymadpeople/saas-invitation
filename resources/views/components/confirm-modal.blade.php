<div
    x-data="{
        show: false,
        title: 'Konfirmasi Tindakan',
        message: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
        type: 'danger', // danger, warning, info, success
        confirmText: 'Ya, Lanjutkan',
        cancelText: 'Batal',
        isAlert: false,
        isSubmitting: false,
        callback: null,
        targetForm: null,

        open(options = {}) {
            this.title = options.title || (options.isAlert ? 'Pemberitahuan' : 'Konfirmasi Tindakan');
            this.message = options.message || 'Apakah Anda yakin ingin melanjutkan?';
            this.type = options.type || (options.isAlert ? 'info' : 'danger');
            this.confirmText = options.confirmText || (options.isAlert ? 'Mengerti' : 'Ya, Lanjutkan');
            this.cancelText = options.cancelText || 'Batal';
            this.isAlert = !!options.isAlert;
            this.callback = typeof options.onConfirm === 'function' ? options.onConfirm : null;
            this.targetForm = options.form || null;
            this.isSubmitting = false;
            this.show = true;
        },

        close() {
            if (this.isSubmitting) return;
            this.show = false;
            this.targetForm = null;
            this.callback = null;
        },

        confirm() {
            if (this.isAlert) {
                this.close();
                if (this.callback) this.callback();
                return;
            }

            if (this.callback) {
                this.isSubmitting = true;
                Promise.resolve(this.callback())
                    .then(() => {
                        this.isSubmitting = false;
                        this.show = false;
                    })
                    .catch(() => {
                        this.isSubmitting = false;
                    });
                return;
            }

            if (this.targetForm) {
                this.isSubmitting = true;
                if (typeof this.targetForm === 'string') {
                    const formEl = document.getElementById(this.targetForm);
                    if (formEl) {
                        formEl.dataset.confirmed = 'true';
                        formEl.submit();
                        return;
                    }
                } else if (this.targetForm instanceof HTMLFormElement) {
                    this.targetForm.dataset.confirmed = 'true';
                    this.targetForm.submit();
                    return;
                }
            }

            this.show = false;
        }
    }"
    x-on:open-confirm-dialog.window="open($event.detail)"
    x-on:keydown.escape.window="close()"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0 flex items-center justify-center"
    role="dialog"
    aria-modal="true"
>
    <!-- Backdrop Blur -->
    <div
        x-show="show"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
        @click="close()"
    ></div>

    <!-- Dialog Box -->
    <div
        x-show="show"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        class="relative w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden transform transition-all z-10 p-6 text-center"
    >
        <!-- Icon Badge -->
        <div class="mx-auto flex items-center justify-center w-14 h-14 rounded-2xl mb-4 shadow-xs"
             :class="{
                 'bg-rose-50 text-rose-600 ring-8 ring-rose-50/50': type === 'danger',
                 'bg-amber-50 text-amber-600 ring-8 ring-amber-50/50': type === 'warning',
                 'bg-sky-50 text-[#00B7FF] ring-8 ring-sky-50/50': type === 'info',
                 'bg-emerald-50 text-emerald-600 ring-8 ring-emerald-50/50': type === 'success'
             }">
            <!-- Danger (Trash/Cross) -->
            <template x-if="type === 'danger'">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </template>

            <!-- Warning (Exclamation) -->
            <template x-if="type === 'warning'">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </template>

            <!-- Info (Information) -->
            <template x-if="type === 'info'">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </template>

            <!-- Success (Checkmark) -->
            <template x-if="type === 'success'">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </template>
        </div>

        <!-- Title -->
        <h3 class="text-lg font-bold text-slate-800 tracking-tight" x-text="title"></h3>

        <!-- Message -->
        <p class="text-xs text-slate-500 mt-2 leading-relaxed max-w-sm mx-auto" x-text="message"></p>

        <!-- Actions -->
        <div class="mt-6 flex items-center justify-center gap-3">
            <template x-if="!isAlert">
                <button
                    type="button"
                    @click="close()"
                    :disabled="isSubmitting"
                    class="w-full sm:w-auto px-5 py-2.5 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all cursor-pointer disabled:opacity-50"
                    x-text="cancelText"
                >
                    Batal
                </button>
            </template>

            <button
                type="button"
                @click="confirm()"
                :disabled="isSubmitting"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 text-xs font-semibold text-white rounded-xl shadow-xs hover:shadow-md transition-all cursor-pointer disabled:opacity-50"
                :class="{
                    'bg-linear-to-r from-rose-500 to-rose-600 hover:from-rose-600 hover:to-rose-700': type === 'danger',
                    'bg-linear-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700': type === 'warning',
                    'bg-linear-to-r from-[#00B7FF] to-[#0096D6] hover:from-[#0096D6] hover:to-[#007AB0]': type === 'info',
                    'bg-linear-to-r from-emerald-500 to-emerald-600 hover:from-emerald-600 hover:to-emerald-700': type === 'success'
                }"
            >
                <svg x-show="isSubmitting" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span x-text="confirmText"></span>
            </button>
        </div>
    </div>
</div>

<script>
    /**
     * Global JavaScript helper functions for opening styled Confirmation & Alert Modals.
     * Replaces native window.confirm() and window.alert().
     */
    window.confirmDialog = function (options = {}) {
        return new Promise((resolve) => {
            const detail = {
                title: options.title || 'Konfirmasi Tindakan',
                message: options.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
                type: options.type || 'danger',
                confirmText: options.confirmText || 'Ya, Lanjutkan',
                cancelText: options.cancelText || 'Batal',
                isAlert: false,
                form: options.form || null,
                onConfirm: () => {
                    if (typeof options.onConfirm === 'function') {
                        options.onConfirm();
                    }
                    resolve(true);
                }
            };
            window.dispatchEvent(new CustomEvent('open-confirm-dialog', { detail }));
        });
    };

    window.alertDialog = function (options = {}) {
        return new Promise((resolve) => {
            let detail = {};
            if (typeof options === 'string') {
                detail = { message: options, isAlert: true };
            } else {
                detail = {
                    title: options.title || 'Pemberitahuan',
                    message: options.message || '',
                    type: options.type || 'info',
                    confirmText: options.buttonText || options.confirmText || 'Mengerti',
                    isAlert: true,
                    onConfirm: () => {
                        if (typeof options.onConfirm === 'function') {
                            options.onConfirm();
                        }
                        resolve(true);
                    }
                };
            }
            window.dispatchEvent(new CustomEvent('open-confirm-dialog', { detail }));
        });
    };

    // Auto-intercept forms or buttons that have data-confirm="..." or data-alert="..."
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || !form.hasAttribute('data-confirm')) return;

        // If already confirmed by modal, allow regular submission
        if (form.dataset.confirmed === 'true') {
            form.dataset.confirmed = 'false';
            return;
        }

        e.preventDefault();
        window.confirmDialog({
            title: form.getAttribute('data-confirm-title') || 'Konfirmasi Penghapusan',
            message: form.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
            type: form.getAttribute('data-confirm-type') || 'danger',
            confirmText: form.getAttribute('data-confirm-btn') || 'Ya, Lanjutkan',
            cancelText: form.getAttribute('data-cancel-btn') || 'Batal',
            form: form
        });
    });

    document.addEventListener('click', function (e) {
        const alertBtn = e.target.closest('[data-alert]');
        if (alertBtn) {
            e.preventDefault();
            window.alertDialog({
                title: alertBtn.getAttribute('data-alert-title') || 'Pemberitahuan',
                message: alertBtn.getAttribute('data-alert'),
                type: alertBtn.getAttribute('data-alert-type') || 'info'
            });
            return;
        }

        const confirmBtn = e.target.closest('button[data-confirm]:not([type="submit"]), a[data-confirm]');
        if (confirmBtn) {
            e.preventDefault();
            window.confirmDialog({
                title: confirmBtn.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan',
                message: confirmBtn.getAttribute('data-confirm'),
                type: confirmBtn.getAttribute('data-confirm-type') || 'danger',
                confirmText: confirmBtn.getAttribute('data-confirm-btn') || 'Ya, Lanjutkan',
                onConfirm: () => {
                    if (confirmBtn.tagName === 'A' && confirmBtn.href) {
                        window.location.href = confirmBtn.href;
                    }
                }
            });
        }
    });
</script>
