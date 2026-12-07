<?php

$root = dirname(__DIR__, 2);
$database = $root.'/storage/framework/testing/editor-e2e.sqlite';

if (! is_dir(dirname($database))) {
    mkdir(dirname($database), 0777, true);
}

touch($database);

$environment = [
    'APP_ENV' => 'testing',
    'APP_DEBUG' => 'false',
    'APP_URL' => 'http://127.0.0.1:8175',
    'APP_CONFIG_CACHE' => $root.'/storage/framework/testing/editor-e2e-config.php',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => $database,
    'CACHE_DRIVER' => 'array',
    'SESSION_DRIVER' => 'file',
    'SESSION_LIFETIME' => '120',
    'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'array',
    'DOCS_ADMIN_EMAIL' => 'editor-e2e@example.test',
    'DOCS_ADMIN_PASSWORD' => 'EditorE2E123!',
];

foreach ($environment as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

chdir($root);

$run = static function (string $arguments) use ($root): void {
    $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg($root.'/artisan').' '.$arguments;
    passthru($command, $exitCode);

    if ($exitCode !== 0) {
        exit($exitCode);
    }
};

$run('migrate:fresh --force');
$run('db:seed --force');

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
App\Models\Setting::put('download_windows_url', 'https://example.com/windows-test.exe');
App\Models\Setting::put('download_portable_url', 'https://example.com/portable-test.exe');
App\Models\Setting::put('promo_banner_url', 'https://example.com/promo');
App\Support\LandingMedia::saveItem('00000000-0000-4000-8000-000000000001', [
    'kind' => 'image',
    'source_url' => '/images/docs/catalog.webp?portrait=1',
    'caption' => 'تصویر عمودی گالری اول',
]);
App\Support\LandingMedia::saveItem('00000000-0000-4000-8000-000000000002', [
    'kind' => 'image',
    'source_url' => '/images/docs/product.webp?portrait=2',
    'caption' => 'تصویر عمودی گالری دوم',
]);

$group = App\Models\DocGroup::query()->where('slug', 'start')->firstOrFail();
App\Models\DocPage::create([
    'group_id' => $group->id,
    'title' => 'صفحه بدون تیتر',
    'slug' => 'toc-empty',
    'summary' => '',
    'content' => 'متن کوتاه بدون تیتر.',
    'sort_order' => 999,
    'is_published' => true,
]);

App\Models\DocPage::create([
    'group_id' => $group->id,
    'title' => 'رسانهٔ مستندات',
    'slug' => 'shared-media',
    'summary' => '',
    'content' => "[ویدیو](/videos/store-demo.mp4?docs-media)\n\n![تصویر](/images/docs/catalog.webp?docs-media)",
    'sort_order' => 1000,
    'is_published' => true,
]);

$run('serve --host=127.0.0.1 --port=8175');
