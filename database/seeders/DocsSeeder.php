<?php

namespace Database\Seeders;

use App\Models\DocGroup;
use App\Models\DocPage;
use Illuminate\Database\Seeder;

class DocsSeeder extends Seeder
{
    public function run(): void
    {
        $files = glob(database_path('seeders/docs-content/*.php')) ?: [];
        sort($files);

        $pageCount = 0;

        foreach (array_values($files) as $groupIndex => $file) {
            $data = require $file;

            $group = DocGroup::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title' => $data['title'],
                    'sort_order' => ($groupIndex + 1) * 10,
                ]
            );

            foreach (array_values($data['pages']) as $pageIndex => $pageData) {
                DocPage::updateOrCreate(
                    ['slug' => $pageData['slug']],
                    [
                        'group_id' => $group->id,
                        'title' => $pageData['title'],
                        'summary' => $pageData['summary'],
                        'content' => $pageData['content'],
                        'sort_order' => ($pageIndex + 1) * 10,
                        'is_published' => $pageData['is_published'] ?? true,
                    ]
                );

                $pageCount++;
            }
        }

        $this->command?->info("مستندات آماده شد: {$pageCount} صفحه");
    }
}
