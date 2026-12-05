<?php

return [
    'name' => 'وردپرس به فلاتر',
    'tagline' => 'تبدیل سایت وردپرس به اپلیکیشن موبایل',
    'version' => '1.0.0',
    'local_media_pages' => [
        'app-types' => ['two-modes', 'which-site', 'webview', 'native', 'switch'],
        'settings' => ['search', 'categories', 'announcement'],
        'shopping' => ['cart', 'checkout', 'orders', 'account-addresses', 'reviews-support', 'personal-tools'],
        'payments' => ['gateways', 'bazaar', 'sms', 'cards-17-30'],
        'build' => ['live-or-rebuild', 'desktop-guide', 'cloud-workflow', 'release-checklist'],
        'help' => ['troubleshooting', 'faq', 'glossary'],
        'api' => ['routes-overview', 'product-schema', 'auth-orders-checkout', 'payment-config-desktop', 'catalog-engagement', 'bazaar-api', 'errors-integration'],
    ],
    // مقدار پیش‌فرض robots صفحه‌های مستندات (صفحه‌های دیگر می‌توانند override کنند)
    'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
    'admin_email' => env('DOCS_ADMIN_EMAIL'),
    'admin_password' => env('DOCS_ADMIN_PASSWORD'),
];
