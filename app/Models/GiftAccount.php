<?php

namespace App\Models;

use App\Enums\GiftAccountType;
use App\Services\InvitationRenderer;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GiftAccount extends Model
{
    use BelongsToTenant, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'event_id',
        'type',
        'provider',
        'account_number',
        'account_name',
        'qris_image_url',
        'sort',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => GiftAccountType::class,
            'sort' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        $invalidate = function (GiftAccount $account): void {
            // Invalidate cache undangan acara terkait saat rekening amplop diperbarui
            Invitation::withoutGlobalScopes()
                ->where('tenant_id', $account->tenant_id)
                ->where('event_id', $account->event_id)
                ->pluck('id')
                ->each(fn (int $id) => InvitationRenderer::invalidateCache($id));
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
