<?php

namespace Tests\Feature;

use App\Enums\TemplateStatus;
use App\Models\Template;
use App\Models\User;
use App\Services\TemplateSanitizer;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TemplateSanitizerTest extends TestCase
{
    protected TemplateSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sanitizer = app(TemplateSanitizer::class);
    }

    public function test_it_strips_dangerous_tags_and_preserves_safe_allowlisted_markup(): void
    {
        $dirty = '
            <section class="hero" style="padding: 24px; background-color: #ffffff;">
                <h1>{{couple.names}}</h1>
                <a href="https://example.com" target="_blank">Buka Peta</a>
                <img src="/images/foto.webp" alt="Foto" width="300" height="200" loading="lazy">
                <script>alert("xss1")</script>
                <SCRIPT SRC="https://evil.example/xss.js"></SCRIPT>
                <iframe src="https://evil.example/frame"></iframe>
                <object data="https://evil.example/obj"></object>
                <embed src="https://evil.example/emb">
                <form action="https://evil.example/steal"><input type="text"></form>
                <style>body{background:red;}</style>
            </section>
        ';

        $clean = $this->sanitizer->sanitizeHtml($dirty);

        $this->assertStringNotContainsString('<script', strtolower($clean));
        $this->assertStringNotContainsString('alert("xss1")', $clean);
        $this->assertStringNotContainsString('<iframe', strtolower($clean));
        $this->assertStringNotContainsString('<object', strtolower($clean));
        $this->assertStringNotContainsString('<embed', strtolower($clean));
        $this->assertStringNotContainsString('<form', strtolower($clean));
        $this->assertStringNotContainsString('<input', strtolower($clean));
        $this->assertStringNotContainsString('<style', strtolower($clean));

        $this->assertStringContainsString('<h1>{{couple.names}}</h1>', $clean);
        $this->assertStringContainsString('href="https://example.com"', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
        $this->assertStringContainsString('src="/images/foto.webp"', $clean);
    }

    public function test_it_removes_on_event_handlers_and_obfuscated_dangerous_url_schemes(): void
    {
        $payloads = [
            '<img src="x" onerror="alert(1)">',
            '<div onclick="fetch(\'//evil.test\')" onmouseover="alert(2)">Klik</div>',
            '<a href="javascript:alert(3)">Link 1</a>',
            '<a href="JaVaScRiPt:alert(4)">Link 2</a>',
            '<a href="java&#x09;script:alert(5)">Link 3</a>',
            '<a href="&#106;avascript:alert(6)">Link 4</a>',
            '<a href="vbscript:msgbox(7)">Link 5</a>',
            '<a href="data:text/html,<script>alert(8)</script>">Link 6</a>',
            '<img src="data:image/svg+xml,<svg onload=alert(9)>">',
            '<a href="//evil.example/phish">Link 7</a>',
        ];

        foreach ($payloads as $payload) {
            $clean = $this->sanitizer->sanitizeHtml($payload);
            $lower = strtolower($clean);

            $this->assertStringNotContainsString('onerror', $lower);
            $this->assertStringNotContainsString('onclick', $lower);
            $this->assertStringNotContainsString('onmouseover', $lower);
            $this->assertStringNotContainsString('javascript:', $lower);
            $this->assertStringNotContainsString('vbscript:', $lower);
            $this->assertStringNotContainsString('data:', $lower);
            $this->assertStringNotContainsString('//evil.example', $lower);
        }
    }

    public function test_it_sanitizes_css_against_import_expression_and_dangerous_urls(): void
    {
        $dirtyCss = '
            @import url("https://evil.example/leak.css");
            @import "evil.css";
            .card {
                padding: 16px;
                color: #112233;
                width: expression(alert(1));
                height: ex/*bypass*/pression(alert(2));
                background-image: url("javascript:alert(3)");
                background: url("data:text/html,<script>alert(4)</script>");
                behavior: url(xss.htc);
                -moz-binding: url("https://evil.example/xbl.xml#xss");
                unknown-prop: something;
            }
            .safe {
                display: flex;
                background-image: url("https://cdn.example.com/bg.webp");
            }
        ';

        $cleanCss = $this->sanitizer->sanitizeCss($dirtyCss);
        $lower = strtolower($cleanCss);

        $this->assertStringNotContainsString('@import', $lower);
        $this->assertStringNotContainsString('expression', $lower);
        $this->assertStringNotContainsString('javascript:', $lower);
        $this->assertStringNotContainsString('data:', $lower);
        $this->assertStringNotContainsString('behavior:', $lower);
        $this->assertStringNotContainsString('-moz-binding', $lower);
        $this->assertStringNotContainsString('unknown-prop', $lower);

        $this->assertStringContainsString('padding: 16px', $cleanCss);
        $this->assertStringContainsString('color: #112233', $cleanCss);
        $this->assertStringContainsString('display: flex', $cleanCss);
        $this->assertStringContainsString('https://cdn.example.com/bg.webp', $cleanCss);

        // Inline style attribute juga disanitasi
        $dirtyInline = '<div style="color: red; width: expression(alert(1)); background-image: url(javascript:alert(2));">Teks</div>';
        $cleanInline = $this->sanitizer->sanitizeHtml($dirtyInline);

        $this->assertStringContainsString('color: red', $cleanInline);
        $this->assertStringNotContainsString('expression', strtolower($cleanInline));
        $this->assertStringNotContainsString('javascript:', strtolower($cleanInline));
    }

    public function test_inline_svg_is_sanitized_through_media_service(): void
    {
        $dirtySvg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(2)</script><circle cx="10" cy="10" r="5" fill="#00B7FF"/></svg>';

        $clean = $this->sanitizer->sanitizeHtml($dirtySvg);

        $this->assertStringNotContainsString('<script', strtolower($clean));
        $this->assertStringNotContainsString('onload', strtolower($clean));
        $this->assertStringContainsString('<circle', $clean);
    }

    public function test_sanitization_is_enforced_on_save_and_on_render(): void
    {
        $admin = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->assignRole('super-admin');

        $template = Template::create([
            'name' => 'Template Sanitasi',
            'slug' => 'template-sanitasi',
            'status' => TemplateStatus::Draft,
            'created_by' => $admin->id,
        ]);
        $version = $template->versions()->create(['version' => 1, 'project_data' => ['pages' => []]]);

        // 1. Sanitasi saat simpan lewat builder endpoint
        $this->actingAs($admin)->postJson(route('admin.templates.builder.save', $template), [
            'data' => ['pages' => [['component' => '<section>Test</section>']]],
            'html' => '<section onclick="alert(1)"><h1>Halo</h1><script>alert(2)</script></section>',
            'css' => '@import "evil.css"; h1 { color: #000; width: expression(alert(3)); }',
        ])->assertStatus(200);

        $version->refresh();
        $this->assertStringNotContainsString('<script', strtolower((string) $version->html));
        $this->assertStringNotContainsString('onclick', strtolower((string) $version->html));
        $this->assertStringContainsString('<h1>Halo</h1>', (string) $version->html);
        $this->assertStringNotContainsString('@import', strtolower((string) $version->css));
        $this->assertStringNotContainsString('expression', strtolower((string) $version->css));
        $this->assertStringContainsString('color: #000', (string) $version->css);

        // 2. Sanitasi ulang saat render (mis. jika data mentah di DB diubah langsung)
        $version->forceFill([
            'html' => '<p>Aman</p><script>alert("db-xss")</script>',
            'css' => 'p { font-size: 14px; behavior: url(xss.htc); }',
        ])->save();

        $renderedHtml = $version->sanitizedHtml();
        $renderedCss = $version->sanitizedCss();

        $this->assertStringNotContainsString('<script', strtolower($renderedHtml));
        $this->assertStringContainsString('<p>Aman</p>', $renderedHtml);
        $this->assertStringNotContainsString('behavior', strtolower($renderedCss));
        $this->assertStringContainsString('font-size: 14px', $renderedCss);
    }
}
