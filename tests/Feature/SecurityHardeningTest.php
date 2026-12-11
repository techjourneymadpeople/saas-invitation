<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\LeadController;
use App\Services\MediaService;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use CreatesTenantUsers;

    /**
     * Test that MediaService sanitizes malicious SVG payloads (XSS and XXE).
     */
    public function test_svg_sanitizer_removes_scripts_and_xxe_entities(): void
    {
        $mediaService = new MediaService;

        $maliciousSvg = <<<'SVG'
<?xml version="1.0" standalone="no"?>
<!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd" [
<!ENTITY xxe SYSTEM "file:///etc/passwd">
]>
<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg" onload="alert('XSS')">
    <script>alert(document.cookie);</script>
    <circle cx="50" cy="50" r="40" stroke="green" stroke-width="4" fill="yellow" onclick="evil()" />
    <text>&xxe;</text>
</svg>
SVG;

        $reflection = new \ReflectionClass(MediaService::class);
        $method = $reflection->getMethod('sanitizeSvg');
        $method->setAccessible(true);

        $sanitized = $method->invoke($mediaService, $maliciousSvg);

        // Assert script tags are removed
        $this->assertStringNotContainsString('<script', $sanitized);
        $this->assertStringNotContainsString('alert(document.cookie)', $sanitized);

        // Assert event handlers are removed
        $this->assertStringNotContainsString('onload=', $sanitized);
        $this->assertStringNotContainsString('onclick=', $sanitized);

        // Assert DOCTYPE / ENTITY (XXE) is removed
        $this->assertStringNotContainsString('<!DOCTYPE', $sanitized);
        $this->assertStringNotContainsString('<!ENTITY', $sanitized);

        // Assert valid SVG circle remains
        $this->assertStringContainsString('<circle', $sanitized);
    }

    /**
     * Test that Lead CSV export escapes dangerous formula prefix characters.
     */
    public function test_csv_injection_cell_escaping(): void
    {
        $reflection = new \ReflectionClass(LeadController::class);
        $method = $reflection->getMethod('escapeCsvCell');
        $method->setAccessible(true);

        $controller = new LeadController;

        // Formula characters =, +, -, @, tab, newline
        $this->assertEquals("'=SUM(1+1)", $method->invoke($controller, '=SUM(1+1)'));
        $this->assertEquals("'+1234567890", $method->invoke($controller, '+1234567890'));
        $this->assertEquals("'-calc.exe", $method->invoke($controller, '-calc.exe'));
        $this->assertEquals("'@cmd|' /C calc'!A0", $method->invoke($controller, "@cmd|' /C calc'!A0"));

        // Regular safe text should not be modified
        $this->assertEquals('John Doe', $method->invoke($controller, 'John Doe'));
        $this->assertEquals('user@example.com', $method->invoke($controller, 'user@example.com'));
    }

    public function test_svg_sanitizer_blocks_obfuscated_uris_animate_and_unsafe_styles(): void
    {
        $mediaService = new MediaService;

        $svg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">
    <animate onbegin="alert(1)" />
    <a xlink:href="&#x6a;avascript:alert(1)">Click</a>
    <use href="data:image/svg+xml;base64,PHNjcmlwdD4=" />
    <rect width="10" height="10" style="width:expression(alert(1))" />
    <foreignObject><div>xss</div></foreignObject>
</svg>
SVG;

        $sanitized = $mediaService->sanitizeSvg($svg);

        $this->assertStringNotContainsString('onbegin', $sanitized);
        $this->assertStringNotContainsString('javascript:', strtolower($sanitized));
        $this->assertStringNotContainsString('data:image/svg+xml', strtolower($sanitized));
        $this->assertStringNotContainsString('expression(', strtolower($sanitized));
        $this->assertStringNotContainsString('foreignObject', $sanitized);
        $this->assertStringContainsString('<rect', $sanitized);
    }

    public function test_app_media_endpoints_require_permission_and_reject_disallowed_extensions(): void
    {
        ['user' => $operator, 'tenant' => $tenant] = $this->createTenantWithUser(role: 'checkin-operator');
        ['user' => $owner, 'tenant' => $ownerTenant] = $this->createTenantWithUser(role: 'tenant-owner');

        // checkin-operator tidak berhak mengakses atau mengunggah media
        $this->actingAsTenant($operator, $tenant)
            ->getJson(route('app.media.api'))
            ->assertForbidden();

        $this->actingAsTenant($operator, $tenant)
            ->postJson(route('app.media.store'), [
                'file' => UploadedFile::fake()->image('test.png', 100, 100),
            ])->assertForbidden();

        // Pemilik tenant ditolak saat mengunggah ekstensi berbahaya/tidak diizinkan (.html)
        $this->actingAsTenant($owner, $ownerTenant)
            ->postJson(route('app.media.store'), [
                'file' => UploadedFile::fake()->create('evil.html', 10, 'text/html'),
            ])->assertStatus(422);
    }
}
