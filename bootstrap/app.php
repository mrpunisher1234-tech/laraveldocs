<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // وقتی حجم درخواست از post_max_size بیشتر شود، PHP قبل از اجرای لاراول
        // $_POST و $_FILES را خالی می‌کند؛ نتیجه یا PostTooLargeException (413) است
        // یا در ادامه 419 «صفحه منقضی شده». هر دو را به پیام فارسی تبدیل می‌کنیم.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();

            if (! ($e instanceof PostTooLargeException || $status === 413 || $status === 419)) {
                return $response;
            }

            $postMaxRaw = trim((string) ini_get('post_max_size'));
            $postMaxBytes = $postMaxRaw !== '' && function_exists('ini_parse_quantity')
                ? @ini_parse_quantity($postMaxRaw)
                : (int) $postMaxRaw;

            $contentLength = (int) $request->server('CONTENT_LENGTH', 0);

            $tooLarge = $e instanceof PostTooLargeException
                || $status === 413
                || ($postMaxBytes > 0 && $contentLength > $postMaxBytes)
                || ($request->isMethod('POST') && $contentLength > 0 && empty($_POST) && empty($_FILES));

            if (! $tooLarge) {
                return $response;
            }

            $limitLabel = $postMaxRaw !== '' ? $postMaxRaw : 'تعیین‌شده';
            $message = "حجم کل فایل و فرم ارسالی از سقف مجاز سرور ({$limitLabel}) بیشتر است. "
                .'یا فایل کوچک‌تری انتخاب کنید یا فایل را دستی در پوشه public/downloads قرار دهید و نشانی‌اش را وارد کنید.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }

            $backUrl = (string) $request->headers->get('referer');

            // فقط بازگشت به همان دامنه مجاز است تا از ریدایرکت باز سوءاستفاده نشود.
            if ($backUrl === '' || ! str_starts_with($backUrl, $request->getSchemeAndHttpHost())) {
                $backUrl = route('admin.dashboard');
            }

            if ($request->hasSession()) {
                return redirect()->to($backUrl)->withErrors(['upload' => $message]);
            }

            return response()->view('errors.413', [
                'message' => $message,
                'backUrl' => $backUrl,
            ], 413);
        });
    })->create();