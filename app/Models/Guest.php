<?php

namespace App\Models;

use App\Enums\InviteStatus;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Guest extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'event_id',
        'category_id',
        'name',
        'phone',
        'email',
        'pax',
        'code',
        'invite_status',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pax' => 'integer',
            'invite_status' => InviteStatus::class,
        ];
    }

    /**
     * Isi kode tamu acak tidak berurutan secara otomatis saat creating.
     */
    protected static function booted(): void
    {
        static::creating(function (Guest $guest): void {
            if (empty($guest->code)) {
                $guest->code = static::generateUniqueCode();
            }

            if (empty($guest->invite_status)) {
                $guest->invite_status = InviteStatus::Pending;
            }
        });
    }

    /**
     * Buat kode tamu acak unik global (tidak berurutan).
     */
    public static function generateUniqueCode(int $length = 10): string
    {
        do {
            $code = Str::random($length);
            // Cek keunikan kode secara global lintas tenant (termasuk soft-deleted) karena kolom code berindeks unik global
        } while (static::withoutGlobalScopes()->withTrashed()->where('code', $code)->exists());

        return $code;
    }

    /**
     * Acara induk dari tamu ini.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Kategori tamu (VIP, keluarga, teman, dll.).
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(GuestCategory::class, 'category_id');
    }

    /**
     * Bangun link undangan personal: domain/slug?to=kode.
     */
    public function personalLink(?string $invitationSlug = null): string
    {
        $slug = $invitationSlug
            ?: $this->event?->primaryInvitation?->slug
            ?: $this->event?->slug
            ?: '';

        return url('/'.ltrim($slug, '/')).'?to='.$this->code;
    }
}
