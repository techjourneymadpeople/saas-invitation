<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\Guest;
use App\Notifications\GuestRetentionWarningNotification;
use App\Settings\SystemSettings;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class EventRetentionSchedulerTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_daily_retention_schedule_is_registered(): void
    {
        $events = collect(app(Schedule::class)->events());

        $retentionEvent = $events->first(
            fn ($item) => str_contains((string) $item->command, 'events:process-retention')
        );

        $this->assertNotNull($retentionEvent);
        $this->assertSame('0 0 * * *', $retentionEvent->expression);
    }

    public function test_command_marks_expired_events_warns_owner_before_purge_and_deletes_guests_after_retention(): void
    {
        Notification::fake();

        ['user' => $owner, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($owner, $tenant);

        // Acara selesai 6 hari lalu -> sudah expired, masuk jendela peringatan (default 7 hari retensi, 2 hari warning)
        $event = Event::create([
            'name' => 'Acara Retensi',
            'type' => EventType::Wedding,
            'slug' => 'acara-retensi',
            'timezone' => 'Asia/Jakarta',
            'starts_at' => now()->subDays(7),
            'ends_at' => now()->subDays(6),
            'status' => EventStatus::Published,
            'expires_at' => now()->subDays(1),
        ]);

        $guest = $event->guests()->create([
            'name' => 'Tamu Retensi',
            'phone' => '081234567890',
            'pax' => 2,
        ]);

        // Jalankan pertama kali: menandai expired + mengirim notifikasi peringatan, tamu BELUM dihapus
        $this->artisan('events:process-retention')->assertSuccessful();

        $event->refresh();
        $this->assertSame(EventStatus::Expired, $event->status);
        $this->assertNotNull($event->retention_notified_at);
        $this->assertNull($event->guests_purged_at);
        $this->assertDatabaseHas('guests', ['id' => $guest->id]);

        Notification::assertSentTo($owner, GuestRetentionWarningNotification::class);

        // Jalankan lagi saat masih hari ke-6 -> tidak mengirim notifikasi ganda
        Notification::fake();
        $this->artisan('events:process-retention')->assertSuccessful();
        Notification::assertNothingSent();

        // Majukan ends_at menjadi 8 hari lalu (melewati retensi default 7 hari)
        $event->forceFill(['ends_at' => now()->subDays(8)])->save();

        // Jalankan lagi: data tamu dihapus permanen
        $this->artisan('events:process-retention')->assertSuccessful();

        $event->refresh();
        $this->assertNotNull($event->guests_purged_at);
        $this->assertSame(0, Guest::withoutGlobalScopes()->withTrashed()->where('event_id', $event->id)->count());
    }

    public function test_retention_days_are_read_from_settings_or_tenant_config_not_hardcoded(): void
    {
        Notification::fake();

        // Ubah pengaturan sistem menjadi 14 hari
        $settings = app(SystemSettings::class);
        $settings->guest_retention_days = 14;
        $settings->guest_retention_warning_days = 5;
        $settings->save();

        ['user' => $owner, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($owner, $tenant);

        // Acara berakhir 10 hari lalu (lebih dari 7 hari, tapi kurang dari 14 hari)
        $event = Event::create([
            'name' => 'Acara Retensi 14 Hari',
            'type' => EventType::Corporate,
            'slug' => 'acara-retensi-14',
            'timezone' => 'Asia/Jakarta',
            'ends_at' => now()->subDays(10),
            'status' => EventStatus::Expired,
        ]);

        $guest = $event->guests()->create([
            'name' => 'Tamu 14 Hari',
            'pax' => 1,
        ]);

        // Jalankan 2 kali: hanya mengirim warning, tamu TIDAK dihapus karena retensi 14 hari
        $this->artisan('events:process-retention')->assertSuccessful();
        $this->artisan('events:process-retention')->assertSuccessful();

        Notification::assertSentTo($owner, GuestRetentionWarningNotification::class);
        $this->assertNull($event->fresh()->guests_purged_at);
        $this->assertDatabaseHas('guests', ['id' => $guest->id]);
    }
}
