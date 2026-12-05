<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocPage extends Model
{
    protected $fillable = ['group_id', 'title', 'slug', 'summary', 'content', 'sort_order', 'is_published'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(DocGroup::class, 'group_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function usesLocalMedia(): bool
    {
        $groupSlug = $this->group?->slug;

        if ($groupSlug === 'cards') {
            return preg_match('/^card-(?:0[1-9]|[12][0-9]|30)-/', $this->slug ?? '') === 1;
        }

        return in_array($this->slug, config('docs.local_media_pages')[$groupSlug] ?? [], true);
    }

    /**
     * خروجی اچ‌تی‌ام‌ال صفحه از مارک‌داون
     */
    public function renderedContent(): string
    {
        return DocsMarkdown::render($this->content);
    }

    /**
     * فهرست تیترهای صفحه برای فهرست «در این صفحه»
     *
     * @return array<int, array{id: string, text: string}>
     */
    public function tableOfContents(): array
    {
        return DocsMarkdown::extractHeadings($this->content);
    }

    public function url(): string
    {
        return route('docs.page', ['group' => $this->group->slug, 'page' => $this->slug]);
    }
}
