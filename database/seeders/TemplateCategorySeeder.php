<?php

namespace Database\Seeders;

use App\Models\TemplateCategory;
use Illuminate\Database\Seeder;

class TemplateCategorySeeder extends Seeder
{
    /**
     * Seed Kategori Utama (Jenis Acara) dan Sub-Kategori (Gaya Desain) template secara idempoten.
     */
    public function run(): void
    {
        $eventCategories = [
            ['slug' => 'wedding', 'name' => 'Pernikahan (Wedding)', 'sort' => 1],
            ['slug' => 'khitan', 'name' => 'Khitanan / Sunatan', 'sort' => 2],
            ['slug' => 'birthday', 'name' => 'Ulang Tahun (Birthday)', 'sort' => 3],
            ['slug' => 'religious-family', 'name' => 'Acara Keagamaan & Keluarga', 'sort' => 4],
            ['slug' => 'corporate-community', 'name' => 'Acara Korporat, Seminar & Komunitas', 'sort' => 5],
            ['slug' => 'engagement-shower', 'name' => 'Tunangan / Lamaran (Engagement) & Bridal/Baby Shower', 'sort' => 6],
        ];

        foreach ($eventCategories as $item) {
            TemplateCategory::updateOrCreate(
                ['group' => TemplateCategory::GROUP_EVENT, 'slug' => $item['slug']],
                ['name' => $item['name'], 'sort' => $item['sort'], 'is_active' => true]
            );
        }

        $designStyles = [
            ['slug' => 'minimalist', 'name' => 'Minimalis / Clean', 'sort' => 1],
            ['slug' => 'floral-rustic', 'name' => 'Floral & Rustic', 'sort' => 2],
            ['slug' => 'luxury', 'name' => 'Luxury / Elegan', 'sort' => 3],
            ['slug' => 'adat-nusantara', 'name' => 'Adat & Nusantara', 'sort' => 4],
            ['slug' => 'islami-syari', 'name' => "Islami / Syar'i", 'sort' => 5],
            ['slug' => 'modern-editorial', 'name' => 'Modern / Editorial', 'sort' => 6],
            ['slug' => 'no-photo', 'name' => 'Tanpa Foto (No-Photo / Typography)', 'sort' => 7],
        ];

        foreach ($designStyles as $item) {
            TemplateCategory::updateOrCreate(
                ['group' => TemplateCategory::GROUP_STYLE, 'slug' => $item['slug']],
                ['name' => $item['name'], 'sort' => $item['sort'], 'is_active' => true]
            );
        }
    }
}
