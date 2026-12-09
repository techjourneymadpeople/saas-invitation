@php
    $user = auth()->user();
    $unreadCount = $user ? $user->unreadNotifications()->count() : 0;
    $recentNotifications = $user ? $user->notifications()->latest()->take(6)->get() : collect();
@endphp

<div
    class="relative inline-block text-left"
    x-data="{
        open: false,
        unreadCount: {{ $unreadCount }},
        markAllRead() {
            fetch('{{ route('admin.notifications.mark-all-read') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                this.unreadCount = 0;
                // update unread dots visually
                this.$el.querySelectorAll('.notification-dot').forEach(el => el.remove());
                this.$el.querySelectorAll('.notification-unread-bg').forEach(el => {
                    el.classList.remove('bg-sky-50/60');
                });
            })
            .catch(err => console.error(err));
        }
    }"
    @click.outside="open = false"
    @close.stop="open = false"
>
    <!-- Bell Trigger Button -->
    <button
        type="button"
        @click="open = !open"
        class="relative p-2 rounded-xl text-slate-500 hover:text-slate-700 hover:bg-slate-100 focus:outline-none transition-colors cursor-pointer"
        title="Pusat Notifikasi"
        aria-label="Pusat Notifikasi"
    >
        <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>

        <!-- Unread Badge -->
        <template x-if="unreadCount > 0">
            <span class="absolute top-1.5 right-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#FF8383] px-1 text-[10px] font-bold text-white ring-2 ring-white">
                <span x-text="unreadCount > 99 ? '99+' : unreadCount"></span>
            </span>
        </template>
    </button>

    <!-- Dropdown Menu -->
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        class="absolute right-0 z-50 mt-2 w-80 sm:w-96 rounded-2xl bg-white shadow-xl border border-slate-200/80 overflow-hidden origin-top-right"
        style="display: none;"
    >
        <!-- Header -->
        <div class="px-4 py-3 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Notifikasi</h3>
                <template x-if="unreadCount > 0">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#00B7FF]/15 text-[#0096D6]" x-text="unreadCount + ' Baru'"></span>
                </template>
            </div>
            <template x-if="unreadCount > 0">
                <button
                    type="button"
                    @click="markAllRead()"
                    class="text-[11px] font-semibold text-[#00B7FF] hover:text-[#0096D6] transition-colors cursor-pointer"
                >
                    Tandai Dibaca
                </button>
            </template>
        </div>

        <!-- Notification List -->
        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
            @forelse($recentNotifications as $notification)
                @php
                    $isUnread = is_null($notification->read_at);
                    $type = $notification->data['type'] ?? 'info';
                    $title = $notification->data['title'] ?? 'Notifikasi Baru';
                    $message = $notification->data['message'] ?? '';
                    $actionUrl = $notification->data['action_url'] ?? null;
                    
                    $colorClasses = match($type) {
                        'success' => 'bg-emerald-50 text-emerald-600 border-emerald-200',
                        'warning' => 'bg-amber-50 text-amber-600 border-amber-200',
                        'danger' => 'bg-rose-50 text-rose-600 border-rose-200',
                        default => 'bg-sky-50 text-[#00B7FF] border-sky-200',
                    };
                @endphp

                <form
                    method="POST"
                    action="{{ route('admin.notifications.read', $notification->id) }}"
                    class="block"
                >
                    @csrf
                    <button
                        type="submit"
                        class="w-full text-left p-3.5 flex items-start gap-3 hover:bg-slate-50 transition-colors {{ $isUnread ? 'bg-sky-50/50 notification-unread-bg' : '' }}"
                    >
                        <!-- Type Icon -->
                        <div class="w-8 h-8 rounded-xl shrink-0 flex items-center justify-center border {{ $colorClasses }}">
                            @if($type === 'success')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            @elseif($type === 'warning')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            @elseif($type === 'danger')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            @else
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            @endif
                        </div>

                        <!-- Content -->
                        <div class="grow min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="text-xs font-bold text-slate-800 truncate">{{ $title }}</h4>
                                @if($isUnread)
                                    <span class="w-2 h-2 rounded-full bg-[#00B7FF] shrink-0 notification-dot"></span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 line-clamp-2 mt-0.5 leading-relaxed">{{ $message }}</p>
                            <span class="text-[10px] text-slate-400 mt-1 block">
                                {{ $notification->created_at->diffForHumans() }}
                            </span>
                        </div>
                    </button>
                </form>
            @empty
                <div class="p-8 text-center">
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                        </svg>
                    </div>
                    <p class="text-xs font-semibold text-slate-700">Belum Ada Notifikasi</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Semua pemberitahuan sistem akan tampil di sini.</p>
                </div>
            @endforelse
        </div>

        <!-- Footer -->
        <div class="p-2.5 bg-slate-50 border-t border-slate-100 text-center">
            <a
                href="{{ route('admin.notifications.index') }}"
                class="inline-flex items-center gap-1.5 text-xs font-bold text-[#00B7FF] hover:text-[#0096D6] transition-colors py-1 px-3 rounded-xl hover:bg-white"
            >
                <span>Buka Pusat Notifikasi</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
    </div>
</div>
