<?php

/**
 * Skrip uji beban & pengukuran performa sederhana untuk SaaS Undangan Digital.
 *
 * Mode 1 (Benchmark lokal in-memory tanpa mengubah DB produksi):
 *   php scripts/load-test.php
 *
 * Mode 2 (Uji beban HTTP concurrent ke server lokal/staging):
 *   php scripts/load-test.php --url=http://127.0.0.1:8000/undangan-anda --requests=100 --concurrency=10
 */

declare(strict_types=1);
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\GiftAccountType;
use App\Enums\GuestImportStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Enums\WishStatus;
use App\Models\Event;
use App\Models\GiftAccount;
use App\Models\GuestImport;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Template;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Wish;
use App\Services\GuestImportService;
use App\Services\InvitationRenderer;
use App\Support\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

$options = getopt('', ['url::', 'requests::', 'concurrency::']);

if (! empty($options['url'])) {
    $url = (string) $options['url'];
    $totalRequests = max(1, (int) ($options['requests'] ?? 50));
    $concurrency = max(1, min($totalRequests, (int) ($options['concurrency'] ?? 10)));

    echo "Menjalankan uji beban HTTP: {$totalRequests} request ({$concurrency} concurrent) ke {$url}\n";

    $latencies = [];
    $statusCounts = [];
    $startAll = microtime(true);

    for ($offset = 0; $offset < $totalRequests; $offset += $concurrency) {
        $batchSize = min($concurrency, $totalRequests - $offset);
        $mh = curl_multi_init();
        $handles = [];

        for ($i = 0; $i < $batchSize; $i++) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_FOLLOWLOCATION => false,
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[] = $ch;
        }

        do {
            $status = curl_multi_exec($mh, $active);
            if ($active) {
                curl_multi_select($mh);
            }
        } while ($active && $status === CURLM_OK);

        foreach ($handles as $ch) {
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $timeMs = round((float) curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000, 2);
            $statusCounts[$code] = ($statusCounts[$code] ?? 0) + 1;
            $latencies[] = $timeMs;
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }

        curl_multi_close($mh);
    }

    $totalDuration = max(0.001, microtime(true) - $startAll);
    sort($latencies);
    $count = count($latencies);
    $p50 = $latencies[(int) floor($count * 0.50)] ?? 0;
    $p95 = $latencies[(int) floor($count * 0.95)] ?? 0;
    $rps = round($totalRequests / $totalDuration, 2);

    echo 'Total waktu : '.round($totalDuration, 2)." s ({$rps} req/s)\n";
    echo "Latensi p50 : {$p50} ms | p95: {$p95} ms\n";
    echo 'Status HTTP : '.json_encode($statusCounts)."\n";

    exit(0);
}

// Mode 1: Benchmark query & waktu eksekusi pada SQLite :memory:
require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

config([
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => ':memory:',
    'cache.default' => 'array',
]);

Artisan::call('migrate', ['--force' => true]);
Artisan::call('db:seed', ['--class' => 'RolePermissionSeeder', '--force' => true]);
Artisan::call('db:seed', ['--class' => 'PlanSeeder', '--force' => true]);
Artisan::call('db:seed', ['--class' => 'TemplateSampleSeeder', '--force' => true]);

$user = User::factory()->create();
$tenant = Tenant::create([
    'name' => 'Bench Tenant',
    'slug' => 'bench-tenant',
    'type' => TenantType::Personal,
    'owner_id' => $user->id,
    'status' => TenantStatus::Active,
]);
$tenant->users()->attach($user->id);
app(TenantContext::class)->set($tenant);

$template = Template::where('slug', 'klasik-emas')->firstOrFail();
$event = Event::create([
    'name' => 'Benchmark Pernikahan',
    'type' => EventType::Wedding,
    'slug' => 'bench-event',
    'timezone' => 'Asia/Jakarta',
    'starts_at' => now()->addDays(15),
    'status' => EventStatus::Published,
]);
$event->sessions()->create([
    'title' => 'Akad Nikah',
    'starts_at' => now()->addDays(15),
    'venue_name' => 'Masjid Agung',
    'sort' => 1,
]);
$invitation = $event->invitations()->create([
    'title' => 'Undangan Benchmark',
    'slug' => 'undangan-bench',
    'template_version_id' => $template->current_version_id,
    'content' => [
        'couple' => ['names' => 'Rina & Budi'],
        'event' => ['title' => 'Akad & Resepsi', 'starts_at' => now()->addDays(15)->toIso8601String(), 'location' => 'Jakarta'],
    ],
    'is_published' => true,
]);

for ($i = 1; $i <= 10; $i++) {
    Wish::create([
        'event_id' => $event->id,
        'invitation_id' => $invitation->id,
        'author_name' => "Tamu {$i}",
        'message' => 'Selamat menempuh hidup baru.',
        'status' => WishStatus::Approved,
    ]);
}

GiftAccount::create([
    'event_id' => $event->id,
    'type' => GiftAccountType::Bank,
    'provider' => 'BCA',
    'account_number' => '1234567890',
    'account_name' => 'Rina & Budi',
    'is_active' => true,
]);

// 1. Ukur render undangan publik (cache miss vs cache hit)
$httpKernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

InvitationRenderer::invalidateCache($invitation);
DB::flushQueryLog();
DB::enableQueryLog();
$t0 = microtime(true);
$res1 = $httpKernel->handle(Request::create('/undangan-bench', 'GET'));
$missMs = round((microtime(true) - $t0) * 1000, 2);
$missQueries = count(DB::getQueryLog());

DB::flushQueryLog();
$t1 = microtime(true);
$res2 = $httpKernel->handle(Request::create('/undangan-bench', 'GET'));
$hitMs = round((microtime(true) - $t1) * 1000, 2);
$hitQueries = count(DB::getQueryLog());

// 2. Ukur import 200 tamu CSV (1 chunk)
$csvLines = ["nama,kategori,telepon,email,pax\n"];
for ($i = 1; $i <= 200; $i++) {
    $csvLines[] = "Tamu Import {$i},VIP,08120000{$i},tamu{$i}@example.com,2\n";
}
$csvPath = sys_get_temp_dir().'/bench_guests_200.csv';
file_put_contents($csvPath, implode('', $csvLines));

$import = GuestImport::create([
    'tenant_id' => $tenant->id,
    'event_id' => $event->id,
    'user_id' => $user->id,
    'file_name' => 'bench_guests_200.csv',
    'file_path' => 'imports/bench.csv',
    'status' => GuestImportStatus::Queued,
    'total_rows' => 200,
]);

Storage::fake('local');
Storage::disk('local')->put('imports/bench.csv', file_get_contents($csvPath));

// Pakai paket dengan kuota 1000 tamu untuk benchmark 200 baris
$proPlan = Plan::where('slug', 'wo-pro')->firstOrFail();
Subscription::create([
    'tenant_id' => $tenant->id,
    'plan_id' => $proPlan->id,
    'status' => SubscriptionStatus::Active,
    'starts_at' => now()->subDay(),
    'ends_at' => now()->addDays(30),
]);

DB::flushQueryLog();
$t2 = microtime(true);
app(GuestImportService::class)->processImport($import);
$importMs = round((microtime(true) - $t2) * 1000, 2);
$importQueries = count(DB::getQueryLog());
@unlink($csvPath);

echo "=== Hasil Benchmark Lokal (Sesudah Optimasi) ===\n";
echo "Undangan Publik (Cache Miss): {$missQueries} query, {$missMs} ms (HTTP {$res1->getStatusCode()})\n";
echo "Undangan Publik (Cache Hit) : {$hitQueries} query, {$hitMs} ms (HTTP {$res2->getStatusCode()})\n";
echo "Import Tamu 200 Baris       : {$importQueries} query, {$importMs} ms (Imported: {$import->fresh()->imported_count})\n";
