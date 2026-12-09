<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Lead extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'company',
        'subject',
        'message',
        'source',
        'status',
        'notes',
    ];

    /**
     * Get Spatie Activitylog options.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('leads')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(function (string $eventName) {
                return match ($eventName) {
                    'created' => "Prospek baru '{$this->name}' ({$this->company}) berhasil dicatat",
                    'updated' => "Status prospek '{$this->name}' diperbarui menjadi '{$this->status}'",
                    'deleted' => "Prospek '{$this->name}' telah dihapus",
                    default => "Data prospek '{$this->name}' di-{$eventName}",
                };
            });
    }

    /**
     * Available lead statuses with label & color helpers.
     */
    public static function statuses(): array
    {
        return [
            'new' => [
                'label' => 'Baru',
                'badge' => 'primary',
                'bg' => 'bg-sky-50 text-sky-700 border-sky-200',
            ],
            'contacted' => [
                'label' => 'Dihubungi',
                'badge' => 'info',
                'bg' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
            ],
            'in_progress' => [
                'label' => 'Diproses',
                'badge' => 'warning',
                'bg' => 'bg-amber-50 text-amber-700 border-amber-200',
            ],
            'qualified' => [
                'label' => 'Memenuhi Syarat',
                'badge' => 'purple',
                'bg' => 'bg-purple-50 text-purple-700 border-purple-200',
            ],
            'converted' => [
                'label' => 'Terkonversi',
                'badge' => 'success',
                'bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ],
            'rejected' => [
                'label' => 'Ditolak / Batal',
                'badge' => 'danger',
                'bg' => 'bg-rose-50 text-rose-700 border-rose-200',
            ],
        ];
    }

    /**
     * Scope a query to only include leads of a given status.
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Get badge configuration for current status.
     */
    public function getStatusMetaAttribute(): array
    {
        return self::statuses()[$this->status] ?? [
            'label' => ucfirst($this->status),
            'badge' => 'default',
            'bg' => 'bg-slate-100 text-slate-700 border-slate-200',
        ];
    }

    /**
     * Get status label.
     */
    public function getStatusLabelAttribute(): string
    {
        return $this->status_meta['label'];
    }
}
