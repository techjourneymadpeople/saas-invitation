<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class MediaFile extends Model
{
    use BelongsToTenant, HasFactory, LogsActivity;

    /**
     * Get activity log options for MediaFile model.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('media')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(function (string $eventName) {
                return match ($eventName) {
                    'created' => "Berkas media '{$this->name}' berhasil diunggah",
                    'updated' => "Informasi berkas media '{$this->name}' diperbarui",
                    'deleted' => "Berkas media '{$this->name}' telah dihapus",
                    default => "Berkas media '{$this->name}' di-{$eventName}",
                };
            });
    }

    protected $fillable = [
        'user_id',
        'tenant_id',
        'name',
        'file_name',
        'disk',
        'path',
        'mime_type',
        'size',
        'size_bytes',
        'width',
        'height',
        'alt_text',
        'usage',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    protected $appends = [
        'url',
        'formatted_size',
        'dimensions',
        'type',
        'category_label',
    ];

    /**
     * Boot model events.
     */
    protected static function booted(): void
    {
        static::deleted(function (MediaFile $media) {
            // Automatically clean up physical file from storage disk upon record deletion
            try {
                if ($media->path && Storage::disk($media->disk)->exists($media->path)) {
                    Storage::disk($media->disk)->delete($media->path);
                }
            } catch (\Throwable $e) {
                \Log::warning("Failed to delete media file from disk [{$media->disk}]: ".$e->getMessage());
            }
        });
    }

    /**
     * User who uploaded this media.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get accessible public URL for the media file.
     */
    public function getUrlAttribute(): string
    {
        if (empty($this->path)) {
            return '';
        }

        try {
            if ($this->disk === 'r2') {
                $r2CustomUrl = config('filesystems.disks.r2.url');
                if (! empty($r2CustomUrl)) {
                    return rtrim($r2CustomUrl, '/').'/'.ltrim($this->path, '/');
                }

                return Storage::disk('r2')->url($this->path);
            }

            // Fallback to local public disk
            return Storage::disk('public')->url($this->path);
        } catch (\Throwable $e) {
            // Safe fallback to asset URL
            return asset('storage/'.ltrim($this->path, '/'));
        }
    }

    /**
     * Get human-readable file size.
     */
    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) $this->size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }

    /**
     * Get image dimensions string (e.g. 1920 x 1080).
     */
    public function getDimensionsAttribute(): ?string
    {
        if ($this->width && $this->height) {
            return "{$this->width} × {$this->height} px";
        }

        return null;
    }

    /**
     * Determine media category ('image', 'video', or 'document').
     */
    public function getTypeAttribute(): string
    {
        $mime = strtolower($this->mime_type ?? '');
        if (str_starts_with($mime, 'image/')) {
            return 'image';
        }
        if (str_starts_with($mime, 'video/')) {
            return 'video';
        }

        return 'document';
    }

    /**
     * Get human-readable Indonesian label for media category.
     */
    public function getCategoryLabelAttribute(): string
    {
        return match ($this->type) {
            'image' => 'Gambar',
            'video' => 'Video',
            default => 'Dokumen',
        };
    }

    public function isImage(): bool
    {
        return $this->type === 'image';
    }

    public function isVideo(): bool
    {
        return $this->type === 'video';
    }

    public function isDocument(): bool
    {
        return $this->type === 'document';
    }
}
