<?php

namespace App\Models;

use App\Enums\TemplateStatus;
use App\Services\MarketingCacheService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Template extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'category',
        'design_style',
        'thumbnail_url',
        'is_premium',
        'status',
        'current_version_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_premium' => 'boolean',
            'status' => TemplateStatus::class,
            'current_version_id' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('templates')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function versions(): HasMany
    {
        return $this->hasMany(TemplateVersion::class)->orderByDesc('version');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(TemplateVersion::class, 'current_version_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function categoryLabel(): string
    {
        if (! $this->category) {
            return 'Umum';
        }

        $options = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_EVENT);

        return $options[$this->category] ?? $this->category;
    }

    public function designStyleLabel(): ?string
    {
        if (! $this->design_style) {
            return null;
        }

        $options = TemplateCategory::optionsForGroup(TemplateCategory::GROUP_STYLE);

        return $options[$this->design_style] ?? $this->design_style;
    }

    protected static function booted(): void
    {
        $invalidate = static function (): void {
            app(MarketingCacheService::class)->invalidateAll();
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }
}
