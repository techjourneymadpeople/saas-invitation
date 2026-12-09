<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\LeadController;
use App\Services\MediaService;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    /**
     * Test that MediaService sanitizes malicious SVG payloads (XSS and XXE).
     */
    public function test_svg_sanitizer_removes_scripts_and_xxe_entities(): void
    {
        $mediaService = new MediaService();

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

        $controller = new LeadController();

        // Formula characters =, +, -, @, tab, newline
        $this->assertEquals("'=SUM(1+1)", $method->invoke($controller, "=SUM(1+1)"));
        $this->assertEquals("'+1234567890", $method->invoke($controller, "+1234567890"));
        $this->assertEquals("'-calc.exe", $method->invoke($controller, "-calc.exe"));
        $this->assertEquals("'@cmd|' /C calc'!A0", $method->invoke($controller, "@cmd|' /C calc'!A0"));

        // Regular safe text should not be modified
        $this->assertEquals("John Doe", $method->invoke($controller, "John Doe"));
        $this->assertEquals("user@example.com", $method->invoke($controller, "user@example.com"));
    }
}
