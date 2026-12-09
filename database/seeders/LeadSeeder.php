<?php

namespace Database\Seeders;

use App\Models\Lead;
use Illuminate\Database\Seeder;

class LeadSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Lead::query()->delete();

        $leads = [
            [
                'name' => 'Budi Pratama',
                'email' => 'budi.pratama@megatech.co.id',
                'phone' => '+62 812-9876-5432',
                'company' => 'PT Mega Solusi Teknologi',
                'subject' => 'Pengembangan Sistem ERP Perusahaan',
                'message' => 'Halo tim, kami membutuhkan penawaran harga untuk pembuatan sistem ERP pergudangan dan manajemen inventaris berbasis web.',
                'source' => 'Website Contact',
                'status' => 'new',
                'notes' => 'Masuk melalui formulir kontak landing page.',
                'created_at' => now()->subHours(2),
            ],
            [
                'name' => 'Siti Nurhaliza',
                'email' => 'siti@nusantarainvest.com',
                'phone' => '+62 856-1122-3344',
                'company' => 'CV Nusantara Investama',
                'subject' => 'Konsultasi Pembuatan Aplikasi Web Admin',
                'message' => 'Kami tertarik dengan template Admin Panel Laravel ini dan ingin custom fitur multi-branch accounting.',
                'source' => 'Landing Page',
                'status' => 'contacted',
                'notes' => 'Sudah dikirimkan email balasan perkenalan oleh tim marketing.',
                'created_at' => now()->subHours(6),
            ],
            [
                'name' => 'Hendro Wijaya',
                'email' => 'hendro.w@globallogistics.id',
                'phone' => '+62 813-8899-7766',
                'company' => 'PT Global Logistics Express',
                'subject' => 'Integrasi API Tracking & Notifikasi WhatsApp',
                'message' => 'Apakah sistem ini bisa dihubungkan ke gateway WhatsApp resmi dan Cloudflare R2 untuk penyimpanan berkas pengiriman?',
                'source' => 'WhatsApp Link',
                'status' => 'in_progress',
                'notes' => 'Sedang menyusun dokumen spesifikasi teknis dan RAB proposal.',
                'created_at' => now()->subDays(1),
            ],
            [
                'name' => 'Rina Andriani',
                'email' => 'rina@karyamandiri.org',
                'phone' => '+62 818-4455-6677',
                'company' => 'Yayasan Karya Mandiri',
                'subject' => 'Website Donasi & Dashboard Transparansi',
                'message' => 'Kami memerlukan portal donasi publik dengan panel admin untuk memantau mutasi keuangan harian.',
                'source' => 'Referral',
                'status' => 'qualified',
                'notes' => 'Klien telah mengonfirmasi anggaran dan jadwal kick-off.',
                'created_at' => now()->subDays(2),
            ],
            [
                'name' => 'Aditya Santoso',
                'email' => 'aditya@digitalnusantara.id',
                'phone' => '+62 821-3344-5566',
                'company' => 'PT Digital Niaga Nusantara',
                'subject' => 'Lisensi Enterprise Admin Panel Laravel',
                'message' => 'Kami ingin membeli lisensi enterprise dengan paket instalasi server dan pelatihan tim internal.',
                'source' => 'Website Contact',
                'status' => 'converted',
                'notes' => 'Pembayaran lunas. Proyek sudah dalam tahap onboarding.',
                'created_at' => now()->subDays(3),
            ],
            [
                'name' => 'Denny Kurniawan',
                'email' => 'denny.kurnia@spammail.com',
                'phone' => '+62 899-0000-1111',
                'company' => 'Freelancer',
                'subject' => 'Tawaran Backlink & Promosi Spam',
                'message' => 'Tawaran promosi traffic instan murah.',
                'source' => 'Website Contact',
                'status' => 'rejected',
                'notes' => 'Pesan spam otomatis dari bot, ditandai sebagai ditolak.',
                'created_at' => now()->subDays(5),
            ],
        ];

        foreach ($leads as $lead) {
            Lead::create($lead);
        }
    }
}
