<x-layouts.marketing
    :title="'Hubungi Kami & Konsultasi — ' . config('app.name')"
    description="Konsultasi kebutuhan Wedding Organizer, Reseller White-Label, atau Institusi bersama tim kami."
    :headerMenus="$headerMenus"
    :footerMenus="$footerMenus"
>
    <section class="mx-auto max-w-2xl px-4 py-14 space-y-6">
        <div class="text-center space-y-2">
            <h1 class="text-3xl font-extrabold text-slate-900">Hubungi &amp; Konsultasi</h1>
            <p class="text-sm text-slate-600">Tertarik paket WO, Reseller White-Label, atau lisensi Institusi? Kirimkan pesan Anda.</p>
        </div>

        <form method="POST" action="{{ route('marketing.contact.store') }}" class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4">
            @csrf

            {{-- Honeypot anti-spam --}}
            <div class="hidden" aria-hidden="true">
                <input type="text" name="website" value="" tabindex="-1" autocomplete="off">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input label="Nama Lengkap" name="name" :value="old('name')" :required="true" />
                <x-input label="Email" name="email" type="email" :value="old('email')" :required="true" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input label="Nomor WhatsApp / Telepon" name="phone" :value="old('phone')" />
                <x-input label="Nama Usaha / Institusi (Opsional)" name="company" :value="old('company')" />
            </div>

            <x-select
                label="Kebutuhan / Segmen"
                name="subject"
                :options="[
                    'Konsultasi Wedding Organizer (WO)' => 'Wedding Organizer (WO)',
                    'Kemitraan Reseller White-Label' => 'Reseller White-Label',
                    'Lisensi Institusi / Pemerintah' => 'Institusi / Pemerintah',
                    'Pertanyaan Umum & Paket' => 'Pertanyaan Umum & Paket',
                ]"
                :selected="old('subject', 'Pertanyaan Umum & Paket')"
                :required="true"
            />

            <x-form.textarea label="Pesan" name="message" :value="old('message')" rows="4" :required="true" />

            <x-button type="submit" variant="gradient" class="w-full justify-center">
                Kirim Pesan Konsultasi
            </x-button>
        </form>
    </section>
</x-layouts.marketing>
