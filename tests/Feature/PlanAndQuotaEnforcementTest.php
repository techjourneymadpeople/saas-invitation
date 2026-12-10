<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\GuestImportStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Event;
use App\Models\GuestImport;
use App\Models\MediaFile;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Template;
use Database\Seeders\PlanSeeder;
use Database\Seeders\TemplateSampleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class PlanAndQuotaEnforcementTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_plan_seeder_is_idempotent_and_seeds_sample_plans(): void
    {
        $this->seed(PlanSeeder::class);
        $this->seed(PlanSeeder::class);

        $this->assertSame(3, Plan::count());

        $starter = Plan::where('slug', 'starter-free')->firstOrFail();
        $this->assertSame(0, $starter->price);
        $this->assertSame(1, $starter->limit('max_events'));
        $this->assertSame(50, $starter->limit('max_guests_per_event'));
        $this->assertSame(20, $starter->limit('max_media_mb'));
        $this->assertFalse((bool) $starter->limit('premium_templates'));

        $pro = Plan::where('slug', 'wo-pro')->firstOrFail();
        $this->assertSame(10, $pro->limit('max_events'));
        $this->assertTrue((bool) $pro->limit('premium_templates'));
    }

    public function test_event_quota_blocks_exceeding_active_events_and_allows_when_upgraded(): void
    {
        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($user, $tenant);

        // Tenant tanpa subscription memakai paket gratis (max_events = 1)
        $this->post(route('app.events.store'), [
            'name' => 'Acara Pertama',
            'type' => EventType::Wedding->value,
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft->value,
        ])->assertRedirect();

        // Acara kedua ditolak karena kuota acara aktif penuh (1/1)
        $this->post(route('app.events.store'), [
            'name' => 'Acara Kedua',
            'type' => EventType::Wedding->value,
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft->value,
        ])->assertSessionHasErrors(['quota']);

        $this->assertSame(1, Event::count());

        // Jika acara pertama kedaluwarsa, kuota acara aktif kembali kosong
        Event::firstOrFail()->update(['status' => EventStatus::Expired]);

        $this->post(route('app.events.store'), [
            'name' => 'Acara Kedua Setelah Expired',
            'type' => EventType::Wedding->value,
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft->value,
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Upgrade ke WO / Pro (max_events = 10)
        $pro = Plan::where('slug', 'wo-pro')->firstOrFail();
        Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $pro->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(30),
        ]);

        $this->post(route('app.events.store'), [
            'name' => 'Acara Ketiga Pro',
            'type' => EventType::Wedding->value,
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft->value,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(2, Event::whereNotIn('status', [EventStatus::Expired->value, EventStatus::Archived->value])->count());
    }

    public function test_guest_and_import_quotas_are_enforced_per_event(): void
    {
        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($user, $tenant);

        // Paket custom dengan batas 2 tamu per acara
        $tightPlan = Plan::create([
            'name' => 'Micro',
            'slug' => 'micro-test',
            'price' => 10000,
            'duration_days' => 30,
            'limits' => [
                'max_events' => 1,
                'max_guests_per_event' => 2,
                'max_media_mb' => 20,
                'premium_templates' => false,
            ],
            'is_active' => true,
        ]);

        Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $tightPlan->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(30),
        ]);

        $event = Event::create([
            'name' => 'Acara Kuota Tamu',
            'type' => EventType::Wedding,
            'slug' => 'acara-kuota-tamu',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);

        $event->guests()->create(['name' => 'Tamu 1', 'pax' => 1]);
        $event->guests()->create(['name' => 'Tamu 2', 'pax' => 1]);

        // Tamu ke-3 via CRUD ditolak
        $this->post(route('app.events.guests.store', $event), [
            'name' => 'Tamu 3',
            'pax' => 1,
        ])->assertSessionHasErrors(['quota']);

        $this->assertSame(2, $event->guests()->count());

        // Konfirmasi import melebihi sisa kuota ditolak
        $import = GuestImport::create([
            'tenant_id' => $tenant->id,
            'event_id' => $event->id,
            'user_id' => $user->id,
            'file_name' => 'tamu.csv',
            'file_path' => 'imports/tamu.csv',
            'status' => GuestImportStatus::PendingPreview,
            'total_rows' => 3,
            'valid_rows' => 3,
        ]);

        $this->post(route('app.events.guests.import.confirm', [$event, $import]))
            ->assertSessionHasErrors(['quota']);
    }

    public function test_media_and_premium_template_quotas_are_enforced_and_isolated_per_tenant(): void
    {
        Storage::fake('public');
        $this->seed(TemplateSampleSeeder::class);

        $freeTemplate = Template::where('is_premium', false)->firstOrFail();
        $premiumTemplate = Template::where('is_premium', true)->firstOrFail();

        // Tenant A berlangganan Personal (premium_templates = true)
        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        $this->actingAsTenant($userA, $tenantA);

        $personalPlan = Plan::where('slug', 'personal')->firstOrFail();
        Subscription::create([
            'tenant_id' => $tenantA->id,
            'plan_id' => $personalPlan->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(30),
        ]);

        $eventA = Event::create([
            'name' => 'Acara Tenant A',
            'type' => EventType::Wedding,
            'slug' => 'acara-tenant-a-quota',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);

        // Tenant A bisa memilih template premium
        $this->post(route('app.events.invitation.template', $eventA), [
            'template_id' => $premiumTemplate->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Tenant B tetap pakai starter-free (tidak ikut terpengaruh langganan Tenant A)
        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser();
        $this->actingAsTenant($userB, $tenantB);

        $eventB = Event::create([
            'name' => 'Acara Tenant B',
            'type' => EventType::Wedding,
            'slug' => 'acara-tenant-b-quota',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);

        // Tenant B ditolak memilih template premium, tapi boleh memilih template gratis
        $this->post(route('app.events.invitation.template', $eventB), [
            'template_id' => $premiumTemplate->id,
        ])->assertSessionHasErrors(['template_id', 'quota']);

        $this->post(route('app.events.invitation.template', $eventB), [
            'template_id' => $freeTemplate->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Penuhi kapasitas media Tenant B (starter-free = 20 MB)
        MediaFile::create([
            'tenant_id' => $tenantB->id,
            'name' => 'existing-large.webp',
            'file_name' => 'existing-large.webp',
            'mime_type' => 'image/webp',
            'path' => 'uploads/existing-large.webp',
            'disk' => 'public',
            'size' => 20 * 1024 * 1024,
            'size_bytes' => 20 * 1024 * 1024,
            'usage' => 'general',
        ]);

        $this->postJson(route('app.media.store'), [
            'file' => UploadedFile::fake()->image('overflow.png', 200, 200)->size(100),
        ])->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
