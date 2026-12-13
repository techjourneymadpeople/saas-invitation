<?php

namespace Tests\Feature;

use App\Services\TemplateSanitizer;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class InvitationInteractiveBlocksTest extends TestCase
{
    public function test_rsvp_and_wishes_components_support_mock_mode_and_p4_3_endpoint_contract(): void
    {
        // Mode tiruan (tanpa invitationSlug)
        $rsvpMock = Blade::render('<x-invitation.rsvp />');
        $this->assertStringContainsString('data-block="rsvp"', $rsvpMock);
        $this->assertStringContainsString('data-mock="1"', $rsvpMock);
        $this->assertStringContainsString('Akad Nikah', $rsvpMock);

        $wishesMock = Blade::render('<x-invitation.wishes />');
        $this->assertStringContainsString('data-block="wishes"', $wishesMock);
        $this->assertStringContainsString('Keluarga Besar Hendra', $wishesMock);

        // Mode terhubung ke endpoint P4.3
        $rsvpLive = Blade::render('<x-invitation.rsvp invitation-slug="rina-budi" guest-code="AbCd1234" />');
        $this->assertStringContainsString('/api/public/invitations/rina-budi/rsvp', $rsvpLive);
        $this->assertStringContainsString('data-mock="0"', $rsvpLive);

        $wishesLive = Blade::render('<x-invitation.wishes invitation-slug="rina-budi" />');
        $this->assertStringContainsString('/api/public/invitations/rina-budi/wishes', $wishesLive);
        $this->assertStringContainsString('data-mock="0"', $wishesLive);
    }

    public function test_gift_map_and_music_components_render_with_alpine_logic_and_mock_data(): void
    {
        // Gift (bank, e-wallet, QRIS + tombol salin)
        $giftHtml = Blade::render('<x-invitation.gift />');
        $this->assertStringContainsString('data-block="gift"', $giftHtml);
        $this->assertStringContainsString('Bank BCA', $giftHtml);
        $this->assertStringContainsString('GoPay / OVO / DANA', $giftHtml);
        $this->assertStringContainsString('QRIS Undangan', $giftHtml);
        $this->assertStringContainsString('data-copy-value=', $giftHtml);

        $giftNoQris = Blade::render('<x-invitation.gift :show-qris="false" />');
        $this->assertStringNotContainsString('QRIS Undangan', $giftNoQris);

        // Map
        $mapHtml = Blade::render('<x-invitation.map venue-name="Balai Kartini" :lat="-6.236" :lng="106.832" :zoom="16" />');
        $this->assertStringContainsString('data-block="map"', $mapHtml);
        $this->assertStringContainsString('Balai Kartini', $mapHtml);
        $this->assertStringContainsString('Buka di Google Maps', $mapHtml);

        // Music
        $musicHtml = Blade::render('<x-invitation.music title="Lagu Romantis" src="/audio/sample.mp3" :autoplay="true" :loop="true" />');
        $this->assertStringContainsString('data-block="music"', $musicHtml);
        $this->assertStringContainsString('Lagu Romantis', $musicHtml);
        $this->assertStringContainsString('data-autoplay="1"', $musicHtml);
        $this->assertStringContainsString('Putar Musik', $musicHtml);
    }

    public function test_sanitizer_preserves_new_interactive_block_attributes(): void
    {
        $sanitizer = app(TemplateSanitizer::class);

        $html = '
            <section data-block="rsvp" data-allow-maybe="1"></section>
            <section data-block="wishes" data-placeholder="Tulis doa..." data-per-page="10"></section>
            <section data-block="gift" data-show-qris="1"></section>
            <section data-block="map" data-zoom="15"></section>
            <section data-block="music" data-autoplay="1" data-loop="1"></section>
        ';

        $clean = $sanitizer->sanitizeHtml($html);

        $this->assertStringContainsString('data-allow-maybe="1"', $clean);
        $this->assertStringContainsString('data-placeholder="Tulis doa..."', $clean);
        $this->assertStringContainsString('data-per-page="10"', $clean);
        $this->assertStringContainsString('data-show-qris="1"', $clean);
        $this->assertStringContainsString('data-zoom="15"', $clean);
        $this->assertStringContainsString('data-autoplay="1"', $clean);
        $this->assertStringContainsString('data-loop="1"', $clean);
    }
}
