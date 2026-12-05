<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocGroup extends Model
{
    protected $fillable = ['title', 'slug', 'sort_order'];

    public function pages(): HasMany
    {
        return $this->hasMany(DocPage::class, 'group_id')->orderBy('sort_order')->orderBy('id');
    }

    public function publishedPages(): HasMany
    {
        return $this->pages()->where('is_published', true);
    }

    public static function sidebarNavigation(): array
    {
        return static::whereHas('publishedPages')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->with('publishedPages:id,group_id,title,slug,sort_order')
            ->get()
            ->map(fn (DocGroup $group) => [
                'title' => $group->title,
                'slug' => $group->slug,
                'pages' => $group->publishedPages,
            ])
            ->all();
    }
}
