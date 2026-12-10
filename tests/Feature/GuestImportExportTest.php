<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\GuestImportStatus;
use App\Exports\GuestsExport;
use App\Jobs\ProcessGuestImportJob;
use App\Models\Event;
use App\Models\GuestImport;
use App\Support\SpreadsheetHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class GuestImportExportTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_csv_import_upload_preview_confirm_queue_and_duplicate_prevention(): void
    {
        Storage::fake('local');

        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($user, $tenant);

        $event = Event::create([
            'name' => 'Acara Import',
            'type' => EventType::Wedding,
            'slug' => 'acara-import',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);

        // Tamu eksisting untuk uji pencegahan duplikat
        $event->guests()->create([
            'name' => 'Tamu Lama',
            'email' => 'lama@example.com',
            'phone' => '0811111111',
            'pax' => 1,
        ]);

        $csvContent = implode("\n", [
            'nama,kategori,telepon,email,pax',
            'Budi Santoso,VIP,08123456789,budi@example.com,2',
            'Siti Aminah,Keluarga,08987654321,siti@example.com,1',
            'Duplikat Eksisting,Teman,0855555555,lama@example.com,1',
            'Duplikat Internal,Teman,08123456789,budi2@example.com,1',
            'Baris Gagal,Teman,0822222222,bukan-email,0',
        ]);

        $file = UploadedFile::fake()->createWithContent('tamu.csv', $csvContent);

        // 1. Unggah & pratinjau
        $uploadResponse = $this->actingAsTenant($user, $tenant)
            ->post(route('app.events.guests.import.upload', $event), ['file' => $file]);
        $uploadResponse->assertSessionHasNoErrors();
        $uploadResponse->assertStatus(302);

        $import = GuestImport::first();
        $this->assertNotNull($import);
        $this->assertSame(GuestImportStatus::PendingPreview, $import->status);
        $this->assertSame(5, $import->total_rows);
        $this->assertSame(2, $import->skipped_count);
        $this->assertSame(1, $import->failed_count);
        $uploadResponse->assertRedirect(route('app.events.guests.import.show', [$event, $import]));

        // Pastikan halaman pratinjau tampil
        $this->actingAsTenant($user, $tenant)
            ->get(route('app.events.guests.import.show', [$event, $import]))
            ->assertStatus(200)
            ->assertSee('Konfirmasi &amp; Proses Import', false)
            ->assertSee('Budi Santoso');

        // 2. Konfirmasi -> diproses via queue (sync di testing)
        $this->actingAsTenant($user, $tenant)
            ->post(route('app.events.guests.import.confirm', [$event, $import]))
            ->assertRedirect(route('app.events.guests.import.show', [$event, $import]));

        $import->refresh();
        $this->assertSame(GuestImportStatus::Completed, $import->status);
        $this->assertSame(2, $import->imported_count);
        $this->assertSame(2, $import->skipped_count);
        $this->assertSame(1, $import->failed_count);

        // 1 tamu lama + 2 tamu baru = 3 tamu total
        $this->assertSame(3, $event->guests()->count());
        $this->assertDatabaseHas('guest_categories', [
            'tenant_id' => $tenant->id,
            'event_id' => $event->id,
            'name' => 'VIP',
        ]);

        // 3. Uji idempotensi job (jalankan ulang tidak menambah data)
        ProcessGuestImportJob::dispatchSync($import->id, $tenant->id);
        $this->assertSame(3, $event->guests()->count());
    }

    public function test_excel_and_pdf_export_work_with_csv_formula_injection_protection(): void
    {
        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($user, $tenant);

        $event = Event::create([
            'name' => 'Acara Ekspor',
            'type' => EventType::Corporate,
            'slug' => 'acara-ekspor',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Published,
        ]);

        $dangerousGuest = $event->guests()->create([
            'name' => "=CMD|'/C calc'!A0",
            'phone' => '+628123456789',
            'email' => '@malicious@example.com',
            'pax' => 2,
        ]);

        // Verifikasi proteksi formula injection pada GuestsExport & SpreadsheetHelper
        $export = new GuestsExport($event, $event->slug);
        $mapped = $export->map($dangerousGuest);

        $this->assertSame("'=CMD|'/C calc'!A0", $mapped[0]);
        $this->assertSame("'+628123456789", $mapped[2]);
        $this->assertSame("'@malicious@example.com", $mapped[3]);
        $this->assertSame("'-1+1", SpreadsheetHelper::escapeFormula('-1+1'));

        // Verifikasi endpoint ekspor Excel
        $excelResponse = $this->actingAsTenant($user, $tenant)
            ->get(route('app.events.guests.export.excel', $event));
        $excelResponse->assertStatus(200);
        $this->assertStringContainsString('.xlsx', (string) $excelResponse->headers->get('content-disposition'));

        // Verifikasi endpoint ekspor PDF
        $pdfResponse = $this->actingAsTenant($user, $tenant)
            ->get(route('app.events.guests.export.pdf', $event));
        $pdfResponse->assertStatus(200);
        $this->assertSame('application/pdf', $pdfResponse->headers->get('content-type'));
    }

    public function test_import_validation_and_role_authorization(): void
    {
        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($user, $tenant);

        $event = Event::create([
            'name' => 'Acara Validasi',
            'type' => EventType::Wedding,
            'slug' => 'acara-validasi',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);

        // Ekstensi file tidak didukung ditolak
        $badFile = UploadedFile::fake()->create('malware.exe', 10);
        $this->actingAsTenant($user, $tenant)
            ->post(route('app.events.guests.import.upload', $event), ['file' => $badFile])
            ->assertSessionHasErrors(['file']);

        // Checkin operator tidak punya izin import atau ekspor (403)
        ['user' => $operator, 'tenant' => $tenantOp] = $this->createTenantWithUser([], [], 'checkin-operator');
        $this->actingAsTenant($operator, $tenantOp);
        $eventOp = Event::create([
            'name' => 'Acara Operator',
            'type' => EventType::Wedding,
            'slug' => 'acara-operator',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);

        $this->actingAsTenant($operator, $tenantOp)
            ->get(route('app.events.guests.import.index', $eventOp))
            ->assertStatus(403);

        $this->actingAsTenant($operator, $tenantOp)
            ->get(route('app.events.guests.export.excel', $eventOp))
            ->assertStatus(403);
    }

    public function test_tenant_a_cannot_access_tenant_b_import_or_export_routes(): void
    {
        Storage::fake('local');

        ['user' => $userA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser();

        $this->actingAsTenant($userB, $tenantB);
        $eventB = Event::create([
            'name' => 'Acara Rahasia B',
            'type' => EventType::Wedding,
            'slug' => 'acara-import-b',
            'timezone' => 'Asia/Jakarta',
            'status' => EventStatus::Draft,
        ]);
        $importB = GuestImport::create([
            'event_id' => $eventB->id,
            'user_id' => $userB->id,
            'file_name' => 'rahasia.csv',
            'file_path' => 'imports/guests/'.$tenantB->id.'/rahasia.csv',
            'status' => GuestImportStatus::PendingPreview,
            'total_rows' => 1,
        ]);

        $this->actingAsTenant($userA, $tenantA)
            ->get(route('app.events.guests.import.index', $eventB))
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->get(route('app.events.guests.import.show', [$eventB, $importB]))
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->post(route('app.events.guests.import.confirm', [$eventB, $importB]))
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->get(route('app.events.guests.export.excel', $eventB))
            ->assertStatus(404);

        $this->actingAsTenant($userA, $tenantA)
            ->get(route('app.events.guests.export.pdf', $eventB))
            ->assertStatus(404);
    }
}
