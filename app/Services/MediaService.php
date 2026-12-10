<?php

namespace App\Services;

use App\Models\MediaFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaService
{
    public const MAX_IMAGE_BYTES = 10 * 1024 * 1024;    // 10 MB

    public const MAX_VIDEO_BYTES = 100 * 1024 * 1024;  // 100 MB

    public const MAX_DOCUMENT_BYTES = 10 * 1024 * 1024; // 10 MB

    public const MAX_AUDIO_BYTES = 15 * 1024 * 1024; // 15 MB

    public const ALLOWED_IMAGE_EXTENSIONS = ['jpeg', 'jpg', 'png', 'gif', 'webp', 'svg', 'avif'];

    public const ALLOWED_VIDEO_EXTENSIONS = ['mp4', 'webm', 'mov', 'avi', 'mkv', 'ogg'];

    public const ALLOWED_AUDIO_EXTENSIONS = ['mp3', 'wav', 'm4a', 'aac', 'ogg'];

    public const ALLOWED_DOCUMENT_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip', 'rar', '7z',
    ];

    public const DANGEROUS_EXTENSIONS = ['exe', 'bat', 'cmd', 'sh', 'php', 'phtml', 'cgi', 'pl', 'py', 'js', 'vbs', 'msi', 'dll', 'com'];

    /**
     * Determine media category ('image', 'video', or 'document') from uploaded file.
     */
    public function detectCategory(UploadedFile $file): ?string
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = strtolower($file->getMimeType() ?? '');

        // Immediately reject dangerous executable extensions
        if (in_array($ext, self::DANGEROUS_EXTENSIONS, true)) {
            return null;
        }

        if (in_array($ext, self::ALLOWED_IMAGE_EXTENSIONS, true) || str_starts_with($mime, 'image/')) {
            return 'image';
        }

        if (in_array($ext, self::ALLOWED_AUDIO_EXTENSIONS, true) || str_starts_with($mime, 'audio/')) {
            return 'audio';
        }

        if (in_array($ext, self::ALLOWED_VIDEO_EXTENSIONS, true) || str_starts_with($mime, 'video/')) {
            return 'video';
        }

        if (in_array($ext, self::ALLOWED_DOCUMENT_EXTENSIONS, true)) {
            return 'document';
        }

        return null;
    }

    /**
     * Get maximum allowed bytes for a given category.
     */
    public function getMaxBytesForCategory(string $category): int
    {
        return match ($category) {
            'video' => self::MAX_VIDEO_BYTES,
            'audio' => self::MAX_AUDIO_BYTES,
            'document' => self::MAX_DOCUMENT_BYTES,
            default => self::MAX_IMAGE_BYTES,
        };
    }

    /**
     * Determine if Cloudflare R2 is properly configured in environment.
     */
    public function isR2Configured(): bool
    {
        $key = config('filesystems.disks.r2.key');
        $secret = config('filesystems.disks.r2.secret');
        $bucket = config('filesystems.disks.r2.bucket');

        return ! empty($key) && ! empty($secret) && ! empty($bucket);
    }

    /**
     * Get the active storage disk ('r2' or fallback to 'public').
     */
    public function getActiveDisk(): string
    {
        return $this->isR2Configured() ? 'r2' : 'public';
    }

    /**
     * Get storage status information for UI display.
     */
    public function getStorageInfo(): array
    {
        $isR2 = $this->isR2Configured();

        return [
            'is_r2' => $isR2,
            'disk' => $isR2 ? 'r2' : 'public',
            'name' => $isR2 ? 'Cloudflare R2' : 'Storage Lokal (Public)',
            'description' => $isR2
                ? 'Penyimpanan cloud Cloudflare R2 aktif terhubung.'
                : 'Cloudflare R2 belum dihubungkan. File otomatis disimpan di Storage Public lokal.',
        ];
    }

    /**
     * Process an uploaded file (image, video, document), optimize or store directly, and persist metadata.
     *
     * @throws \Exception
     */
    public function processAndStore(UploadedFile $file, ?int $userId = null, ?string $altText = null, string $usage = 'general'): MediaFile
    {
        $category = $this->detectCategory($file);
        if (! $category) {
            throw new \Exception('Format berkas tidak didukung. Format yang diizinkan: Gambar (maks 10MB), Video (maks 100MB), atau Dokumen (maks 10MB).');
        }

        $maxCategoryBytes = $this->getMaxBytesForCategory($category);
        if ($file->getSize() > $maxCategoryBytes) {
            $limitLabel = $category === 'video' ? '100MB' : '10MB';
            throw new \Exception("Ukuran berkas {$category} melebihi batas maksimal {$limitLabel}.");
        }

        // Enforce backend storage capacity limits
        $storageService = app(StorageLimitService::class);
        $check = $storageService->canUpload($file->getSize(), $maxCategoryBytes);
        if (! $check['allowed']) {
            throw new \Exception($check['message']);
        }

        $originalName = $file->getClientOriginalName();
        $rawFilename = pathinfo($originalName, PATHINFO_FILENAME);
        $originalExt = strtolower($file->getClientOriginalExtension());
        $cleanSlug = Str::slug($rawFilename) ?: 'media';
        $randomSuffix = Str::random(6);
        $folder = 'media/'.date('Y/m');

        $width = null;
        $height = null;

        if ($category === 'image') {
            $isSvg = $originalExt === 'svg' || $file->getMimeType() === 'image/svg+xml';

            if ($isSvg) {
                // Keep SVG vector format intact after sanitizing malicious tags and XXE payloads
                $fileName = "{$cleanSlug}-{$randomSuffix}.svg";
                $mimeType = 'image/svg+xml';
                $rawSvgData = file_get_contents($file->getRealPath());
                $fileData = $this->sanitizeSvg($rawSvgData);

                // Attempt to parse width and height from SVG xml attributes
                try {
                    $xml = simplexml_load_string($fileData);
                    if ($xml && isset($xml->attributes()->viewBox)) {
                        $viewBox = explode(' ', (string) $xml->attributes()->viewBox);
                        if (count($viewBox) === 4) {
                            $width = (int) $viewBox[2];
                            $height = (int) $viewBox[3];
                        }
                    } elseif ($xml && isset($xml->attributes()->width) && isset($xml->attributes()->height)) {
                        $width = (int) $xml->attributes()->width;
                        $height = (int) $xml->attributes()->height;
                    }
                } catch (\Throwable $e) {
                    // Ignore XML parsing errors for SVGs
                }
            } else {
                // Convert raster image (JPEG, PNG, GIF, BMP, WEBP) to optimized WebP
                $fileData = $this->convertToWebp($file, $width, $height);
                $fileName = "{$cleanSlug}-{$randomSuffix}.webp";
                $mimeType = 'image/webp';
            }
        } elseif ($category === 'video') {
            $fileName = "{$cleanSlug}-{$randomSuffix}.".($originalExt ?: 'mp4');
            $mimeType = $file->getMimeType() ?: 'video/mp4';
            $fileData = file_get_contents($file->getRealPath());
        } elseif ($category === 'audio') {
            $fileName = "{$cleanSlug}-{$randomSuffix}.".($originalExt ?: 'mp3');
            $mimeType = $file->getMimeType() ?: 'audio/mpeg';
            $fileData = file_get_contents($file->getRealPath());
        } else {
            // Document
            $fileName = "{$cleanSlug}-{$randomSuffix}.".($originalExt ?: 'pdf');
            $mimeType = $file->getMimeType() ?: 'application/octet-stream';
            $fileData = file_get_contents($file->getRealPath());
        }

        $path = "{$folder}/{$fileName}";
        $targetDisk = $this->getActiveDisk();

        // Attempt upload to target disk (R2 if configured, else public)
        try {
            Storage::disk($targetDisk)->put($path, $fileData, 'public');
        } catch (\Throwable $e) {
            Log::warning("Failed to store media file on target disk [{$targetDisk}]: ".$e->getMessage());

            // If R2 failed, fallback to public disk
            if ($targetDisk !== 'public') {
                $targetDisk = 'public';
                Storage::disk('public')->put($path, $fileData, 'public');
            } else {
                throw $e;
            }
        }

        $byteSize = strlen($fileData);

        return MediaFile::create([
            'user_id' => $userId,
            'name' => ucwords(str_replace(['-', '_'], ' ', $rawFilename)),
            'file_name' => $fileName,
            'disk' => $targetDisk,
            'path' => $path,
            'mime_type' => $mimeType,
            'size' => $byteSize,
            'size_bytes' => $byteSize,
            'width' => $width,
            'height' => $height,
            'alt_text' => $altText ?: $rawFilename,
            'usage' => $usage,
        ]);
    }

    /**
     * Convert an uploaded raster image to WebP using PHP GD with transparency support.
     *
     * @return string Binary WebP data
     *
     * @throws \Exception
     */
    protected function convertToWebp(UploadedFile $file, ?int &$width = null, ?int &$height = null): string
    {
        $rawPath = $file->getRealPath();
        $sourceData = file_get_contents($rawPath);

        // Suppress GD warnings on slightly corrupted images and attempt creation
        $image = @imagecreatefromstring($sourceData);

        if (! $image) {
            throw new \Exception('Format gambar tidak didukung atau file gambar rusak.');
        }

        $width = imagesx($image);
        $height = imagesy($image);

        // Enable alpha blending and preserve full alpha channel
        imagealphablending($image, false);
        imagesavealpha($image, true);

        // Convert to WebP binary via output buffering with high quality (85)
        ob_start();
        $success = imagewebp($image, null, 85);
        $webpData = ob_get_clean();

        imagedestroy($image);

        if (! $success || empty($webpData)) {
            // Fallback: return original data if imagewebp failed
            return $sourceData;
        }

        return $webpData;
    }

    /**
     * Sanitize SVG content to prevent Stored XSS and XML External Entity (XXE) injection.
     */
    public function sanitizeSvg(string $svg): string
    {
        // 1. Strip XML DOCTYPE and ENTITY declarations to mitigate XXE
        $svg = preg_replace('/<!DOCTYPE[^>]*>/i', '', $svg);
        $svg = preg_replace('/<!ENTITY[^>]*>/i', '', $svg);

        // 2. Strip <script>...</script> tags entirely
        $svg = preg_replace('/<\s*script[^>]*>.*?<\s*\/\s*script\s*>/is', '', $svg);
        $svg = preg_replace('/<\s*script[^>]*>/i', '', $svg);

        // 3. Strip <foreignObject>...</foreignObject> tags
        $svg = preg_replace('/<\s*foreignObject[^>]*>.*?<\s*\/\s*foreignObject\s*>/is', '', $svg);

        // 4. Strip inline event handlers (onload, onclick, onerror, etc.)
        $svg = preg_replace('/\s+on[a-z]+\s*=\s*(["\'][^"\']*["\']|[^\s>]+)/i', '', $svg);

        // 5. Strip javascript: and data:text/html URIs in href, xlink:href, etc.
        $svg = preg_replace('/(href|xlink:href)\s*=\s*["\']\s*(javascript:|data:text\/html)[^"\']*["\']/i', '$1="#"', $svg);

        return $svg;
    }

    /**
     * Delete a media file record and its physical storage file.
     */
    public function delete(MediaFile $media): bool
    {
        return $media->delete();
    }
}
