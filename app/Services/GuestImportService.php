<?php

namespace App\Services;

use App\Enums\GuestImportStatus;
use App\Enums\InviteStatus;
use App\Imports\GuestSpreadsheetReader;
use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestCategory;
use App\Models\GuestImport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class GuestImportService
{
    public const CHUNK_SIZE = 200;

    /**
     * Baca dan normalisasi baris dari berkas CSV/XLSX.
     *
     * @return list<array{row: int, name: string, category: string, phone: string, email: string, pax: mixed}>
     */
    public function parseRows(string $absolutePath): array
    {
        $sheets = Excel::toArray(new GuestSpreadsheetReader, $absolutePath);
        $rawRows = $sheets[0] ?? [];
        $parsed = [];

        foreach ($rawRows as $index => $raw) {
            if (! is_array($raw)) {
                continue;
            }

            $normalized = [];
            foreach ($raw as $key => $value) {
                $normalized[strtolower(trim((string) $key))] = is_string($value) ? trim($value) : $value;
            }

            $name = (string) ($normalized['name'] ?? $normalized['nama'] ?? '');
            $category = (string) ($normalized['category'] ?? $normalized['kategori'] ?? '');
            $phone = (string) ($normalized['phone'] ?? $normalized['telepon'] ?? $normalized['no_hp'] ?? $normalized['whatsapp'] ?? '');
            $email = (string) ($normalized['email'] ?? '');
            $pax = $normalized['pax'] ?? $normalized['jumlah'] ?? 1;

            // Lewati baris yang seluruh kolomnya kosong
            if ($name === '' && $category === '' && $phone === '' && $email === '') {
                continue;
            }

            $parsed[] = [
                'row' => $index + 2, // Baris 1 adalah header
                'name' => $name,
                'category' => $category,
                'phone' => $phone,
                'email' => $email,
                'pax' => ($pax === '' || $pax === null) ? 1 : $pax,
            ];
        }

        return $parsed;
    }

    /**
     * Bangun pratinjau baris dan laporan validasi/duplikat sebelum konfirmasi.
     *
     * @return array{
     *   total_rows: int,
     *   valid_count: int,
     *   skipped_count: int,
     *   failed_count: int,
     *   preview_rows: list<array<string, mixed>>,
     *   errors: list<array<string, mixed>>
     * }
     */
    public function buildPreview(Event $event, string $absolutePath): array
    {
        $rows = $this->parseRows($absolutePath);
        $existingKeys = $this->loadExistingDuplicateKeys($event);
        $seenInFile = ['emails' => [], 'phones' => [], 'names' => []];

        $validCount = 0;
        $skippedCount = 0;
        $failedCount = 0;
        $previewRows = [];
        $errors = [];

        foreach ($rows as $row) {
            $evaluation = $this->evaluateRow($row, $existingKeys, $seenInFile);

            if ($evaluation['status'] === 'valid') {
                $validCount++;
                $this->recordDuplicateKeys($row, $seenInFile);
            } elseif ($evaluation['status'] === 'skipped') {
                $skippedCount++;
                $errors[] = [
                    'row' => $row['row'],
                    'name' => $row['name'],
                    'status' => 'skipped',
                    'reason' => $evaluation['reason'],
                ];
            } else {
                $failedCount++;
                $errors[] = [
                    'row' => $row['row'],
                    'name' => $row['name'],
                    'status' => 'failed',
                    'reason' => $evaluation['reason'],
                ];
            }

            if (count($previewRows) < 50) {
                $previewRows[] = array_merge($row, [
                    'status' => $evaluation['status'],
                    'reason' => $evaluation['reason'],
                ]);
            }
        }

        return [
            'total_rows' => count($rows),
            'valid_count' => $validCount,
            'skipped_count' => $skippedCount,
            'failed_count' => $failedCount,
            'preview_rows' => $previewRows,
            'errors' => $errors,
        ];
    }

    /**
     * Proses import tamu per chunk secara idempoten dengan tenant_id eksplisit.
     */
    public function processImport(GuestImport $import): void
    {
        if ($import->status === GuestImportStatus::Completed) {
            return;
        }

        $import->forceFill([
            'status' => GuestImportStatus::Processing,
            'started_at' => now(),
        ])->save();

        $absolutePath = Storage::disk('local')->path($import->file_path);
        $rows = $this->parseRows($absolutePath);

        /** @var Event $event */
        $event = Event::withoutGlobalScopes()
            ->where('tenant_id', $import->tenant_id)
            ->findOrFail($import->event_id);

        $existingKeys = $this->loadExistingDuplicateKeys($event);
        $categoryCache = GuestCategory::withoutGlobalScopes()
            ->where('tenant_id', $import->tenant_id)
            ->where('event_id', $event->id)
            ->pluck('id', 'name')
            ->all();

        $importedCount = 0;
        $skippedCount = 0;
        $failedCount = 0;
        $errors = [];
        $remainingQuota = app(QuotaService::class)->remainingGuestQuota($event);

        foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
            DB::transaction(function () use (
                $chunk,
                $event,
                $import,
                &$existingKeys,
                &$categoryCache,
                &$importedCount,
                &$skippedCount,
                &$failedCount,
                &$errors,
                &$remainingQuota,
            ): void {
                $batchInsert = [];
                $now = now();

                foreach ($chunk as $row) {
                    $evaluation = $this->evaluateRow($row, $existingKeys, $existingKeys);

                    if ($evaluation['status'] === 'skipped') {
                        $skippedCount++;
                        $errors[] = [
                            'row' => $row['row'],
                            'name' => $row['name'],
                            'status' => 'skipped',
                            'reason' => $evaluation['reason'],
                        ];

                        continue;
                    }

                    if ($evaluation['status'] === 'failed') {
                        $failedCount++;
                        $errors[] = [
                            'row' => $row['row'],
                            'name' => $row['name'],
                            'status' => 'failed',
                            'reason' => $evaluation['reason'],
                        ];

                        continue;
                    }

                    if ($remainingQuota !== null && $remainingQuota <= 0) {
                        $failedCount++;
                        $errors[] = [
                            'row' => $row['row'],
                            'name' => $row['name'],
                            'status' => 'failed',
                            'reason' => 'Kuota tamu paket telah penuh.',
                        ];

                        continue;
                    }

                    $categoryId = null;
                    if ($row['category'] !== '') {
                        $categoryName = $row['category'];
                        if (! isset($categoryCache[$categoryName])) {
                            $category = GuestCategory::firstOrCreate(
                                [
                                    'tenant_id' => $import->tenant_id,
                                    'event_id' => $event->id,
                                    'name' => $categoryName,
                                ],
                                ['color' => '#00B7FF']
                            );
                            $categoryCache[$categoryName] = $category->id;
                        }
                        $categoryId = $categoryCache[$categoryName];
                    }

                    $batchInsert[] = [
                        'tenant_id' => $import->tenant_id,
                        'event_id' => $event->id,
                        'category_id' => $categoryId,
                        'name' => $row['name'],
                        'phone' => $row['phone'] !== '' ? $row['phone'] : null,
                        'email' => $row['email'] !== '' ? strtolower($row['email']) : null,
                        'pax' => (int) $row['pax'],
                        'code' => Str::random(10),
                        'invite_status' => InviteStatus::Pending->value,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    if ($remainingQuota !== null) {
                        $remainingQuota--;
                    }

                    $this->recordDuplicateKeys($row, $existingKeys);
                    $importedCount++;
                }

                if ($batchInsert !== []) {
                    $codes = array_column($batchInsert, 'code');
                    // Pastikan tidak ada bentrok kode dengan database dalam 1 query batch
                    $collisions = Guest::withoutGlobalScopes()
                        ->withTrashed()
                        ->whereIn('code', $codes)
                        ->pluck('code')
                        ->all();

                    if ($collisions !== []) {
                        $collisionMap = array_flip($collisions);
                        foreach ($batchInsert as &$item) {
                            if (isset($collisionMap[$item['code']])) {
                                $item['code'] = Guest::generateUniqueCode();
                            }
                        }
                        unset($item);
                    }

                    Guest::insert($batchInsert);
                }
            });
        }

        $import->forceFill([
            'status' => GuestImportStatus::Completed,
            'total_rows' => count($rows),
            'imported_count' => $importedCount,
            'skipped_count' => $skippedCount,
            'failed_count' => $failedCount,
            'errors' => $errors,
            'completed_at' => now(),
        ])->save();
    }

    /**
     * @param  array{row: int, name: string, category: string, phone: string, email: string, pax: mixed}  $row
     * @param  array{emails: array<string, bool>, phones: array<string, bool>, names: array<string, bool>}  $existingKeys
     * @param  array{emails: array<string, bool>, phones: array<string, bool>, names: array<string, bool>}  $fileKeys
     * @return array{status: 'valid'|'skipped'|'failed', reason: string|null}
     */
    protected function evaluateRow(array $row, array $existingKeys, array $fileKeys): array
    {
        $validator = Validator::make($row, [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'pax' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        if ($validator->fails()) {
            return [
                'status' => 'failed',
                'reason' => implode(' ', $validator->errors()->all()),
            ];
        }

        $email = strtolower($row['email']);
        $phone = $this->normalizePhone($row['phone']);
        $nameKey = strtolower(trim($row['name']));

        if ($email !== '' && (isset($existingKeys['emails'][$email]) || isset($fileKeys['emails'][$email]))) {
            return [
                'status' => 'skipped',
                'reason' => "Duplikat email '{$email}' pada acara ini.",
            ];
        }

        if ($phone !== '' && (isset($existingKeys['phones'][$phone]) || isset($fileKeys['phones'][$phone]))) {
            return [
                'status' => 'skipped',
                'reason' => "Duplikat nomor telepon '{$row['phone']}' pada acara ini.",
            ];
        }

        if ($email === '' && $phone === '' && (isset($existingKeys['names'][$nameKey]) || isset($fileKeys['names'][$nameKey]))) {
            return [
                'status' => 'skipped',
                'reason' => "Duplikat nama tamu '{$row['name']}' pada acara ini.",
            ];
        }

        return [
            'status' => 'valid',
            'reason' => null,
        ];
    }

    /**
     * @return array{emails: array<string, bool>, phones: array<string, bool>, names: array<string, bool>}
     */
    protected function loadExistingDuplicateKeys(Event $event): array
    {
        $keys = ['emails' => [], 'phones' => [], 'names' => []];

        Guest::withoutGlobalScopes()
            ->where('tenant_id', $event->tenant_id)
            ->where('event_id', $event->id)
            ->select(['name', 'phone', 'email'])
            ->chunk(500, function ($guests) use (&$keys): void {
                foreach ($guests as $guest) {
                    if (! empty($guest->email)) {
                        $keys['emails'][strtolower($guest->email)] = true;
                    }
                    if (! empty($guest->phone)) {
                        $normalizedPhone = $this->normalizePhone($guest->phone);
                        if ($normalizedPhone !== '') {
                            $keys['phones'][$normalizedPhone] = true;
                        }
                    }
                    $keys['names'][strtolower(trim($guest->name))] = true;
                }
            });

        return $keys;
    }

    /**
     * @param  array{name: string, phone: string, email: string}  $row
     * @param  array{emails: array<string, bool>, phones: array<string, bool>, names: array<string, bool>}  $keys
     */
    protected function recordDuplicateKeys(array $row, array &$keys): void
    {
        $email = strtolower($row['email']);
        $phone = $this->normalizePhone($row['phone']);
        $nameKey = strtolower(trim($row['name']));

        if ($email !== '') {
            $keys['emails'][$email] = true;
        }
        if ($phone !== '') {
            $keys['phones'][$phone] = true;
        }
        if ($nameKey !== '') {
            $keys['names'][$nameKey] = true;
        }
    }

    protected function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }
}
