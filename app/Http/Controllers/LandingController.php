<?php

namespace App\Http\Controllers;

use App\Models\DocGroup;
use App\Models\Setting;
use App\Support\LandingMedia;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LandingController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $title = 'تبدیل فروشگاه وردپرس به اپلیکیشن موبایل';
        $description = 'با افزونه وردپرس به فلاتر، سایت وردپرسی یا فروشگاه ووکامرس خود را به اپلیکیشن موبایل تبدیل کنید. نمونهٔ نسخه نیتیو را ببینید و از راهنمای ساخت شروع کنید.';
        $slides = LandingMedia::slides(LandingMedia::slots());
        $data = [
            'landingSlides' => $slides,
            'landingRatios' => array_map(fn (array $slide) => $this->localPreviewRatio($request, $slide), $slides),
            'landingPurchaseUrl' => Setting::get('promo_banner_url'),
        ];

        if ($request->header('X-Docs-Partial') === '1') {
            return response()->json([
                'html' => view('landing.content', $data)->render(),
                'title' => $title.' | '.config('docs.name'),
                'description' => $description,
                'canonical' => route('home'),
                'robots' => config('docs.robots'),
                'og_type' => 'website',
                'page_title' => $title,
                'page_url' => route('home'),
                'jsonld' => [],
            ])->header('Vary', 'X-Docs-Partial');
        }

        return response()->view('landing', $data + [
            'landingTitle' => $title,
            'landingDescription' => $description,
            'nav' => DocGroup::sidebarNavigation(),
        ])->header('Vary', 'X-Docs-Partial');
    }

    private function localPreviewRatio(Request $request, array $slide): ?float
    {
        $url = $slide['kind'] === 'image' ? $slide['url'] : $slide['poster'];
        if ($url === null) {
            return null;
        }

        $root = $request->root();
        if (str_starts_with($url, $root.'/')) {
            $url = substr($url, strlen($root));
        }
        $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
        if (! str_starts_with($url, '/') || str_starts_with($url, '//')
            || (! str_starts_with($path, '/images/') && ! str_starts_with($path, '/landing/'))
            || str_contains($path, "\0")) {
            return null;
        }

        $public = realpath(public_path());
        $file = realpath(public_path(ltrim($path, '/')));
        if ($public === false || $file === false || ! str_starts_with($file, $public.DIRECTORY_SEPARATOR) || ! is_file($file)) {
            return null;
        }

        $dimensions = @getimagesize($file);

        return ! empty($dimensions[0]) && ! empty($dimensions[1]) ? $dimensions[0] / $dimensions[1] : null;
    }
}
