<?php

namespace App\Services;

use App\Models\MediaFile;
use App\Settings\SystemSettings;
use Illuminate\Support\Facades\Storage;

class StorageLimitService
{
    protected SystemSettings $settings;

    public function __construct(SystemSettings $settings)
    {
        $this->settings = $settings;
    }

    /**
     * Get the total storage used in bytes by managed media files.
     */
    public function getCurrentUsageBytes(): int
    {
        return (int) MediaFile::sum('size');
    }

    /**
     * Get the configured total storage limit in bytes.
     */
    public function getStorageLimitBytes(): int
    {
        return (int) ($this->settings->storage_limit_bytes ?? 1073741824); // Default 1GB
    }

    /**
     * Get the maximum allowed size per single uploaded file in bytes.
     */
    public function getMaxUploadFileBytes(): int
    {
        return (int) ($this->settings->max_upload_file_bytes ?? 10485760); // Default 10MB
    }

    /**
     * Get the warning threshold percentage (e.g. 80%).
     */
    public function getWarningThresholdPercent(): int
    {
        return (int) ($this->settings->storage_warning_threshold_percent ?? 80);
    }

    /**
     * Get the current storage usage percentage (0.00% - 100.00%+).
     */
    public function getUsagePercentage(): float
    {
        $limit = $this->getStorageLimitBytes();
        if ($limit <= 0) {
            return 0.0;
        }

        $used = $this->getCurrentUsageBytes();
        return round(($used / $limit) * 100, 2);
    }

    /**
     * Get the remaining available storage in bytes.
     */
    public function getRemainingBytes(): int
    {
        $remaining = $this->getStorageLimitBytes() - $this->getCurrentUsageBytes();
        return max(0, $remaining);
    }

    /**
     * Check if storage has reached or exceeded the warning threshold.
     */
    public function isWarningThresholdReached(): bool
    {
        return $this->getUsagePercentage() >= $this->getWarningThresholdPercent();
    }

    /**
     * Check if total storage capacity is completely exhausted (100%+).
     */
    public function isStorageLimitReached(): bool
    {
        return $this->getCurrentUsageBytes() >= $this->getStorageLimitBytes();
    }

    /**
     * Validate whether a file with given size in bytes is allowed to be uploaded.
     *
     * @param int $fileSizeBytes
     * @param int|null $customMaxFileBytes
     * @return array [allowed => bool, message => ?string]
     */
    public function canUpload(int $fileSizeBytes, ?int $customMaxFileBytes = null): array
    {
        $maxPerFile = $customMaxFileBytes ?? $this->getMaxUploadFileBytes();
        if ($fileSizeBytes > $maxPerFile) {
            return [
                'allowed' => false,
                'message' => 'Ukuran berkas (' . $this->formatBytes($fileSizeBytes) . ') melebihi batas maksimal unggahan yang diizinkan (' . $this->formatBytes($maxPerFile) . ').',
            ];
        }

        $limit = $this->getStorageLimitBytes();
        $used = $this->getCurrentUsageBytes();

        if (($used + $fileSizeBytes) > $limit) {
            return [
                'allowed' => false,
                'message' => 'Kapasitas penyimpanan aplikasi telah penuh (' . $this->formatBytes($used) . ' dari ' . $this->formatBytes($limit) . '). Unggahan baru ditolak.',
            ];
        }

        return [
            'allowed' => true,
            'message' => null,
        ];
    }

    /**
     * Get a comprehensive summary of storage metrics for UI display.
     */
    public function getStorageSummary(): array
    {
        $usedBytes = $this->getCurrentUsageBytes();
        $limitBytes = $this->getStorageLimitBytes();
        $remainingBytes = $this->getRemainingBytes();
        $percentage = $this->getUsagePercentage();
        $warningThreshold = $this->getWarningThresholdPercent();

        $status = 'normal';
        $statusLabel = 'Optimal';
        $statusColor = 'emerald';

        if ($percentage >= 100) {
            $status = 'danger';
            $statusLabel = 'Kapasitas Penuh';
            $statusColor = 'rose';
        } elseif ($percentage >= $warningThreshold) {
            $status = 'warning';
            $statusLabel = 'Mendekati Batas';
            $statusColor = 'amber';
        }

        return [
            'used_bytes' => $usedBytes,
            'used_formatted' => $this->formatBytes($usedBytes),
            'limit_bytes' => $limitBytes,
            'limit_formatted' => $this->formatBytes($limitBytes),
            'remaining_bytes' => $remainingBytes,
            'remaining_formatted' => $this->formatBytes($remainingBytes),
            'max_file_bytes' => $this->getMaxUploadFileBytes(),
            'max_file_formatted' => $this->formatBytes($this->getMaxUploadFileBytes()),
            'percentage' => $percentage,
            'warning_threshold' => $warningThreshold,
            'is_warning' => $percentage >= $warningThreshold,
            'is_full' => $percentage >= 100,
            'status' => $status,
            'status_label' => $statusLabel,
            'status_color' => $statusColor,
            'active_disk' => $this->settings->active_storage_disk ?? 'public',
            'total_files_count' => MediaFile::count(),
        ];
    }

    /**
     * Format raw bytes into human readable size string.
     */
    public function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
