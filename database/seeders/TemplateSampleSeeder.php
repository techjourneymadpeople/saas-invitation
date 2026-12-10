<?php

namespace Database\Seeders;

use App\Enums\TemplateStatus;
use App\Models\Template;
use App\Services\TemplateSanitizer;
use App\Services\TemplateTokenService;
use Illuminate\Database\Seeder;

class TemplateSampleSeeder extends Seeder
{
    public function run(): void
    {
        $sanitizer = app(TemplateSanitizer::class);
        $tokenService = app(TemplateTokenService::class);

        foreach ($this->sampleTemplates() as $sample) {
            $cleanHtml = $sanitizer->sanitizeHtml($sample['html']);
            $cleanCss = $sanitizer->sanitizeCss($sample['css']);
            $fields = $tokenService->extractFields($cleanHtml, $sample['project_data']);

            $template = Template::updateOrCreate(
                ['slug' => $sample['slug']],
                [
                    'name' => $sample['name'],
                    'category' => $sample['category'],
                    'is_premium' => $sample['is_premium'],
                    'status' => TemplateStatus::Published,
                ]
            );

            $version = $template->versions()->updateOrCreate(
                ['version' => 1],
                [
                    'project_data' => $sample['project_data'],
                    'html' => $cleanHtml,
                    'css' => $cleanCss,
                    'fields' => $fields,
                    'published_at' => now(),
                ]
            );

            $template->forceFill(['current_version_id' => $version->id])->save();
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function sampleTemplates(): array
    {
        return [
            [
                'name' => 'Klasik Emas Nusantara',
                'slug' => 'klasik-emas',
                'category' => 'wedding',
                'is_premium' => false,
                'html' => $this->buildTemplateHtml('centered', 'cards', 'polaroid', '#faf7f2', '#926c15'),
                'css' => 'section { width: 100%; max-width: 100%; box-sizing: border-box; }',
                'project_data' => [
                    'pages' => [
                        ['component' => $this->buildTemplateHtml('centered', 'cards', 'polaroid', '#faf7f2', '#926c15')],
                    ],
                ],
            ],
            [
                'name' => 'Modern Minimalis Monokrom',
                'slug' => 'modern-minimalis',
                'category' => 'wedding',
                'is_premium' => false,
                'html' => $this->buildTemplateHtml('split', 'inline', 'masonry', '#ffffff', '#0f172a'),
                'css' => 'section { width: 100%; max-width: 100%; box-sizing: border-box; }',
                'project_data' => [
                    'pages' => [
                        ['component' => $this->buildTemplateHtml('split', 'inline', 'masonry', '#ffffff', '#0f172a')],
                    ],
                ],
            ],
            [
                'name' => 'Islami Zamrud',
                'slug' => 'islami-zamrud',
                'category' => 'wedding',
                'is_premium' => true,
                'html' => $this->buildTemplateHtml('full-bleed', 'cards', 'carousel', '#f0fdf4', '#065f46'),
                'css' => 'section { width: 100%; max-width: 100%; box-sizing: border-box; }',
                'project_data' => [
                    'pages' => [
                        ['component' => $this->buildTemplateHtml('full-bleed', 'cards', 'carousel', '#f0fdf4', '#065f46')],
                    ],
                ],
            ],
        ];
    }

    protected function buildTemplateHtml(
        string $coverVariant,
        string $countdownVariant,
        string $galleryLayout,
        string $bgColor,
        string $accentColor,
    ): string {
        return <<<HTML
<div style="display: flex; flex-direction: column; width: 100%; background-color: {$bgColor}; color: {$accentColor};">
    <section data-block="cover" data-variant="{$coverVariant}" data-title="{{couple.names}}" data-subtitle="{{event.title}}" data-cta="Buka Undangan" style="display: flex; flex-direction: column; gap: 12px; padding: 32px 16px; text-align: center;">
        <p>{{event.title}}</p>
        <h1>{{couple.names}}</h1>
        <p>Kepada Yth. {{guest.name}}</p>
    </section>

    <section style="display: flex; flex-direction: column; gap: 10px; padding: 24px 16px; text-align: center;">
        <img src="{{couple.photo}}" alt="{{couple.names}}" width="320" height="320" loading="lazy" style="width: 100%; max-width: 320px; margin: 0 auto; border-radius: 16px; object-fit: cover;">
        <p>{{couple.bride}} &amp; {{couple.groom}}</p>
        <p>{{invitation.greeting}}</p>
        <p>{{invitation.story}}</p>
    </section>

    <section data-block="countdown" data-title="Menuju Hari Bahagia" data-target="{{event.starts_at}}" data-variant="{$countdownVariant}" style="display: flex; flex-direction: column; gap: 12px; padding: 24px 16px;"></section>

    <section data-block="sessions" data-title="Rangkaian Acara" data-variant="cards" data-show-map="1" style="display: flex; flex-direction: column; gap: 12px; padding: 24px 16px;"></section>

    <section data-block="gallery" data-title="Galeri Momen" data-layout="{$galleryLayout}" data-columns="2" style="display: flex; flex-direction: column; gap: 12px; padding: 24px 16px;"></section>

    <section data-block="map" data-title="{{event.location}}" data-zoom="15" style="display: flex; flex-direction: column; gap: 12px; padding: 24px 16px;">
        <a href="{{event.map_url}}">Buka Peta</a>
    </section>

    <section data-block="rsvp" data-title="Konfirmasi Kehadiran" data-subtitle="Mohon konfirmasi kehadiran Anda." data-allow-maybe="1" style="display: flex; flex-direction: column; gap: 12px; padding: 24px 16px;"></section>

    <section data-block="wishes" data-title="Ucapan &amp; Doa" data-placeholder="Tulis doa terbaik Anda..." data-per-page="10" style="display: flex; flex-direction: column; gap: 12px; padding: 24px 16px;"></section>

    <section data-block="gift" data-title="Amplop Digital" data-subtitle="Terima kasih atas doa dan tanda kasih Anda." data-show-qris="1" style="display: flex; flex-direction: column; gap: 12px; padding: 24px 16px;"></section>

    <section data-block="music" data-title="Musik Latar" data-autoplay="1" data-loop="1" style="display: flex; flex-direction: column; gap: 8px; padding: 16px;"></section>
</div>
HTML;
    }
}
