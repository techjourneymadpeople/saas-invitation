<?php

namespace App\Models;

use App\Services\HtmlSanitizer;
use App\Services\InvitationRenderer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TemplateVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'template_id',
        'version',
        'project_data',
        'html',
        'css',
        'fields',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'project_data' => 'array',
            'fields' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'template_version_id');
    }

    public function sanitizedHtml(): string
    {
        return app(HtmlSanitizer::class)->sanitizeHtml((string) ($this->html ?? ''));
    }

    public function sanitizedCss(): string
    {
        return app(HtmlSanitizer::class)->sanitizeCss((string) ($this->css ?? ''));
    }

    /**
     * @return array<string, mixed>
     */
    public function blueprint(): array
    {
        $data = is_array($this->project_data) ? $this->project_data : [];

        return is_array($data['blueprint'] ?? null) ? $data['blueprint'] : [];
    }

    protected static function booted(): void
    {
        static::saved(function (TemplateVersion $version): void {
            Invitation::withoutGlobalScopes()
                ->where('template_version_id', $version->id)
                ->pluck('id')
                ->each(fn (int $id) => InvitationRenderer::invalidateCache($id));
        });
    }
}
