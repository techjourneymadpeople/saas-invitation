<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Article extends Model
{
    use HasFactory, LogsActivity;

    /**
     * Get activity log options for Article model.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('articles')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(function (string $eventName) {
                return match ($eventName) {
                    'created' => "Artikel baru '{$this->title}' berhasil dibuat",
                    'updated' => "Artikel '{$this->title}' berhasil diperbarui",
                    'deleted' => "Artikel '{$this->title}' telah dihapus",
                    default => "Artikel '{$this->title}' di-{$eventName}",
                };
            });
    }

    protected $fillable = [
        'category_id',
        'user_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'status',
        'published_at',
        'views_count',
        'tags',
        'meta_title',
        'meta_description',
        'focus_keyword',
        'canonical_url',
        'og_image',
        'noindex',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'tags' => 'array',
        'noindex' => 'boolean',
        'views_count' => 'integer',
    ];

    /**
     * Relationship: Category
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Relationship: Author (User)
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Scope: Only published articles
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Scope: Only drafts
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope: Filter by category ID
     */
    public function scopeByCategory($query, $categoryId)
    {
        if ($categoryId) {
            return $query->where('category_id', $categoryId);
        }

        return $query;
    }

    /**
     * Accessor: Estimated reading time in minutes
     */
    public function getReadingTimeAttribute(): int
    {
        $words = str_word_count(strip_tags($this->content ?? ''));

        return max(1, (int) ceil($words / 200));
    }

    /**
     * Accessor: Calculated SEO score (0 - 100)
     */
    public function getSeoScoreAttribute(): int
    {
        $score = 0;

        // 1. Meta Title present (20 pts)
        if (! empty($this->meta_title) || (strlen($this->title) >= 20 && strlen($this->title) <= 70)) {
            $score += 20;
        }

        // 2. Meta Description present (20 pts)
        $desc = $this->meta_description ?: $this->excerpt;
        if (! empty($desc) && strlen($desc) >= 60) {
            $score += 20;
        }

        // 3. Focus keyword present & included in title/content (20 pts)
        if (! empty($this->focus_keyword)) {
            $kw = strtolower($this->focus_keyword);
            if (str_contains(strtolower($this->title), $kw)) {
                $score += 15;
            }
            if (str_contains(strtolower(strip_tags($this->content ?? '')), $kw)) {
                $score += 5;
            }
        } else {
            $score += 10;
        }

        // 4. Featured image present (20 pts)
        if (! empty($this->featured_image)) {
            $score += 20;
        }

        // 5. Content length sufficient > 250 words (20 pts)
        $wordCount = str_word_count(strip_tags($this->content ?? ''));
        if ($wordCount >= 250) {
            $score += 20;
        } elseif ($wordCount >= 100) {
            $score += 10;
        }

        return min(100, $score);
    }

    /**
     * Accessor: Formatted tags string
     */
    public function getTagsStringAttribute(): string
    {
        if (is_array($this->tags)) {
            return implode(', ', $this->tags);
        }

        return '';
    }

    /**
     * Auto-generate slug and published_at if empty
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($article) {
            if (empty($article->slug)) {
                $article->slug = Str::slug($article->title);
            }

            // If status is published and published_at is null, set to now
            if ($article->status === 'published' && empty($article->published_at)) {
                $article->published_at = now();
            }
        });
    }
}
