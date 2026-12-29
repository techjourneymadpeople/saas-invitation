<?php

namespace Tests\Feature;

use App\Exceptions\AiProviderException;
use App\Models\AiProvider;
use App\Models\User;
use App\Services\AiGatewayService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AiProviderGatewayTest extends TestCase
{
    public function test_only_super_admin_can_manage_ai_providers_and_api_key_is_encrypted(): void
    {
        $superAdmin = User::where('email', 'admin@example.com')->firstOrFail();
        $admin = User::where('email', 'operasional@example.com')->firstOrFail();
        $editor = User::where('email', 'editor@example.com')->firstOrFail();
        $user = User::where('email', 'user@example.com')->firstOrFail();

        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        $this->actingAs($admin)->get(route('admin.ai-providers.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('admin.ai-providers.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.ai-providers.index'))->assertForbidden();

        $this->actingAs($superAdmin)->get(route('admin.ai-providers.index'))->assertOk();

        $plainKey = 'AIzaSySecretTestKey1234567890';
        $this->actingAs($superAdmin)
            ->post(route('admin.ai-providers.store'), [
                'name' => 'Gemini Flash Utama',
                'driver' => AiProvider::DRIVER_GEMINI,
                'model' => 'gemini-2.5-flash',
                'api_key' => $plainKey,
                'is_active' => '1',
                'is_default' => '1',
            ])
            ->assertRedirect(route('admin.ai-providers.index'));

        $provider = AiProvider::where('name', 'Gemini Flash Utama')->firstOrFail();
        $rawEncrypted = DB::table('ai_providers')->where('id', $provider->id)->value('api_key');

        $this->assertNotSame($plainKey, $rawEncrypted);
        $this->assertSame($plainKey, $provider->api_key);
        $this->assertTrue($provider->is_default);

        // API key asli tidak boleh bocor ke halaman HTML
        $this->actingAs($superAdmin)
            ->get(route('admin.ai-providers.index'))
            ->assertOk()
            ->assertDontSee($plainKey)
            ->assertSee('AIza');
    }

    public function test_gateway_supports_gemini_and_openai_compatible_drivers_with_default_switching(): void
    {
        $superAdmin = User::where('email', 'admin@example.com')->firstOrFail();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        $gemini = AiProvider::create([
            'name' => 'Gemini Primary',
            'driver' => AiProvider::DRIVER_GEMINI,
            'model' => 'gemini-2.5-flash',
            'api_key' => 'gemini-secret-key',
            'is_default' => true,
            'is_active' => true,
        ]);

        $openai = AiProvider::create([
            'name' => 'OpenAI Secondary',
            'driver' => AiProvider::DRIVER_OPENAI_COMPATIBLE,
            'model' => 'gpt-4o-mini',
            'base_url' => 'https://api.openai.com/v1',
            'api_key' => 'sk-openai-secret',
            'is_default' => false,
            'is_active' => true,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => '{"status":"ok","message":"gemini-connected","html":"<p>Hi</p>"}',
                        ]],
                    ],
                ]],
            ], 200),
            'https://api.openai.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => '{"status":"ok","message":"openai-connected","html":"<p>Hello</p>"}',
                    ],
                ]],
            ], 200),
        ]);

        $gateway = app(AiGatewayService::class);

        $res1 = $gateway->generateJson('System', 'User prompt');
        $this->assertSame($gemini->id, $res1['provider']->id);
        $this->assertSame('gemini-connected', $res1['data']['message']);

        // Uji koneksi melalui endpoint admin
        $this->actingAs($superAdmin)
            ->post(route('admin.ai-providers.test', $gemini))
            ->assertRedirect(route('admin.ai-providers.index'));

        $this->assertSame('success', $gemini->fresh()->last_test_status);

        // Pindah default ke OpenAI-compatible
        $this->actingAs($superAdmin)
            ->post(route('admin.ai-providers.default', $openai))
            ->assertRedirect(route('admin.ai-providers.index'));

        $this->assertFalse($gemini->fresh()->is_default);
        $this->assertTrue($openai->fresh()->is_default);

        $res2 = $gateway->generateJson('System', 'User prompt');
        $this->assertSame($openai->id, $res2['provider']->id);
        $this->assertSame('openai-connected', $res2['data']['message']);
    }

    public function test_gateway_throws_clear_exception_when_no_provider_is_configured(): void
    {
        config(['ai.drivers.gemini.api_key' => '']);
        config(['ai.drivers.openai_compatible.api_key' => '']);

        $this->expectException(AiProviderException::class);
        app(AiGatewayService::class)->generateJson('System', 'Prompt');
    }
}
