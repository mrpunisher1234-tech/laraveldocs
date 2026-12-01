<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Changelog extends Model
{
    protected $fillable = [
        'version',
        'title',
        'released_at',
        'download_url',
        'content',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'released_at' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * خروجی اچ‌تی‌ام‌ال نسخه از مارک‌داون
     */
    public function renderedContent(): string
    {
        return DocsMarkdown::render($this->content);
    }
}
