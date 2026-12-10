<?php

namespace App\Models;

use App\Services\InvitationRenderer;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Invitation extends Model
{
    use BelongsToTenant, HasFactory, LogsActivity, SoftDeletes;

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'event_id',
        'template_version_id',
        'title',
        'slug',
        'content',
        'is_published',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'template_version_id' => 'integer',
            'content' => 'array',
            'is_published' => 'boolean',
        ];
    }

    /**
     * Konfigurasi audit log untuk model Invitation.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('invitations')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(function (string $eventName) {
                return match ($eventName) {
                    'created' => "Undangan '{$this->title}' berhasil dibuat",
                    'updated' => "Undangan '{$this->title}' berhasil diperbarui",
                    'deleted' => "Undangan '{$this->title}' telah dihapus",
                    default => "Undangan '{$this->title}' di-{$eventName}",
                };
            });
    }

    protected static function booted(): void
    {
        static::saved(function (Invitation $invitation): void {
            InvitationRenderer::invalidateCache($invitation);
        });

        static::deleted(function (Invitation $invitation): void {
            InvitationRenderer::invalidateCache($invitation);
        });
    }

    /**
     * Acara induk dari undangan ini.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Versi template tertentu yang dipakai oleh undangan ini.
     */
    public function templateVersion(): BelongsTo
    {
        return $this->belongsTo(TemplateVersion::class, 'template_version_id');
    }

    /**
     * Pilihan tema berbasis teks sementara sebelum builder GrapesJS tersedia.
     *
     * @return array<string, string>
     */
    public static function temporaryThemeOptions(): array
    {
        return [
            'classic-gold' => 'Klasik Emas',
            'minimalist-sage' => 'Minimalis Sage',
            'modern-monochrome' => 'Modern Monokrom',
            'islamic-emerald' => 'Islami Zamrud',
        ];
    }
}
