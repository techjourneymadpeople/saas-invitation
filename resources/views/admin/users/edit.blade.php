<x-layouts.admin title="Ubah Pengguna">
    <!-- Page Header -->
    <x-page-header
        title="Ubah Data Pengguna"
        description="Perbarui informasi akun, hak akses peran, atau atur ulang kata sandi pengguna."
    >
        <x-slot:actions>
            <x-button
                variant="secondary"
                size="sm"
                :href="route('admin.users.index')"
            >
                &larr; Kembali ke Daftar
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="max-w-3xl">
        <x-card title="Informasi Akun: {{ $user->name }}">
            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <!-- Name -->
                <x-input
                    label="Nama Lengkap"
                    name="name"
                    type="text"
                    placeholder="Contoh: John Doe"
                    :value="old('name', $user->name)"
                    :required="true"
                    autocomplete="name"
                >
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </x-slot:icon>
                </x-input>

                <!-- Email -->
                <x-input
                    label="Alamat Email"
                    name="email"
                    type="email"
                    placeholder="nama@perusahaan.com"
                    :value="old('email', $user->email)"
                    :required="true"
                    autocomplete="email"
                >
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/>
                        </svg>
                    </x-slot:icon>
                </x-input>

                <!-- Role Selection -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Peran (Role) <span class="text-[#FF8383]">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @php
                            $currentRole = old('role', $user->roles->first()?->name);
                        @endphp
                        @foreach ($roles as $role)
                            <label class="relative flex items-center p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 hover:bg-slate-50 dark:hover:bg-slate-800/80 cursor-pointer transition-colors has-[:checked]:border-[#00B7FF] has-[:checked]:ring-1 has-[:checked]:ring-[#00B7FF]/30">
                                <input
                                    type="radio"
                                    name="role"
                                    value="{{ $role->name }}"
                                    {{ $currentRole === $role->name ? 'checked' : '' }}
                                    class="text-[#00B7FF] focus:ring-[#00B7FF]/30 border-slate-300 bg-white dark:bg-slate-800"
                                >
                                <div class="ml-3">
                                    <span class="block text-sm font-bold text-slate-900 dark:text-white capitalize">
                                        {{ str_replace('-', ' ', $role->name) }}
                                    </span>
                                    <span class="block text-[11px] text-slate-400">
                                        @if ($role->name === 'super-admin')
                                            Akses penuh tanpa batas ke seluruh sistem
                                        @elseif ($role->name === 'admin')
                                            Akses manajerial operasional dan data pengguna
                                        @else
                                            Akses standar pengguna aplikasi
                                        @endif
                                    </span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @if (isset($errors) && $errors->has('role'))
                        <p class="text-xs text-[#FF8383] mt-1.5 font-medium">{{ $errors->first('role') }}</p>
                    @endif
                </div>

                <!-- Password Notice & Optional Fields -->
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800">
                    <div class="mb-3">
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider block">
                            Ubah Kata Sandi (Opsional)
                        </span>
                        <p class="text-xs text-slate-400 mt-0.5">
                            Biarkan kolom kata sandi kosong jika Anda tidak bermaksud mengganti kata sandi pengguna ini.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input
                            label="Kata Sandi Baru"
                            name="password"
                            type="password"
                            placeholder="Minimal 8 karakter"
                            autocomplete="new-password"
                        >
                            <x-slot:icon>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                            </x-slot:icon>
                        </x-input>

                        <x-input
                            label="Konfirmasi Kata Sandi Baru"
                            name="password_confirmation"
                            type="password"
                            placeholder="Ulangi kata sandi baru"
                            autocomplete="new-password"
                        >
                            <x-slot:icon>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                            </x-slot:icon>
                        </x-input>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <x-button
                        type="button"
                        variant="secondary"
                        size="md"
                        :href="route('admin.users.index')"
                    >
                        Batal
                    </x-button>

                    <x-button
                        type="submit"
                        variant="gradient"
                        size="md"
                        class="font-bold shadow-md shadow-[#00B7FF]/20"
                    >
                        Simpan Perubahan &rarr;
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.admin>
