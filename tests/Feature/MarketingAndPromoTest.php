<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\OrderStatus;
use App\Enums\PromoDiscountType;
use App\Enums\PromoRedemptionStatus;
use App\Enums\TemplateStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PromoCode;
use App\Models\PromoRedemption;
use App\Models\Template;
use App\Models\User;
use App\Notifications\NewLeadNotification;
use App\Services\PromoService;
use App\Settings\SystemSettings;
use Database\Seeders\PromoCodeSeeder;
use Database\Seeders\TemplateSampleSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class MarketingAndPromoTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_public_marketing_pages_seo_sitemap_and_dynamic_pricing_render_without_login(): void
    {
        $this->seed(TemplateSampleSeeder::class);

        $category = Category::create([
            'name' => 'Tips Acara',
            'slug' => 'tips-acara',
            'is_active' => true,
        ]);

        $author = User::where('email', 'admin@example.com')->firstOrFail();
        $article = Article::create([
            'category_id' => $category->id,
            'user_id' => $author->id,
            'title' => 'Tips Menyiapkan Undangan Digital',
            'slug' => 'tips-undangan-digital',
            'excerpt' => 'Panduan ringkas membuat undangan.',
            'content' => '<p>Isi artikel <strong>panduan</strong> undangan digital.</p><script>alert(1)</script>',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        // Artikel terjadwal masa depan belum boleh tayang di /blog
        $scheduledArticle = Article::create([
            'category_id' => $category->id,
            'user_id' => $author->id,
            'title' => 'Artikel Masa Depan',
            'slug' => 'artikel-masa-depan',
            'content' => '<p>Belum waktunya tayang.</p>',
            'status' => 'published',
            'published_at' => now()->addDays(3),
        ]);

        $this->get('/')->assertOk()->assertSee('application/ld+json', false);
        $this->get('/fitur')->assertOk();
        $this->get('/harga')->assertOk()->assertSee('Personal')->assertSee('Offer');
        $this->get('/template')->assertOk()->assertSee('Klasik Emas');
        $this->get('/blog')->assertOk()->assertSee($article->title)->assertDontSee($scheduledArticle->title);
        $this->get('/blog/'.$article->slug)
            ->assertOk()
            ->assertSee('Article')
            ->assertSee('<strong>panduan</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/blog/'.$scheduledArticle->slug)->assertNotFound();
        $this->get('/kontak')->assertOk();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('content-type', 'application/xml; charset=UTF-8')
            ->assertSee($article->slug);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('sitemap.xml');

        // Jika belum ada paket aktif, /harga menampilkan ajakan menghubungi kami
        Plan::all()->each(fn (Plan $plan) => $plan->update(['is_active' => false]));
        $this->get('/harga')->assertOk()->assertSee('Hubungi Kami');
    }

    public function test_template_demo_does_not_leak_real_data_and_use_template_flows_to_event_creation(): void
    {
        $this->seed(TemplateSampleSeeder::class);
        $template = Template::where('status', TemplateStatus::Published)->where('is_premium', false)->firstOrFail();

        // Buat tamu nyata pada tenant lain untuk memastikan tidak bocor ke demo
        ['user' => $otherUser, 'tenant' => $otherTenant] = $this->createTenantWithUser();
        $this->actingAsTenant($otherUser, $otherTenant);
        $realEvent = Event::create([
            'name' => 'Acara Rahasia Nyata',
            'type' => EventType::Wedding,
            'slug' => 'acara-rahasia-demo-test',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Published,
        ]);
        $realEvent->guests()->create(['name' => 'Tamu Rahasia Asli', 'pax' => 1]);

        auth()->logout();

        // Demo publik tidak mengandung nama tamu nyata
        $this->get(route('marketing.templates.demo', $template->slug))
            ->assertOk()
            ->assertSee('Rina &amp; Budi', false)
            ->assertDontSee('Tamu Rahasia Asli');

        // Klik "Pakai Template Ini" saat guest -> simpan di session & arahkan ke register
        $this->post(route('marketing.templates.use', $template->slug))
            ->assertRedirect(route('register'))
            ->assertSessionHas('selected_template_id', $template->id);

        $settings = app(SystemSettings::class);
        $settings->allow_registration = true;
        $settings->save();

        // Register user baru -> otomatis diarahkan ke pembuatan acara & template terpasang
        $registerResponse = $this->post('/register', [
            'name' => 'Pengguna Baru Template',
            'email' => 'template-flow@example.com',
            'phone' => '081234567891',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ]);
        $registerResponse->assertRedirect(route('app.events.create'));

        $this->post(route('app.events.store'), [
            'name' => 'Acara Dari Galeri',
            'type' => EventType::Wedding->value,
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft->value,
        ])->assertRedirect();

        $createdEvent = Event::where('name', 'Acara Dari Galeri')->firstOrFail();
        $this->assertSame($template->current_version_id, $createdEvent->primaryInvitation->template_version_id);
    }

    public function test_contact_form_saves_lead_notifies_admin_and_blocks_honeypot_spam(): void
    {
        Notification::fake();
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        // Honeypot diisi -> ditolak
        $this->post(route('marketing.contact.store'), [
            'name' => 'Bot',
            'email' => 'bot@example.com',
            'subject' => 'Pertanyaan Umum & Paket',
            'message' => 'Pesan spam otomatis.',
            'website' => 'https://spam.example.com',
        ])->assertSessionHasErrors(['website']);

        // Form valid -> buat Lead & kirim notifikasi
        $this->post(route('marketing.contact.store'), [
            'name' => 'WO Harmoni',
            'email' => 'wo@harmoni.test',
            'phone' => '081211112222',
            'company' => 'Harmoni Event',
            'subject' => 'Konsultasi Wedding Organizer (WO)',
            'message' => 'Kami tertarik paket WO untuk 20 acara per bulan.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('leads', [
            'email' => 'wo@harmoni.test',
            'company' => 'Harmoni Event',
            'source' => 'marketing_contact',
        ]);

        Notification::assertSentTo($admin, NewLeadNotification::class);
    }

    public function test_promo_code_validation_quota_concurrency_non_negative_and_release_on_failure(): void
    {
        $this->seed(PromoCodeSeeder::class);
        $this->assertDatabaseHas('promo_codes', ['code' => 'HEMAT20']);

        config([
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
            'services.midtrans.is_production' => false,
        ]);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-promo-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-promo-123',
            ], 201),
        ]);

        $personalPlan = Plan::where('slug', 'personal')->firstOrFail();
        $proPlan = Plan::where('slug', 'wo-pro')->firstOrFail();

        // 1. Promo kedaluwarsa -> pesan galat seragam
        PromoCode::create([
            'code' => 'EXPIRED50',
            'type' => PromoDiscountType::Percent,
            'value' => 50,
            'quota' => 10,
            'per_tenant_limit' => 1,
            'expires_at' => now()->subDay(),
            'is_active' => true,
        ]);

        // 2. Promo khusus Personal dengan kuota 1
        $limitedPromo = PromoCode::create([
            'code' => 'SATUJA',
            'type' => PromoDiscountType::Fixed,
            'value' => 25000,
            'quota' => 1,
            'per_tenant_limit' => 1,
            'plan_ids' => [$personalPlan->id],
            'is_active' => true,
        ]);

        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser();

        // Expired ditolak
        $this->actingAsTenant($userA, $tenantA)
            ->post(route('app.billing.checkout'), [
                'plan_id' => $personalPlan->id,
                'promo_code' => 'EXPIRED50',
            ])->assertSessionHasErrors(['promo_code' => PromoService::GENERIC_INVALID_MESSAGE]);

        // Paket tidak berlaku (WO Pro) ditolak dengan pesan seragam yang sama
        $this->actingAsTenant($userA, $tenantA)
            ->post(route('app.billing.checkout'), [
                'plan_id' => $proPlan->id,
                'promo_code' => 'SATUJA',
            ])->assertSessionHasErrors(['promo_code' => PromoService::GENERIC_INVALID_MESSAGE]);

        // Tenant A berhasil reservasi kuota 1 pada Personal
        $this->actingAsTenant($userA, $tenantA)
            ->post(route('app.billing.checkout'), [
                'plan_id' => $personalPlan->id,
                'promo_code' => 'satuja',
            ])->assertRedirect();

        $orderA = Order::withoutGlobalScopes()->where('tenant_id', $tenantA->id)->firstOrFail();
        $this->assertSame(25000, $orderA->discount);
        $this->assertSame($personalPlan->price - 25000, $orderA->amount);

        // Tenant B mencoba kode yang sama saat kuota habis -> ditolak
        $this->actingAsTenant($userB, $tenantB)
            ->post(route('app.billing.checkout'), [
                'plan_id' => $personalPlan->id,
                'promo_code' => 'SATUJA',
            ])->assertSessionHasErrors(['promo_code' => PromoService::GENERIC_INVALID_MESSAGE]);

        // Webhook expire untuk order A -> kuota dikembalikan (released)
        $grossA = (string) $orderA->amount.'.00';
        $sigExpire = hash('sha512', $orderA->order_number.'407'.$grossA.'SB-Mid-server-test-key');
        $this->postJson(route('api.public.webhooks.midtrans'), [
            'order_id' => $orderA->order_number,
            'status_code' => '407',
            'gross_amount' => $grossA,
            'transaction_status' => 'expire',
            'signature_key' => $sigExpire,
        ])->assertOk();

        $this->assertSame(
            PromoRedemptionStatus::Released,
            PromoRedemption::withoutGlobalScopes()->where('order_id', $orderA->id)->firstOrFail()->status
        );

        // Sekarang Tenant B bisa memakai kuota yang telah kembali!
        $this->actingAsTenant($userB, $tenantB)
            ->post(route('app.billing.checkout'), [
                'plan_id' => $personalPlan->id,
                'promo_code' => 'SATUJA',
            ])->assertRedirect()->assertSessionHasNoErrors();

        // Promo nominal melebihi harga paket -> total tidak pernah negatif (amount = 0, langsung aktif)
        PromoCode::create([
            'code' => 'GRATIS100',
            'type' => PromoDiscountType::Fixed,
            'value' => 9999999,
            'quota' => 5,
            'per_tenant_limit' => 1,
            'is_active' => true,
        ]);

        ['user' => $userC, 'tenant' => $tenantC] = $this->createTenantWithUser();
        $this->actingAsTenant($userC, $tenantC)
            ->post(route('app.billing.checkout'), [
                'plan_id' => $personalPlan->id,
                'promo_code' => 'GRATIS100',
            ])->assertRedirect();

        $orderC = Order::withoutGlobalScopes()->where('tenant_id', $tenantC->id)->firstOrFail();
        $this->assertSame(0, $orderC->amount);
        $this->assertSame($personalPlan->price, $orderC->discount);
        $this->assertSame(OrderStatus::Paid, $orderC->status);
    }

    public function test_admin_can_crud_promos_and_export_excel(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        $this->actingAs($admin)
            ->get(route('admin.promos.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.promos.store'), [
                'code' => 'PROMOADMIN',
                'type' => 'percent',
                'value' => 15,
                'max_discount' => 30000,
                'quota' => 20,
                'per_tenant_limit' => 1,
                'is_active' => '1',
            ])->assertRedirect(route('admin.promos.index'));

        $promo = PromoCode::where('code', 'PROMOADMIN')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.promos.export'))
            ->assertOk();

        $this->actingAs($admin)
            ->delete(route('admin.promos.destroy', $promo))
            ->assertRedirect(route('admin.promos.index'));
    }
}
