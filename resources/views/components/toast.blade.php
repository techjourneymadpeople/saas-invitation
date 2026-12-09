<div
    x-data="{
        toasts: [],
        add(type, message, title = null) {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, type, message, title });
            setTimeout(() => this.remove(id), 4500);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        },
        init() {
            @if (session('success'))
                this.add('success', '{{ addslashes(session('success')) }}', 'Berhasil!');
            @endif
            @if (session('error'))
                this.add('error', '{{ addslashes(session('error')) }}', 'Gagal!');
            @endif
            @if (session('warning'))
                this.add('warning', '{{ addslashes(session('warning')) }}', 'Peringatan');
            @endif
            @if (session('status'))
                this.add('info', '{{ addslashes(session('status')) }}', 'Informasi');
            @endif

            window.addEventListener('notify', (e) => {
                const detail = e.detail || {};
                this.add(detail.type || 'info', detail.message || '', detail.title || null);
            });
        }
    }"
    class="fixed top-4 right-4 z-50 flex flex-col gap-2.5 max-w-sm w-full pointer-events-none px-4 sm:px-0"
    x-cloak
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-show="true"
            x-transition:enter="transition ease-out duration-300 transform"
            x-transition:enter-start="opacity-0 translate-y-2 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 scale-90"
            class="pointer-events-auto p-4 rounded-2xl shadow-xl border flex items-start gap-3 bg-white dark:bg-slate-900 transition-all duration-200"
            :class="{
                'border-emerald-500/30 text-emerald-950 dark:text-emerald-100': toast.type === 'success',
                'border-rose-500/30 text-rose-950 dark:text-rose-100': toast.type === 'error',
                'border-amber-500/30 text-amber-950 dark:text-amber-100': toast.type === 'warning',
                'border-[#00B7FF]/30 text-slate-900 dark:text-slate-100': toast.type === 'info',
            }"
        >
            <!-- Icon -->
            <div class="shrink-0 mt-0.5">
                <template x-if="toast.type === 'success'">
                    <span class="w-5 h-5 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </span>
                </template>
                <template x-if="toast.type === 'error'">
                    <span class="w-5 h-5 rounded-full bg-rose-100 dark:bg-rose-950/60 text-rose-600 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </span>
                </template>
                <template x-if="toast.type === 'warning'">
                    <span class="w-5 h-5 rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-600 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01"/></svg>
                    </span>
                </template>
                <template x-if="toast.type === 'info'">
                    <span class="w-5 h-5 rounded-full bg-[#00B7FF]/15 text-[#00B7FF] flex items-center justify-center">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01"/></svg>
                    </span>
                </template>
            </div>

            <div class="grow min-w-0">
                <template x-if="toast.title">
                    <h5 class="text-xs font-bold leading-tight" x-text="toast.title"></h5>
                </template>
                <p class="text-xs text-slate-600 dark:text-slate-300 leading-snug mt-0.5" x-text="toast.message"></p>
            </div>

            <button
                type="button"
                @click="remove(toast.id)"
                class="shrink-0 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-0.5 rounded-lg focus:outline-none"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </template>
</div>
