<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\InviteStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestCategory;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class GuestManagementTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_tenant_can_crud_guest_categories_and_guests_with_personal_link_filter_search_and_pagination(): void
    {
        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();

        $this->actingAsTenant($user, $tenant);
        $event = Event::create([
            'name' => 'Resepsi Andi',
            'type' => EventType::Wedding,
            'slug' => 'resepsi-andi',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Published,
        ]);
        $event->invitations()->create([
            'title' => 'Undangan Andi',
            'slug' => 'undangan-andi',
            'content' => ['theme' => 'classic-gold'],
            'is_published' => true,
        ]);

        // Tambah kategori tamu
        $this->actingAsTenant($user, $tenant)
            ->post(route('app.events.guest-categories.store', $event), [
                'name' => 'VIP',
                'color' => '#00B7FF',
            ])
            ->assertRedirect(route('app.events.guests.index', $event));

        $vipCategory = GuestCategory::where('name', 'VIP')->first();
        $this->assertNotNull($vipCategory);

        // Tambah 2 tamu
        $this->actingAsTenant($user, $tenant)->post(route('app.events.guests.store', $event), [
            'category_id' => $vipCategory->id,
            'name' => 'Bapak Hendra',
            'phone' => '08123456789',
            'email' => 'hendra@example.com',
            'pax' => 2,
            'invite_status' => InviteStatus::Sent->value,
        ])->assertRedirect(route('app.events.guests.index', $event));

        $this->actingAsTenant($user, $tenant)->post(route('app.events.guests.store', $event), [
            'name' => 'Ibu Sari',
            'pax' => 1,
            'invite_status' => InviteStatus::Pending->value,
        ])->assertRedirect(route('app.events.guests.index', $event));

        $hendra = Guest::where('name', 'Bapak Hendra')->first();
        $sari = Guest::where('name', 'Ibu Sari')->first();
        $this->assertNotNull($hendra);
        $this->assertNotNull($sari);

        // Kode acak tidak berurutan (bukan angka sekuensial)
        $this->assertSame(10, strlen($hendra->code));
        $this->assertNotSame($hendra->code, $sari->code);
        $this->assertFalse(ctype_digit($hendra->code) && ctype_digit($sari->code));

        // Halaman daftar tamu menampilkan link personal & tombol salin
        $indexResponse = $this->actingAsTenant($user, $tenant)->get(route('app.events.guests.index', $event));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee(url('/undangan-andi').'?to='.$hendra->code, false);
        $indexResponse->assertSee('Salin Link');

        // Pencarian & filter
        $searchResponse = $this->actingAsTenant($user, $tenant)
            ->get(route('app.events.guests.index', [$event, 'search' => 'Hendra', 'category_id' => $vipCategory->id, 'invite_status' => 'sent']));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('Bapak Hendra');
        $searchResponse->assertDontSee('Ibu Sari');

        // Pagination (buat 16 tamu total agar lebih dari 15 per halaman)
        for ($i = 1; $i <= 15; $i++) {
            $event->guests()->create([
                'name' => "Tamu Tambahan {$i}",
                'pax' => 1,
                'invite_status' => InviteStatus::Pending,
            ]);
        }

        $page2 = $this->actingAsTenant($user, $tenant)->get(route('app.events.guests.index', [$event, 'page' => 2]));
        $page2->assertStatus(200);

        // Update tamu & kategori
        $this->actingAsTenant($user, $tenant)
            ->put(route('app.events.guests.update', [$event, $hendra]), [
                'category_id' => $vipCategory->id,
                'name' => 'Bapak Hendra Wijaya',
                'phone' => '08123456789',
                'email' => 'hendra@example.com',
                'pax' => 3,
                'invite_status' => InviteStatus::Opened->value,
            ])
            ->assertRedirect(route('app.events.guests.index', $event));

        $this->assertSame('Bapak Hendra Wijaya', $hendra->fresh()->name);
        $this->assertSame(InviteStatus::Opened, $hendra->fresh()->invite_status);

        // Hapus tamu & kategori
        $this->actingAsTenant($user, $tenant)
            ->delete(route('app.events.guests.destroy', [$event, $sari]))
            ->assertRedirect(route('app.events.guests.index', $event));
        $this->assertSoftDeleted('guests', ['id' => $sari->id]);

        $this->actingAsTenant($user, $tenant)
            ->delete(route('app.events.guest-categories.destroy', [$event, $vipCategory]))
            ->assertRedirect(route('app.events.guests.index', $event));
        $this->assertDatabaseMissing('guest_categories', ['id' => $vipCategory->id]);
    }

    public function test_guest_validation_and_cross_tenant_category_rejection(): void
    {
        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser();

        $this->actingAsTenant($userB, $tenantB);
        $eventB = Event::create([
            'name' => 'Acara B',
            'type' => EventType::Wedding,
            'slug' => 'acara-tamu-b',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);
        $categoryB = $eventB->guestCategories()->create(['name' => 'Keluarga B']);

        $this->actingAsTenant($userA, $tenantA);
        $eventA = Event::create([
            'name' => 'Acara A',
            'type' => EventType::Wedding,
            'slug' => 'acara-tamu-a',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);

        // Tenant A tidak boleh memakai category_id milik Tenant B
        $this->actingAsTenant($userA, $tenantA)->post(route('app.events.guests.store', $eventA), [
            'category_id' => $categoryB->id,
            'name' => 'Tamu Ilegal',
            'pax' => 1,
        ])->assertSessionHasErrors(['category_id']);

        // Validasi pax < 1 dan email invalid ditolak
        $this->actingAsTenant($userA, $tenantA)->post(route('app.events.guests.store', $eventA), [
            'name' => 'Tamu Invalid',
            'email' => 'bukan-email',
            'pax' => 0,
        ])->assertSessionHasErrors(['email', 'pax']);
    }

    public function test_tenant_a_cannot_access_modify_or_delete_tenant_b_guests_or_categories(): void
    {
        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser();

        $this->actingAsTenant($userB, $tenantB);
        $eventB = Event::create([
            'name' => 'Acara Privat B',
            'type' => EventType::Wedding,
            'slug' => 'acara-privat-b',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);
        $categoryB = $eventB->guestCategories()->create(['name' => 'VIP B']);
        $guestB = $eventB->guests()->create([
            'category_id' => $categoryB->id,
            'name' => 'Tamu Rahasia B',
            'pax' => 2,
        ]);

        // Tenant A mencoba akses IDOR ke rute tamu & kategori milik Tenant B
        $this->actingAsTenant($userA, $tenantA)
            ->get(route('app.events.guests.index', $eventB))
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->post(route('app.events.guests.store', $eventB), [
                'name' => 'Penyusup',
                'pax' => 1,
            ])
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->put(route('app.events.guests.update', [$eventB, $guestB]), [
                'name' => 'Dibajak',
                'pax' => 1,
                'invite_status' => InviteStatus::Sent->value,
            ])
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->delete(route('app.events.guests.destroy', [$eventB, $guestB]))
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->delete(route('app.events.guest-categories.destroy', [$eventB, $categoryB]))
            ->assertStatus(404);

        // Pastikan data Tenant B tetap utuh
        $this->actingAsTenant($userB, $tenantB);
        $this->assertSame('Tamu Rahasia B', $guestB->fresh()->name);
        $this->assertDatabaseHas('guest_categories', ['id' => $categoryB->id]);
    }
}
