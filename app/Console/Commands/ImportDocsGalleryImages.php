<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Support\LandingMedia;
use App\Support\Persian;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ImportDocsGalleryImages extends Command
{
    protected $signature = 'landing:import-docs-images';

    protected $description = 'Add new images from public/images/docs to the landing gallery';

    public function handle(): int
    {
        $directory = public_path('images/docs');
        if (! File::isDirectory($directory)) {
            $this->error('The public/images/docs directory does not exist.');

            return self::FAILURE;
        }

        $filenames = [];
        foreach (File::files($directory) as $file) {
            $name = $file->getFilename();
            if (! $file->isLink()
                && ! str_starts_with(strtolower($name), 'landing-poster-')
                && in_array(strtolower($file->getExtension()), ['webp', 'png', 'jpg', 'jpeg'], true)
                && @getimagesize($file->getPathname()) !== false) {
                $filenames[] = $name;
            }
        }
        natcasesort($filenames);

        $imported = DB::transaction(fn () => $this->import($filenames));
        if ($imported === []) {
            $this->info('No new docs gallery images to import.');

            return self::SUCCESS;
        }

        $this->table(['Caption', 'Path'], array_map(fn ($item) => [$item['caption'], $item['path']], array_values($imported)));
        $this->info('Imported '.count($imported).' docs gallery images.');

        return self::SUCCESS;
    }

    private function import(array $filenames): array
    {
        $gallery = LandingMedia::gallery();
        $knownPaths = [];
        foreach ($gallery as $item) {
            $knownPaths[$this->pathKey(LandingMedia::gallerySource($item))] = true;
        }

        $captions = array_fill_keys(array_filter(array_column($gallery, 'caption'), 'is_string'), true);
        $index = 1;
        $imported = [];
        foreach ($filenames as $filename) {
            $path = '/images/docs/'.rawurlencode($filename);
            $key = $this->pathKey($path);
            if (isset($knownPaths[$key])) {
                continue;
            }

            do {
                $caption = 'عکس '.Persian::digits($index++);
            } while (isset($captions[$caption]));

            $knownPaths[$key] = true;
            $captions[$caption] = true;
            $imported[(string) Str::uuid()] = ['kind' => 'image', 'path' => $path, 'caption' => $caption];
        }

        if ($imported !== []) {
            $order = array_keys(LandingMedia::slides(LandingMedia::slots(), $gallery));
            LandingMedia::importLegacyGallery();
            foreach ($imported as $id => $item) {
                LandingMedia::saveItem($id, $item);
                $order[] = 'gallery-'.$id;
            }

            Setting::put(LandingMedia::GALLERY_KEY, json_encode($gallery + $imported, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            LandingMedia::saveOrder($order);
        }

        return $imported;
    }

    private function pathKey(string $source): string
    {
        $path = LandingMedia::localLandingMediaPath($source);

        return PHP_OS_FAMILY === 'Windows' ? strtolower($path) : $path;
    }
}
