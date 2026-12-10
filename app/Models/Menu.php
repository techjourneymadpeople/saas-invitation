<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Route;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Menu extends Model
{
    use HasFactory, LogsActivity;

    /**
     * Get activity log options for Menu model.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('menus')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(function (string $eventName) {
                return match ($eventName) {
                    'created' => "Menu navigasi '{$this->title}' berhasil dibuat",
                    'updated' => "Menu navigasi '{$this->title}' berhasil diperbarui",
                    'deleted' => "Menu navigasi '{$this->title}' telah dihapus",
                    default => "Menu '{$this->title}' di-{$eventName}",
                };
            });
    }

    protected $fillable = [
        'parent_id',
        'section',
        'title',
        'route',
        'url',
        'icon',
        'permission',
        'role',
        'badge',
        'order',
        'is_active',
        'target',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
        'parent_id' => 'integer',
    ];

    /**
     * Parent menu relationship.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'parent_id');
    }

    /**
     * Children menu relationship.
     */
    public function children(): HasMany
    {
        return $this->hasMany(Menu::class, 'parent_id')->orderBy('order', 'asc');
    }

    /**
     * Active children relationship.
     */
    public function activeChildren(): HasMany
    {
        return $this->hasMany(Menu::class, 'parent_id')
            ->where('is_active', true)
            ->orderBy('order', 'asc');
    }

    /**
     * Scope to only get root/parent menus (without parent_id).
     */
    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopeParent($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Scope to only get active menus.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to order by 'order' ascending.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('order', 'asc');
    }

    /**
     * Determine if this menu has submenus (children).
     */
    public function hasSubmenu(): bool
    {
        if ($this->relationLoaded('activeChildren')) {
            return $this->activeChildren->isNotEmpty();
        }

        if ($this->relationLoaded('children')) {
            return $this->children->isNotEmpty();
        }

        return $this->children()->exists();
    }

    /**
     * Check if the given user has permission/role to access this menu.
     */
    public function isAccessibleBy(?User $user): bool
    {
        if (! $this->is_active) {
            return false;
        }

        // Super-admin always has access
        if ($user && method_exists($user, 'hasRole') && $user->hasRole('super-admin')) {
            return true;
        }

        // If permission is specified, check permission
        if (! empty($this->permission)) {
            if (! $user || ! method_exists($user, 'hasPermissionTo') || ! $user->hasPermissionTo($this->permission)) {
                return false;
            }
        }

        // If role is specified, check role
        if (! empty($this->role)) {
            if (! $user || ! method_exists($user, 'hasRole') || ! $user->hasRole($this->role)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get the resolved URL for the menu.
     */
    public function getUrl(): string
    {
        if (! empty($this->route) && Route::has($this->route)) {
            return route($this->route);
        }

        if (! empty($this->url)) {
            return url($this->url);
        }

        return '#';
    }

    /**
     * Determine if current request matches this menu or any of its children.
     */
    public function isActive(): bool
    {
        if (! empty($this->route) && request()->routeIs($this->route.'*')) {
            return true;
        }

        if (! empty($this->url) && $this->url !== '#' && request()->is(ltrim($this->url, '/').'*')) {
            return true;
        }

        if ($this->relationLoaded('activeChildren')) {
            return $this->activeChildren->contains(fn ($child) => $child->isActive());
        }

        if ($this->relationLoaded('children')) {
            return $this->children->contains(fn ($child) => $child->isActive());
        }

        return false;
    }
}
