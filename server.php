<?php

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;

$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

if (in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)
    && preg_match('~\A/(?:videos|landing)/[^/\x00-\x1f\x5c:]+\.(mp4|webm)\z~i', $uri, $matches)) {
    $public = realpath(__DIR__.'/public');
    $file = $public === false ? false : realpath($public.$uri);
    if ($file !== false && is_file($file)) {
        if (! str_starts_with($file, $public.DIRECTORY_SEPARATOR)) {
            http_response_code(404);

            return;
        }

        require __DIR__.'/vendor/autoload.php';

        $response = new BinaryFileResponse($file, headers: [
            'Content-Type' => 'video/'.strtolower($matches[1]),
        ]);
        $response->prepare(Request::createFromGlobals())->send();

        return;
    }
}

return require __DIR__.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
