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
        'custom_html',
        'custom_css',
        'ai_preferences',
        'ai_chat_history',
        'ai_generations_used',
        'is_published',
        'preview_token',
        'preview_expires_at',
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
            'ai_preferences' => 'array',
            'ai_chat_history' => 'array',
            'ai_generations_used' => 'integer',
            'is_published' => 'boolean',
            'preview_expires_at' => 'datetime',
        ];
    }

    /**
     * Periksa apakah token preview valid dan belum kedaluwarsa.
     */
    public function hasValidPreviewToken(?string $token): bool
    {
        if (empty($token) || empty($this->preview_token)) {
            return false;
        }

        if (! hash_equals((string) $this->preview_token, $token)) {
            return false;
        }

        if ($this->preview_expires_at !== null && $this->preview_expires_at->isPast()) {
            return false;
        }

        return true;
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
     * Pilihan tema berbasis teks sementara.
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
