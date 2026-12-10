<?php

namespace App\Models;

use App\Services\InvitationRenderer;
use App\Services\TemplateSanitizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TemplateVersion extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'template_id',
        'version',
        'project_data',
        'html',
        'css',
        'fields',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'project_data' => 'array',
            'fields' => 'array',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (TemplateVersion $version): void {
            // Invalidate cache undangan lintas tenant yang memakai versi template ini
            Invitation::withoutGlobalScopes()
                ->where('template_version_id', $version->id)
                ->pluck('id')
                ->each(fn (int $id) => InvitationRenderer::invalidateCache($id));
        });
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    /**
     * Undangan yang menunjuk versi template ini.
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'template_version_id');
    }

    /**
     * Ambil HTML yang disanitasi ulang saat render.
     */
    public function sanitizedHtml(): string
    {
        return app(TemplateSanitizer::class)->sanitizeHtml($this->html);
    }

    /**
     * Ambil CSS yang disanitasi ulang saat render.
     */
    public function sanitizedCss(): string
    {
        return app(TemplateSanitizer::class)->sanitizeCss($this->css);
    }
}
