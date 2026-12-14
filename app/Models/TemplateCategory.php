<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TemplateCategory extends Model
{
    use HasFactory;

    public const GROUP_EVENT = 'event';

    public const GROUP_STYLE = 'style';

    /**
     * Model platform (tidak memakai BelongsToTenant).
     *
     * @var list<string>
     */
    protected $fillable = [
        'group',
        'name',
        'slug',
        'sort',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort')->orderBy('name');
    }

    /**
     * Ambil daftar opsi [slug => name] untuk dropdown berdasarkan group ('event' atau 'style').
     *
     * @return array<string, string>
     */
    public static function optionsForGroup(string $group, bool $onlyActive = true): array
    {
        $query = static::query()->where('group', $group)->ordered();

        if ($onlyActive) {
            $query->active();
        }

        return $query->pluck('name', 'slug')->all();
    }

    /**
     * Ambil label tampilan untuk slug kategori/gaya tertentu.
     */
    public static function labelFor(string $group, ?string $slug): ?string
    {
        if (! $slug) {
            return null;
        }

        return static::query()
            ->where('group', $group)
            ->where('slug', $slug)
            ->value('name') ?: $slug;
    }
}
