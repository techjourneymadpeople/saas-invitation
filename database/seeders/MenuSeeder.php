<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clean existing menus
        Menu::query()->delete();

        // ==========================================
        // 1. MENU UTAMA
        // ==========================================
        Menu::create([
            'section' => 'Menu Utama',
            'title' => 'Dashboard',
            'route' => 'admin.dashboard',
            'url' => '/admin/dashboard',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>',
            'permission' => 'dashboard-access',
            'order' => 1,
            'is_active' => true,
        ]);

        Menu::create([
            'section' => 'Menu Utama',
            'title' => 'Laporan Leads',
            'route' => 'admin.leads.index',
            'url' => '/admin/leads',
            'badge' => 'Prospek',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
            'permission' => 'lead-access',
            'order' => 3,
            'is_active' => true,
        ]);

        Menu::create([
            'section' => 'Menu Utama',
            'title' => 'Laporan Visitor',
            'route' => 'admin.visitors.index',
            'url' => '/admin/visitors',
            'badge' => 'GA4',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>',
            'permission' => 'visitor-access',
            'order' => 4,
            'is_active' => true,
        ]);

        // ==========================================
        // 2. PENGGUNA DAN HAK AKSES
        // ==========================================
        Menu::create([
            'section' => 'Pengguna dan Hak Akses',
            'title' => 'Daftar Pengguna',
            'route' => 'admin.users.index',
            'url' => '/admin/users',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>',
            'permission' => 'user-access',
            'order' => 1,
            'is_active' => true,
        ]);

        Menu::create([
            'section' => 'Pengguna dan Hak Akses',
            'title' => 'Roles & Permissions',
            'route' => 'admin.roles.index',
            'url' => '/admin/roles',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>',
            'permission' => 'role-access',
            'order' => 2,
            'is_active' => true,
        ]);

        // ==========================================
        // 3. MANAJEMEN KONTEN
        // ==========================================
        $blogMenu = Menu::create([
            'section' => 'Manajemen Konten',
            'title' => 'Artikel & Berita',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>',
            'permission' => null,
            'order' => 1,
            'is_active' => true,
        ]);

        Menu::create([
            'parent_id' => $blogMenu->id,
            'title' => 'Daftar Artikel',
            'route' => 'admin.articles.index',
            'url' => '/admin/articles',
            'permission' => 'article-access',
            'order' => 1,
            'is_active' => true,
        ]);

        Menu::create([
            'parent_id' => $blogMenu->id,
            'title' => 'Kategori Artikel',
            'route' => 'admin.categories.index',
            'url' => '/admin/categories',
            'permission' => 'category-access',
            'order' => 2,
            'is_active' => true,
        ]);

        Menu::create([
            'section' => 'Manajemen Konten',
            'title' => 'Media Library',
            'route' => 'admin.media.index',
            'url' => '/admin/media',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>',
            'permission' => 'media-access',
            'order' => 3,
            'is_active' => true,
        ]);

        Menu::create([
            'section' => 'Manajemen Konten',
            'title' => 'Template Undangan',
            'route' => 'admin.templates.index',
            'url' => '/admin/templates',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>',
            'permission' => 'template-access',
            'order' => 2,
            'is_active' => true,
        ]);

        // ==========================================
        // 3b. BILLING & SAAS
        // ==========================================
        Menu::create([
            'section' => 'Billing & SaaS',
            'title' => 'Manajemen Tenant',
            'route' => 'admin.tenants.index',
            'url' => '/admin/tenants',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>',
            'role' => 'admin',
            'order' => 1,
            'is_active' => true,
        ]);

        Menu::create([
            'section' => 'Billing & SaaS',
            'title' => 'Kelola Paket',
            'route' => 'admin.plans.index',
            'url' => '/admin/plans',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>',
            'role' => 'admin',
            'order' => 2,
            'is_active' => true,
        ]);

        Menu::create([
            'section' => 'Billing & SaaS',
            'title' => 'Pesanan & Pembayaran',
            'route' => 'admin.orders.index',
            'url' => '/admin/orders',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>',
            'role' => 'admin',
            'order' => 3,
            'is_active' => true,
        ]);

        Menu::create([
            'section' => 'Billing & SaaS',
            'title' => 'Kode Promo',
            'route' => 'admin.promos.index',
            'url' => '/admin/promos',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>',
            'role' => 'admin',
            'order' => 4,
            'is_active' => true,
        ]);

        // ==========================================
        // 4. KONFIGURASI SISTEM
        // ==========================================
        Menu::create([
            'section' => 'Konfigurasi Sistem',
            'title' => 'Pengaturan Web',
            'route' => 'admin.settings.index',
            'url' => '/admin/settings',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
            'permission' => 'setting-access',
            'order' => 1,
            'is_active' => true,
        ]);

        Menu::create([
            'section' => 'Konfigurasi Sistem',
            'title' => 'Manajemen Menu',
            'route' => 'admin.menus.index',
            'url' => '/admin/menus',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>',
            'permission' => 'menu-access',
            'order' => 2,
            'is_active' => true,
        ]);

        Menu::create([
            'section' => 'Konfigurasi Sistem',
            'title' => 'Backup Database',
            'route' => 'admin.backups.index',
            'url' => '/admin/backups',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>',
            'permission' => 'backup-access',
            'order' => 3,
            'is_active' => true,
        ]);

        Menu::create([
            'section' => 'Konfigurasi Sistem',
            'title' => 'Audit Activity Log',
            'route' => 'admin.activity-logs.index',
            'url' => '/admin/activity-logs',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>',
            'permission' => 'activity-log-access',
            'order' => 4,
            'is_active' => true,
        ]);

        Menu::create([
            'section' => 'Konfigurasi Sistem',
            'title' => 'AI Providers',
            'route' => 'admin.ai-providers.index',
            'url' => '/admin/ai-providers',
            'icon' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>',
            'role' => 'super-admin',
            'order' => 5,
            'is_active' => true,
        ]);

        // ==========================================
        // 5. NAVIGASI & FOOTER MARKETING PUBLIK
        // ==========================================
        $marketingLinks = [
            ['title' => 'Beranda', 'route' => 'home', 'url' => '/', 'order' => 1],
            ['title' => 'Fitur', 'route' => 'marketing.features', 'url' => '/fitur', 'order' => 2],
            ['title' => 'Harga', 'route' => 'marketing.pricing', 'url' => '/harga', 'order' => 3],
            ['title' => 'Template', 'route' => 'marketing.templates', 'url' => '/template', 'order' => 4],
            ['title' => 'Blog', 'route' => 'marketing.blog', 'url' => '/blog', 'order' => 5],
            ['title' => 'Kontak', 'route' => 'marketing.contact', 'url' => '/kontak', 'order' => 6],
        ];

        foreach ($marketingLinks as $link) {
            Menu::create([
                'section' => 'marketing_header',
                'title' => $link['title'],
                'route' => $link['route'],
                'url' => $link['url'],
                'order' => $link['order'],
                'is_active' => true,
            ]);

            Menu::create([
                'section' => 'marketing_footer',
                'title' => $link['title'],
                'route' => $link['route'],
                'url' => $link['url'],
                'order' => $link['order'],
                'is_active' => true,
            ]);
        }
    }
}
