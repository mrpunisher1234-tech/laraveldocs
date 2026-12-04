

.
├── .editorconfig
├── .env.example
├── .gitattributes
├── .gitignore
├── .htaccess
├── app
│   ├── Http
│   │   └── Controllers
│   │       ├── Admin
│   │       │   ├── AdminController.php
│   │       │   ├── ChangelogController.php
│   │       │   ├── GroupController.php
│   │       │   ├── MediaController.php
│   │       │   ├── PageController.php
│   │       │   ├── ReportController.php
│   │       │   └── SettingsController.php
│   │       ├── ChangelogController.php
│   │       ├── Controller.php
│   │       ├── DocsController.php
│   │       └── IssueReportController.php
│   ├── Models
│   │   ├── Changelog.php
│   │   ├── DocGroup.php
│   │   ├── DocPage.php
│   │   ├── DocsMarkdown.php
│   │   ├── IssueReport.php
│   │   ├── Setting.php
│   │   └── User.php
│   ├── Providers
│   │   └── AppServiceProvider.php
│   └── Support
│       ├── Persian.php
│       └── UploadLimit.php
├── artisan
├── bootstrap
│   ├── app.php
│   ├── cache
│   │   └── .gitignore
│   └── providers.php
├── composer.json
├── config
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
├── database
│   ├── .gitignore
│   ├── factories
│   │   └── UserFactory.php
│   ├── migrations
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   ├── 0001_01_01_000002_create_jobs_table.php
│   │   ├── 2026_11_25_000001_create_docs_tables.php
│   │   ├── 2026_11_26_000001_create_settings_table.php
│   │   ├── 2026_11_26_000002_create_issue_reports_table.php
│   │   └── 2026_12_01_000001_create_changelogs_table.php
│   └── seeders
│       ├── ChangelogSeeder.php
│       ├── DatabaseSeeder.php
│       ├── DocsSeeder.php
│       └── docs-content
│           ├── 01-start.php
│           ├── 02-app-types.php
│           ├── 03-setup.php
│           ├── 04-settings.php
│           ├── 05-shopping.php
│           ├── 06-payments.php
│           ├── 07-build.php
│           ├── 08-help.php
│           ├── 09-cards.php
│           └── 10-api.php
├── lang
│   ├── fa.json
│   └── fa
│       └── validation.php
├── licenses
│   └── ckeditor5
│       ├── COPYING.GPL
│       └── LICENSE.md
├── package.json
├── phpunit.xml
├── playwright.config.js
├── public
│   ├── .htaccess
│   ├── app-icon.png
│   ├── css
│   │   ├── admin.css
│   │   └── docs.css
│   ├── favicon.ico
│   ├── favicon.svg
│   ├── fonts
│   │   └── vazirmatn
│   │       ├── Vazirmatn-Bold.woff2
│   │       ├── Vazirmatn-Medium.woff2
│   │       ├── Vazirmatn-Regular.woff2
│   │       └── Vazirmatn-SemiBold.woff2
│   ├── index.php
│   └── js
│       ├── docs.js
│       └── jalali-datepicker.js
├── README.md
├── resources
│   ├── css
│   │   └── app.css
│   ├── js
│   │   ├── admin-editor.js
│   │   ├── app.js
│   │   └── bootstrap.js
│   └── views
│       ├── admin
│       │   ├── changelogs
│       │   │   ├── form.blade.php
│       │   │   └── index.blade.php
│       │   ├── dashboard.blade.php
│       │   ├── groups
│       │   │   ├── form.blade.php
│       │   │   └── index.blade.php
│       │   ├── login.blade.php
│       │   ├── pages
│       │   │   ├── form.blade.php
│       │   │   └── index.blade.php
│       │   ├── partials
│       │   │   └── pagination.blade.php
│       │   ├── reports
│       │   │   └── index.blade.php
│       │   ├── settings-current.blade.php
│       │   └── settings.blade.php
│       ├── docs
│       │   ├── changelog.blade.php
│       │   ├── empty.blade.php
│       │   ├── page.blade.php
│       │   ├── partials
│       │   │   ├── changelog-entries.blade.php
│       │   │   ├── changelog-fragment.blade.php
│       │   │   └── page-fragment.blade.php
│       │   └── search.blade.php
│       ├── errors
│       │   ├── 404.blade.php
│       │   └── 413.blade.php
│       ├── layouts
│       │   ├── admin.blade.php
│       │   └── docs.blade.php
│       └── welcome.blade.php
├── routes
│   ├── console.php
│   └── web.php
├── storage
│   ├── app
│   │   ├── .gitignore
│   │   ├── private
│   │   │   └── .gitignore
│   │   └── public
│   │       └── .gitignore
│   ├── framework
│   │   ├── .gitignore
│   │   ├── cache
│   │   │   ├── .gitignore
│   │   │   └── data
│   │   │       └── .gitignore
│   │   ├── sessions
│   │   │   └── .gitignore
│   │   ├── testing
│   │   │   └── .gitignore
│   │   └── views
│   │       └── .gitignore
│   └── logs
│       └── .gitignore
├── tests
│   ├── e2e
│   │   ├── admin-editor.spec.js
│   │   ├── docs-ui.spec.js
│   │   └── serve.php
│   ├── Feature
│   │   ├── AdminTest.php
│   │   ├── ChangelogTest.php
│   │   ├── DocsTest.php
│   │   ├── IssueReportTest.php
│   │   ├── SeoTest.php
│   │   └── SettingsTest.php
│   ├── TestCase.php
│   └── Unit
│       ├── DocsMarkdownTest.php
│       ├── ExampleTest.php
│       └── UploadLimitTest.php
└── vite.config.js
