# Laravel Docs

## Project Structure

Source files, configuration, tests, and project assets are listed below. Generated dependencies, local secrets, and runtime files are omitted.

```text
laraveldocs/
├── app/
│   ├── Http/
│   │   └── Controllers/                          # Public and admin controllers
│   │       ├── Admin/                            # Admin panel controllers
│   │       │   ├── AdminController.php
│   │       │   ├── BlogController.php
│   │       │   ├── ChangelogController.php
│   │       │   ├── GroupController.php
│   │       │   ├── MediaController.php
│   │       │   ├── PageController.php
│   │       │   ├── ReportController.php
│   │       │   └── SettingsController.php
│   │       ├── BlogController.php
│   │       ├── ChangelogController.php
│   │       ├── Controller.php
│   │       ├── DocsController.php
│   │       ├── IssueReportController.php
│   │       └── LandingController.php
│   ├── Models/                                   # Application models
│   │   ├── BlogPost.php
│   │   ├── Changelog.php
│   │   ├── DocGroup.php
│   │   ├── DocPage.php
│   │   ├── DocsMarkdown.php
│   │   ├── IssueReport.php
│   │   ├── Setting.php
│   │   └── User.php
│   ├── Providers/
│   │   └── AppServiceProvider.php
│   └── Support/
│       ├── LandingMedia.php                      # Landing gallery media helpers
│       ├── Persian.php
│       └── UploadLimit.php
├── bootstrap/
│   ├── app.php
│   └── providers.php
├── config/
│   ├── app.php
│   ├── arvan.php
│   ├── auth.php
│   ├── cache.php
│   ├── database.php
│   ├── docs.php
│   ├── filesystems.php
│   ├── logging.php
│   ├── mail.php
│   ├── queue.php
│   ├── services.php
│   └── session.php
├── database/
│   ├── factories/
│   │   └── UserFactory.php
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   ├── 0001_01_01_000002_create_jobs_table.php
│   │   ├── 2026_11_25_000001_create_docs_tables.php
│   │   ├── 2026_11_26_000001_create_settings_table.php
│   │   ├── 2026_11_26_000002_create_issue_reports_table.php
│   │   ├── 2026_12_01_000001_create_changelogs_table.php
│   │   └── 2026_12_03_000001_create_blog_posts_table.php
│   ├── seeders/
│   │   ├── docs-content/                         # Seed documentation content
│   │   │   ├── 01-start.php
│   │   │   ├── 02-app-types.php
│   │   │   ├── 03-setup.php
│   │   │   ├── 04-settings.php
│   │   │   ├── 05-shopping.php
│   │   │   ├── 06-payments.php
│   │   │   ├── 07-build.php
│   │   │   ├── 08-help.php
│   │   │   ├── 09-cards.php
│   │   │   └── 10-api.php
│   │   ├── ChangelogSeeder.php
│   │   ├── DatabaseSeeder.php
│   │   └── DocsSeeder.php
│   └── .gitignore
├── lang/
│   ├── fa/
│   │   └── validation.php
│   └── fa.json
├── licenses/
│   └── ckeditor5/
│       ├── COPYING.GPL
│       └── LICENSE.md
├── public/
│   ├── css/
│   │   ├── admin.css
│   │   ├── docs.css
│   │   ├── landing.css                           # Landing page styles
│   │   └── shimmerforsite.css
│   ├── fonts/
│   │   └── vazirmatn/
│   │       ├── Vazirmatn-Bold.woff2
│   │       ├── Vazirmatn-Medium.woff2
│   │       ├── Vazirmatn-Regular.woff2
│   │       └── Vazirmatn-SemiBold.woff2
│   ├── images/
│   │   ├── .htaccess
│   │   ├── bg.png
│   │   ├── wordpress-app-architecture.png
│   │   └── wordpress-app-architecture.svg
│   ├── js/
│   │   ├── docs.js                               # Site interactions, including the landing gallery
│   │   ├── jalali-datepicker.js
│   │   ├── landing-admin.js
│   │   └── shimmerforsite.js
│   ├── landing/                                  # Bundled sample gallery media
│   │   ├── catalog.webp
│   │   ├── product.webp
│   │   ├── store-demo.mp4
│   │   └── store-demo.webp
│   ├── videos/
│   │   └── .htaccess
│   ├── .htaccess
│   ├── app-icon.png
│   ├── favicon.ico
│   ├── favicon.svg
│   └── index.php
├── resources/
│   ├── css/
│   │   └── app.css
│   ├── js/                                       # Vite-managed scripts
│   │   ├── admin-editor.js
│   │   ├── app.js
│   │   ├── bootstrap.js
│   │   └── highlight.js
│   └── views/
│       ├── admin/
│       │   ├── blog/
│       │   │   ├── form.blade.php
│       │   │   └── index.blade.php
│       │   ├── changelogs/
│       │   │   ├── form.blade.php
│       │   │   └── index.blade.php
│       │   ├── groups/
│       │   │   ├── form.blade.php
│       │   │   └── index.blade.php
│       │   ├── pages/
│       │   │   ├── form.blade.php
│       │   │   └── index.blade.php
│       │   ├── partials/
│       │   │   └── pagination.blade.php
│       │   ├── reports/
│       │   │   └── index.blade.php
│       │   ├── dashboard.blade.php
│       │   ├── login.blade.php
│       │   ├── settings-current.blade.php
│       │   ├── settings-gallery-add.blade.php
│       │   ├── settings-gallery-row.blade.php
│       │   ├── settings-landing-media.blade.php
│       │   ├── settings-landing-order.blade.php
│       │   ├── settings-landing-slot.blade.php
│       │   └── settings.blade.php
│       ├── blog/
│       │   ├── partials/
│       │   │   ├── index-fragment.blade.php
│       │   │   └── show-fragment.blade.php
│       │   ├── index.blade.php
│       │   ├── pagination.blade.php
│       │   └── show.blade.php
│       ├── docs/
│       │   ├── partials/
│       │   │   ├── changelog-entries.blade.php
│       │   │   ├── changelog-fragment.blade.php
│       │   │   └── page-fragment.blade.php
│       │   ├── changelog.blade.php
│       │   ├── empty.blade.php
│       │   ├── page.blade.php
│       │   └── search.blade.php
│       ├── errors/
│       │   ├── 404.blade.php
│       │   └── 413.blade.php
│       ├── landing/
│       │   └── content.blade.php                 # Hero and gallery markup
│       ├── layouts/
│       │   ├── admin.blade.php
│       │   └── docs.blade.php
│       ├── landing.blade.php
│       └── welcome.blade.php
├── routes/
│   ├── console.php
│   └── web.php                                   # Public and admin routes
├── tests/
│   ├── e2e/                                      # Playwright browser tests
│   │   ├── fixtures/
│   │   │   └── landscape.webm.base64
│   │   ├── admin-editor.spec.js
│   │   ├── docs-ui.spec.js
│   │   └── serve.php
│   ├── Feature/
│   │   ├── AdminTest.php
│   │   ├── BlogTest.php
│   │   ├── ChangelogTest.php
│   │   ├── DocsTest.php
│   │   ├── IssueReportTest.php
│   │   ├── SeoTest.php
│   │   └── SettingsTest.php
│   ├── Unit/
│   │   ├── DocsMarkdownTest.php
│   │   ├── ExampleTest.php
│   │   └── UploadLimitTest.php
│   └── TestCase.php
├── .editorconfig
├── .env.example
├── .gitattributes
├── .gitignore
├── .htaccess
├── artisan
├── colors.md
├── composer.json
├── composer.lock
├── package-lock.json
├── package.json
├── phpunit.xml
├── playwright.config.js
├── README.md
└── vite.config.js
```
