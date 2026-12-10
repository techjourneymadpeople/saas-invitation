<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventSession extends Model
{
    use BelongsToTenant, HasFactory;

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'event_id',
        'title',
        'starts_at',
        'venue_name',
        'address',
        'lat',
        'lng',
        'livestream_url',
        'sort',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'sort' => 'integer',
        ];
    }

    /**
     * Acara induk dari sesi ini.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
