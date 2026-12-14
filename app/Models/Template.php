<?php

namespace App\Models;

use App\Enums\TemplateStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Template extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Model platform (tidak memakai BelongsToTenant).
     *
     * @var list<string>
     */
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

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_premium' => 'boolean',
            'status' => TemplateStatus::class,
            'current_version_id' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function categoryLabel(): string
    {
        return TemplateCategory::labelFor(TemplateCategory::GROUP_EVENT, $this->category) ?: 'Umum';
    }

    public function designStyleLabel(): ?string
    {
        return TemplateCategory::labelFor(TemplateCategory::GROUP_STYLE, $this->design_style);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(TemplateVersion::class)->orderByDesc('version');
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(TemplateVersion::class)->latestOfMany('version');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(TemplateVersion::class, 'current_version_id');
    }
}
