<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\TemplateStatus;
use App\Models\Event;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;
use ZipArchive;

class HtmlTemplatePackTest extends TestCase
{
    use CreatesTenantUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');
    }

    /**
     * @param  array<string, string>  $entries
     */
    protected function makeZipUpload(array $entries, ?callable $beforeClose = null): UploadedFile
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pack_'.uniqid('', true).'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
        }

        if ($beforeClose) {
            $beforeClose($zip);
        }

        $zip->close();

        return new UploadedFile($path, 'template-pack.zip', 'application/zip', null, true);
    }

    /**
     * @return array<string, string>
     */
    protected function validPackEntries(string $slug = 'floral-custom'): array
    {
        return [
            'manifest.json' => json_encode([
                'schema_version' => '1.0',
                'slug' => $slug,
                'name' => 'Floral Custom',
                'category' => 'wedding',
                'is_premium' => false,
                'fields' => [
                    ['key' => 'couple.names', 'label' => 'Nama Mempelai', 'type' => 'text', 'required' => true, 'default' => 'A & B'],
                ],
            ], JSON_THROW_ON_ERROR),
            'index.html' => '<div class="wrap"><h1>{{couple.names}}</h1><p>{{guest.name}}</p><div data-block="rsvp"></div></div>',
            'css/style.css' => '.wrap { padding: 16px; }',
            'js/main.js' => 'console.log("pack loaded");',
            'sample.json' => json_encode(['couple' => ['names' => 'Ayu & Bagus']], JSON_THROW_ON_ERROR),
        ];
    }

    public function test_admin_can_upload_valid_zip_pack_create_versions_preview_and_publish(): void
    {
        $admin = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->assignRole('admin');

        $zip1 = $this->makeZipUpload($this->validPackEntries('floral-custom'));

        $this->actingAs($admin)
            ->post(route('admin.templates.upload-pack'), ['pack_zip' => $zip1])
            ->assertRedirect();

        $template = Template::where('slug', 'floral-custom')->first();
        $this->assertNotNull($template);
        $this->assertSame(TemplateStatus::Draft, $template->status);

        $v1Path = storage_path('app/template-packs/floral-custom/v1/index.html');
        $this->assertTrue(File::exists($v1Path));
        Storage::disk('public')->assertExists('template-packs/floral-custom/v1/css/style.css');
        Storage::disk('public')->assertExists('template-packs/floral-custom/v1/js/main.js');

        // Preview admin berjalan sebelum publish
        $this->actingAs($admin)
            ->get(route('admin.templates.preview', $template))
            ->assertStatus(200)
            ->assertSee('Ayu & Bagus');

        // Publish template
        $this->actingAs($admin)
            ->post(route('admin.templates.publish', $template))
            ->assertRedirect();
        $this->assertSame(TemplateStatus::Published, $template->fresh()->status);

        // Unggah slug sama membuat versi baru v2
        $zip2 = $this->makeZipUpload($this->validPackEntries('floral-custom'));
        $this->actingAs($admin)
            ->post(route('admin.templates.upload-pack'), ['pack_zip' => $zip2])
            ->assertRedirect();

        $this->assertSame(2, $template->versions()->count());
        $this->assertTrue(File::exists(storage_path('app/template-packs/floral-custom/v2/index.html')));
    }

    public function test_upload_rejects_mismatched_keys_between_html_and_manifest(): void
    {
        $admin = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->assignRole('admin');

        // Key di HTML tidak terdaftar di manifest
        $missingInManifest = $this->validPackEntries('mismatch-a');
        $missingInManifest['index.html'] = '<div><h1>{{couple.names}}</h1><p>{{extra.undeclared}}</p></div>';
        $zipA = $this->makeZipUpload($missingInManifest);

        $this->actingAs($admin)
            ->post(route('admin.templates.upload-pack'), ['pack_zip' => $zipA])
            ->assertSessionHasErrors(['pack_zip']);

        // Key di manifest tidak dipakai di HTML
        $unusedInHtml = $this->validPackEntries('mismatch-b');
        $unusedInHtml['index.html'] = '<div><p>Tanpa placeholder</p></div>';
        $zipB = $this->makeZipUpload($unusedInHtml);

        $this->actingAs($admin)
            ->post(route('admin.templates.upload-pack'), ['pack_zip' => $zipB])
            ->assertSessionHasErrors(['pack_zip']);
    }

    public function test_upload_rejects_dangerous_zip_traversal_symlinks_php_and_blade_syntax(): void
    {
        $admin = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->assignRole('admin');

        // 1. Path traversal
        $traversalEntries = $this->validPackEntries('evil-traversal');
        $traversalEntries['../evil.txt'] = 'bad';
        $this->actingAs($admin)
            ->post(route('admin.templates.upload-pack'), ['pack_zip' => $this->makeZipUpload($traversalEntries)])
            ->assertSessionHasErrors(['pack_zip']);

        // 2. Ekstensi PHP
        $phpFileEntries = $this->validPackEntries('evil-php');
        $phpFileEntries['assets/shell.php'] = '<?php echo 1; ?>';
        $this->actingAs($admin)
            ->post(route('admin.templates.upload-pack'), ['pack_zip' => $this->makeZipUpload($phpFileEntries)])
            ->assertSessionHasErrors(['pack_zip']);

        // 3. Sintaks PHP / Blade di index.html
        $bladeEntries = $this->validPackEntries('evil-blade');
        $bladeEntries['index.html'] = '<div>{{couple.names}} @php system("id"); @endphp</div>';
        $this->actingAs($admin)
            ->post(route('admin.templates.upload-pack'), ['pack_zip' => $this->makeZipUpload($bladeEntries)])
            ->assertSessionHasErrors(['pack_zip']);

        // 4. Symlink Unix
        $symlinkZip = $this->makeZipUpload($this->validPackEntries('evil-symlink'), function (ZipArchive $zip): void {
            $zip->addFromString('assets/link.txt', '/etc/passwd');
            $index = $zip->locateName('assets/link.txt');
            if ($index !== false) {
                $zip->setExternalAttributesIndex($index, ZipArchive::OPSYS_UNIX, (0120777 << 16));
            }
        });
        $this->actingAs($admin)
            ->post(route('admin.templates.upload-pack'), ['pack_zip' => $symlinkZip])
            ->assertSessionHasErrors(['pack_zip']);
    }

    public function test_render_escapes_tenant_xss_in_html_and_json_applies_pack_csp_and_enforces_tenant_isolation(): void
    {
        $admin = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.templates.upload-pack'), ['pack_zip' => $this->makeZipUpload($this->validPackEntries('xss-safe'))])
            ->assertRedirect();

        $template = Template::where('slug', 'xss-safe')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.templates.publish', $template));

        ['user' => $ownerA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        ['user' => $ownerB] = $this->createTenantWithUser();

        $eventA = Event::create([
            'tenant_id' => $tenantA->id,
            'name' => 'Acara Tenant A',
            'type' => EventType::Wedding,
            'slug' => 'acara-tenant-a-pack',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Published,
        ]);

        $invitationA = Invitation::create([
            'tenant_id' => $tenantA->id,
            'event_id' => $eventA->id,
            'template_version_id' => $template->current_version_id,
            'title' => 'Undangan A',
            'slug' => 'undangan-a-xss-safe',
            'content' => [
                'couple' => [
                    'names' => 'Budi <script>alert("xss")</script> & Ani',
                ],
            ],
            'is_published' => true,
        ]);

        // Isolasi tenant: ownerB tidak boleh mengakses atau mengubah acara/undangan tenantA
        $this->actingAs($ownerB)
            ->get(route('app.events.show', $eventA))
            ->assertStatus(403);

        // Render publik: payload XSS di-escape di HTML & JSON, dan CSP mengizinkan JS pack
        $response = $this->get('/'.$invitationA->slug);
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringNotContainsString('<script>alert("xss")</script>', $content);
        $this->assertStringContainsString('&lt;script&gt;alert("xss")&lt;/script&gt;', $content);
        $this->assertStringContainsString('\u003Cscript\u003E', $content);
        $this->assertStringContainsString('/storage/template-packs/xss-safe/v1/js/main.js', $content);

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' /storage/template-packs/xss-safe/v1/js/", $csp);
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);
        $this->assertStringNotContainsString("'unsafe-inline'", explode(';', $csp)[1] ?? $csp);
    }

    public function test_svg_in_pack_is_sanitized_by_media_service_and_invalid_svg_is_rejected(): void
    {
        $admin = User::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $admin->assignRole('admin');

        $entries = $this->validPackEntries('svg-clean-pack');
        $entries['assets/ornament.svg'] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" onload="alert(2)"><script>alert(1)</script><circle cx="50" cy="50" r="40" fill="#fbbf24" /></svg>';

        $this->actingAs($admin)
            ->post(route('admin.templates.upload-pack'), ['pack_zip' => $this->makeZipUpload($entries)])
            ->assertRedirect();

        $storedSvg = Storage::disk('public')->get('template-packs/svg-clean-pack/v1/assets/ornament.svg');
        $this->assertNotNull($storedSvg);
        $this->assertStringNotContainsString('<script', strtolower($storedSvg));
        $this->assertStringNotContainsString('onload', strtolower($storedSvg));
        $this->assertStringContainsString('<circle', $storedSvg);

        // SVG rusak / tidak valid harus ditolak
        $brokenEntries = $this->validPackEntries('svg-broken-pack');
        $brokenEntries['assets/broken.svg'] = 'not a valid svg file <broken';

        $this->actingAs($admin)
            ->post(route('admin.templates.upload-pack'), ['pack_zip' => $this->makeZipUpload($brokenEntries)])
            ->assertSessionHasErrors(['pack_zip']);
    }
}
