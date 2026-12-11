<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Services\InvitationRenderer;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Event extends Model
{
    use BelongsToTenant, HasFactory, LogsActivity, SoftDeletes;

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'name',
        'type',
        'slug',
        'timezone',
        'starts_at',
        'ends_at',
        'status',
        'expires_at',
        'retention_notified_at',
        'guests_purged_at',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'status' => EventStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'expires_at' => 'datetime',
            'retention_notified_at' => 'datetime',
            'guests_purged_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Event $event): void {
            $event->invitations()->pluck('id')->each(
                fn (int $id) => InvitationRenderer::invalidateCache($id)
            );
        });
    }

    /**
     * Konfigurasi audit log untuk model Event.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('events')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(function (string $eventName) {
                return match ($eventName) {
                    'created' => "Acara '{$this->name}' berhasil dibuat",
                    'updated' => "Acara '{$this->name}' berhasil diperbarui",
                    'deleted' => "Acara '{$this->name}' telah dihapus",
                    default => "Acara '{$this->name}' di-{$eventName}",
                };
            });
    }

    /**
     * Daftar sesi acara terurut.
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(EventSession::class)->orderBy('sort')->orderBy('starts_at');
    }

    /**
     * Daftar undangan milik acara (skema mendukung banyak undangan).
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /**
     * Undangan utama untuk ditampilkan pada antarmuka satu undangan per acara.
     */
    public function primaryInvitation(): HasOne
    {
        return $this->hasOne(Invitation::class)->oldestOfMany();
    }

    /**
     * Daftar kategori tamu milik acara ini.
     */
    public function guestCategories(): HasMany
    {
        return $this->hasMany(GuestCategory::class)->orderBy('name');
    }

    /**
     * Daftar tamu milik acara ini.
     */
    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    /**
     * Daftar konfirmasi kehadiran (RSVP) acara ini.
     */
    public function rsvps(): HasMany
    {
        return $this->hasMany(Rsvp::class);
    }

    /**
     * Daftar ucapan buku tamu acara ini.
     */
    public function wishes(): HasMany
    {
        return $this->hasMany(Wish::class);
    }

    /**
     * Daftar rekening/QRIS amplop digital acara ini.
     */
    public function giftAccounts(): HasMany
    {
        return $this->hasMany(GiftAccount::class)->orderBy('sort');
    }

    /**
     * Daftar catatan check-in tamu pada acara ini.
     */
    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    /**
     * Daftar operator yang ditugaskan memindai check-in pada acara ini.
     */
    public function operators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_operators')
            ->withPivot('tenant_id')
            ->withTimestamps();
    }
}
