<?php

namespace Tests\Feature;

use App\Services\TemplateSanitizer;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class InvitationDynamicBlocksTest extends TestCase
{
    public function test_cover_countdown_and_sessions_blade_components_render_with_alpine_logic(): void
    {
        $coverHtml = Blade::render(
            '<x-invitation.cover title="Rina & Budi" subtitle="The Wedding" guest-name="Bapak Andi" cta-label="Buka Undangan" variant="centered" />'
        );

        $this->assertStringContainsString('data-block="cover"', $coverHtml);
        $this->assertStringContainsString('Rina &amp; Budi', $coverHtml);
        $this->assertStringContainsString('Bapak Andi', $coverHtml);
        $this->assertStringContainsString('data-action="open-invitation"', $coverHtml);

        $countdownHtml = Blade::render(
            '<x-invitation.countdown title="Hitung Mundur" target-date="2027-01-01T08:00:00+07:00" variant="cards" />'
        );

        $this->assertStringContainsString('data-block="countdown"', $countdownHtml);
        $this->assertStringContainsString('Hitung Mundur', $countdownHtml);
        $this->assertStringContainsString('data-part="days"', $countdownHtml);

        $sessionsHtml = Blade::render(
            '<x-invitation.sessions title="Jadwal Acara" :sessions="$sessions" :show-map="true" />',
            [
                'sessions' => [
                    [
                        'title' => 'Akad Nikah',
                        'starts_at' => '2027-01-01 08:00',
                        'venue_name' => 'Masjid Agung',
                        'address' => 'Jl. Merdeka 1',
                        'lat' => -6.2,
                        'lng' => 106.8,
                        'livestream_url' => 'https://youtube.com/watch?v=abc',
                    ],
                ],
            ]
        );

        $this->assertStringContainsString('data-block="sessions"', $sessionsHtml);
        $this->assertStringContainsString('Akad Nikah', $sessionsHtml);
        $this->assertStringContainsString('Masjid Agung', $sessionsHtml);
        $this->assertStringContainsString('Lihat Peta', $sessionsHtml);
        $this->assertStringContainsString('Tonton Livestream', $sessionsHtml);
    }

    public function test_gallery_blade_component_supports_masonry_carousel_and_polaroid_layouts(): void
    {
        $images = [
            ['url' => '/images/1.webp', 'caption' => 'Momen 1'],
            ['url' => '/images/2.webp', 'caption' => 'Momen 2'],
        ];

        $masonry = Blade::render('<x-invitation.gallery layout="masonry" :images="$images" />', compact('images'));
        $this->assertStringContainsString('data-layout="masonry"', $masonry);
        $this->assertStringContainsString('columns-2', $masonry);

        $carousel = Blade::render('<x-invitation.gallery layout="carousel" :images="$images" />', compact('images'));
        $this->assertStringContainsString('data-layout="carousel"', $carousel);
        $this->assertStringContainsString('data-gallery-next', $carousel);

        $polaroid = Blade::render('<x-invitation.gallery layout="polaroid" :images="$images" />', compact('images'));
        $this->assertStringContainsString('data-layout="polaroid"', $polaroid);
        $this->assertStringContainsString('Momen 1', $polaroid);
    }

    public function test_sanitizer_preserves_custom_component_data_attributes_and_flow_styles(): void
    {
        $sanitizer = app(TemplateSanitizer::class);

        $html = '
            <section data-block="cover" data-variant="centered" data-title="{{couple.names}}" data-cta="Buka" style="display: flex; flex-direction: column; padding: 24px 16px;">
                <h1>{{couple.names}}</h1>
            </section>
            <section data-block="gallery" data-layout="polaroid" data-columns="3" style="display: flex; flex-direction: column;">
                <p>Galeri</p>
            </section>
        ';

        $clean = $sanitizer->sanitizeHtml($html);

        $this->assertStringContainsString('data-block="cover"', $clean);
        $this->assertStringContainsString('data-variant="centered"', $clean);
        $this->assertStringContainsString('data-block="gallery"', $clean);
        $this->assertStringContainsString('data-layout="polaroid"', $clean);
        $this->assertStringContainsString('data-columns="3"', $clean);
        $this->assertStringContainsString('display: flex', $clean);
    }
}
