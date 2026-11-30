<?php

return [
    'access_key' => env('ARVAN_ACCESS_KEY', ''),
    'secret_key' => env('ARVAN_SECRET_KEY', ''),
    'bucket' => env('ARVAN_BUCKET', ''),
    'region' => env('ARVAN_REGION', 'ir-central1'),
    'endpoint' => env('ARVAN_ENDPOINT', ''),
    'public_url' => env('ARVAN_PUBLIC_URL', ''),
    'path_style' => filter_var(env('ARVAN_PATH_STYLE', false), FILTER_VALIDATE_BOOLEAN),
];
