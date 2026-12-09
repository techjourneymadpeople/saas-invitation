<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\GoogleDriveBackupService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    /**
     * Display backup dashboard with list of backup files and storage statuses.
     */
    public function index(GoogleDriveBackupService $googleDrive): View
    {
        $backupPath = storage_path('app/backup');

        // Ensure backup directory exists
        if (! File::isDirectory($backupPath)) {
            File::makeDirectory($backupPath, 0755, true, true);
        }

        $allFiles = File::allFiles($backupPath);
        $backups = [];
        $totalBytes = 0;

        foreach ($allFiles as $file) {
            if ($file->getExtension() === 'zip') {
                $size = $file->getSize();
                $totalBytes += $size;
                $createdAt = Carbon::createFromTimestamp($file->getMTime());

                $backups[] = [
                    'file_name' => $file->getFilename(),
                    'relative_path' => str_replace('\\', '/', substr($file->getRealPath(), strlen($backupPath) + 1)),
                    'size_bytes' => $size,
                    'size_formatted' => $this->formatBytes($size),
                    'created_at' => format_datetime($createdAt),
                    'created_at_human' => $createdAt->diffForHumans(),
                    'timestamp' => $file->getMTime(),
                    'full_path' => $file->getRealPath(),
                ];
            }
        }

        // Sort backups newest first
        usort($backups, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        // Statistical KPI Counters
        $stats = [
            'total_count' => count($backups),
            'total_size' => $this->formatBytes($totalBytes),
            'latest_backup' => ! empty($backups) ? $backups[0]['created_at_human'] : 'Belum Ada',
            'latest_timestamp' => ! empty($backups) ? $backups[0]['created_at'] : '-',
        ];

        // Storage Integration Statuses
        $storageStatuses = [
            'google_drive' => $googleDrive->getStatus(),
            'local' => [
                'status_label' => 'Aktif & Siap Pakai',
                'path' => 'storage/app/backup',
                'description' => 'Seluruh backup ZIP disimpan di storage server dan dapat diunduh langsung.',
            ],
            'r2' => [
                'configured' => ! empty(config('filesystems.disks.r2.bucket')),
                'bucket' => config('filesystems.disks.r2.bucket'),
                'status_label' => ! empty(config('filesystems.disks.r2.bucket')) ? 'Terhubung' : 'Tidak Dikonfigurasi',
            ],
        ];

        return view('admin.backups.index', compact('backups', 'stats', 'storageStatuses'));
    }

    /**
     * Trigger a new Spatie backup process (Database, Assets, or Full).
     */
    public function create(Request $request, GoogleDriveBackupService $googleDrive): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || (! $user->hasRole('super-admin') && ! $user->can('backup-create'))) {
            abort(403, 'Anda tidak memiliki hak akses untuk memicu proses backup.');
        }

        // Mitigate timeout on large database/assets backup execution
        @set_time_limit(300);
        @ignore_user_abort(true);

        $type = $request->input('type', 'all');

        $commandOptions = [
            '--disable-notifications' => true,
        ];

        if ($type === 'db') {
            $commandOptions['--only-db'] = true;
            $typeLabel = 'Database (MySQL)';
        } elseif ($type === 'files') {
            $commandOptions['--only-files'] = true;
            $typeLabel = 'Assets (Media & Uploads)';
        } else {
            $typeLabel = 'Lengkap (Database & Assets)';
        }

        try {
            // Run Spatie backup command
            $exitCode = Artisan::call('backup:run', $commandOptions);
            $output = Artisan::output();

            if ($exitCode !== 0) {
                return redirect()->route('admin.backups.index')
                    ->with('error', 'Proses pembuatan backup gagal: ' . $output);
            }

            // Find the newly generated zip file
            $backupPath = storage_path('app/backup');
            $latestFile = null;
            $latestTime = 0;

            if (File::isDirectory($backupPath)) {
                foreach (File::allFiles($backupPath) as $file) {
                    if ($file->getExtension() === 'zip' && $file->getMTime() > $latestTime) {
                        $latestTime = $file->getMTime();
                        $latestFile = $file;
                    }
                }
            }

            $driveMsg = '';
            // Upload to Google Drive if configured
            if ($latestFile && $googleDrive->isConfigured()) {
                $uploadResult = $googleDrive->upload($latestFile->getRealPath(), $latestFile->getFilename());
                if ($uploadResult['success']) {
                    $driveMsg = ' Serta berhasil diunggah ke Google Drive!';
                } else {
                    $driveMsg = ' (Peringatan Google Drive: ' . $uploadResult['message'] . ')';
                }
            }

            $fileName = $latestFile ? $latestFile->getFilename() : 'backup.zip';

            // Log activity
            activity('backup')
                ->causedBy(auth()->user())
                ->event('created')
                ->withProperties([
                    'type' => $type,
                    'file_name' => $fileName,
                    'size' => $latestFile ? $this->formatBytes($latestFile->getSize()) : '-',
                    'google_drive' => $googleDrive->isConfigured(),
                ])
                ->log("Backup {$typeLabel} berhasil dibuat: {$fileName}");

            return redirect()->route('admin.backups.index')
                ->with('success', "Proses backup {$typeLabel} selesai dibuat. Berkas ZIP tersimpan di local storage.{$driveMsg}");
        } catch (\Throwable $e) {
            return redirect()->route('admin.backups.index')
                ->with('error', 'Terjadi kesalahan saat memproses backup: ' . $e->getMessage());
        }
    }

    /**
     * Download the specified backup ZIP file.
     */
    public function download(string $fileName): BinaryFileResponse|RedirectResponse
    {
        $user = auth()->user();
        if (! $user || (! $user->hasRole('super-admin') && ! $user->can('backup-download'))) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunduh berkas backup.');
        }

        $cleanName = basename($fileName);
        $filePath = $this->findBackupFile($cleanName);

        if (! $filePath || ! file_exists($filePath)) {
            return redirect()->route('admin.backups.index')
                ->with('error', "Berkas backup '{$cleanName}' tidak ditemukan di server.");
        }

        activity('backup')
            ->causedBy(auth()->user())
            ->event('download')
            ->withProperties(['file_name' => $cleanName])
            ->log("Berkas arsip backup '{$cleanName}' diunduh");

        return response()->download($filePath, $cleanName, [
            'Content-Type' => 'application/zip',
        ]);
    }

    /**
     * Delete the specified backup ZIP file from storage.
     */
    public function destroy(string $fileName): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || (! $user->hasRole('super-admin') && ! $user->can('backup-delete'))) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus berkas backup.');
        }

        $cleanName = basename($fileName);
        $filePath = $this->findBackupFile($cleanName);

        if (! $filePath || ! file_exists($filePath)) {
            return redirect()->route('admin.backups.index')
                ->with('error', "Berkas backup '{$cleanName}' tidak ditemukan.");
        }

        try {
            File::delete($filePath);

            activity('backup')
                ->causedBy(auth()->user())
                ->event('deleted')
                ->withProperties(['file_name' => $cleanName])
                ->log("Berkas arsip backup '{$cleanName}' telah dihapus dari server");

            return redirect()->route('admin.backups.index')
                ->with('success', "Berkas backup '{$cleanName}' berhasil dihapus.");
        } catch (\Throwable $e) {
            return redirect()->route('admin.backups.index')
                ->with('error', 'Gagal menghapus berkas backup: ' . $e->getMessage());
        }
    }

    /**
     * Helper to locate a backup file inside storage/app/backup recursively.
     */
    protected function findBackupFile(string $fileName): ?string
    {
        $backupPath = storage_path('app/backup');

        if (! File::isDirectory($backupPath)) {
            return null;
        }

        foreach (File::allFiles($backupPath) as $file) {
            if ($file->getFilename() === $fileName) {
                return $file->getRealPath();
            }
        }

        return null;
    }

    /**
     * Format raw bytes into human readable size string.
     */
    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
