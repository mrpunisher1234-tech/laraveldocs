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
        $data = [
            'landingSlides' => LandingMedia::slides(LandingMedia::slots()),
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
}
