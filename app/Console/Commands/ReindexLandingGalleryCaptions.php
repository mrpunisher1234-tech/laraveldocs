<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Support\LandingMedia;
use App\Support\Persian;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReindexLandingGalleryCaptions extends Command
{
    protected $signature = 'landing:reindex-gallery-captions';

    protected $description = 'Number the landing gallery image captions in saved display order and name the sample video';

    public function handle(): int
    {
        [$images, $videos] = DB::transaction(function (): array {
            LandingMedia::importLegacyGallery();
            $gallery = LandingMedia::gallery();
            $images = 0;
            $videos = 0;

            foreach (LandingMedia::slides(LandingMedia::slots(), $gallery) as $id => $slide) {
                if ($slide['kind'] === 'image') {
                    $caption = 'عکس '.Persian::digits(++$images);
                } elseif (LandingMedia::localLandingMediaPath($slide['url']) === LandingMedia::SLOTS['video']['default']) {
                    $caption = 'ویدیوی اول';
                    $videos++;
                } else {
                    continue;
                }

                if ($slide['caption'] === $caption) {
                    continue;
                }

                if (str_starts_with($id, 'slot-')) {
                    Setting::put(LandingMedia::captionKey(substr($id, strlen('slot-'))), $caption);
                } else {
                    $itemId = substr($id, strlen('gallery-'));
                    $gallery[$itemId]['caption'] = $caption;
                    LandingMedia::saveItem($itemId, $gallery[$itemId]);
                }
            }

            return [$images, $videos];
        });

        $this->info("Gallery captions reindexed (images: {$images}, sample videos: {$videos}).");

        return self::SUCCESS;
    }
}
