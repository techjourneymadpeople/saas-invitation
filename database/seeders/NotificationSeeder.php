<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\User;
use App\Notifications\NewLeadNotification;
use App\Notifications\SystemNotification;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();

        if ($users->isEmpty()) {
            return;
        }

        $lead = Lead::first();

        foreach ($users as $user) {
            // Delete previous test notifications to prevent duplicate bloat
            $user->notifications()->delete();

            // 1. New Lead Notification (Unread)
            if ($lead) {
                $user->notify(new NewLeadNotification($lead));
            } else {
                $user->notify(new SystemNotification(
                    'Prospek Baru Diterima!',
                    'Prospek baru diterima dari Budi Pratama (PT Inovasi Digital) mengenai Permintaan Penawaran Sistem Admin Panel.',
                    'success',
                    route('admin.leads.index'),
                    'Lihat Prospek',
                    'lead'
                ));
            }

            // 2. Backup Database Notification (Unread)
            $user->notify(new SystemNotification(
                'Pencadangan Database Berhasil',
                'Proses pencadangan otomatis database dan aset lokal telah selesai dibuat dan disimpan ke media penyimpanan dengan aman.',
                'info',
                route('admin.backups.index'),
                'Buka Riwayat Backup',
                'backup'
            ));

            // 3. System Update Notification (Unread)
            $user->notify(new SystemNotification(
                'Konfigurasi Identitas Bisnis Diperbarui',
                'Visual branding, logo aplikasi, dan informasi perusahaan berhasil diselaraskan ke seluruh antarmuka admin panel.',
                'success',
                route('admin.settings.index'),
                'Lihat Pengaturan',
                'setting'
            ));

            // 4. Security / Warning Notification (Read)
            $user->notify(new SystemNotification(
                'Peringatan Pemeliharaan Berkala',
                'Dianjurkan untuk melakukan pembersihan cache aplikasi dan verifikasi permission secara berkala.',
                'warning',
                route('admin.settings.index'),
                'Periksa Sistem',
                'shield'
            ));

            // Mark the 4th notification as read for testing
            $lastNotification = $user->notifications()->latest()->first();
            if ($lastNotification) {
                $lastNotification->markAsRead();
            }
        }
    }
}
