<?php

namespace App\Models;

use App\Enums\WishStatus;
use App\Services\InvitationRenderer;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wish extends Model
{
    use BelongsToTenant, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'event_id',
        'invitation_id',
        'guest_id',
        'author_name',
        'message',
        'status',
        'ip_hash',
        'moderated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WishStatus::class,
            'moderated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Wish $wish): void {
            if ($wish->invitation_id) {
                InvitationRenderer::invalidateCache($wish->invitation_id);
            }
        });

        static::deleted(function (Wish $wish): void {
            if ($wish->invitation_id) {
                InvitationRenderer::invalidateCache($wish->invitation_id);
            }
        });
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }
}
