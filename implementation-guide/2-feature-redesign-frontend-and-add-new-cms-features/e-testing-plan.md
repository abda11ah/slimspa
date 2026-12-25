# Redesign frontend and add new CMS features - Testing Plan
**Task**: 2 (feature)

## Task Reference
- **Tracker ID**: internal-2
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/2-redesign-frontend-and-add-new-cms-features
- **Template Version**: 2.2

## Goal
Define how the redesign and new features are verified.

## Test Strategy
1. **Unit**: `DateFormatter` tokens; existing slug/rich-text/translations/CAPTCHA/repository tests.
2. **HTTP integration** (`php -d apc.enable_cli=1 tests/run.php`):
   - Static page CRUD/public/menu/no datetime; article `published_at` + `in_menu` + fr/en date_style; dynamic lang detection.
   - Search + pagination front/admin with `items_per_page`; oat pagination markup.
   - Downloads multipart upload, storage permissions, stream headers/body, search, delete removes file.
   - Settings uploads: header/footer sanitization, logo upload/serve/remove, sitemap/downloads menu toggles, theme persistence, login CAPTCHA enable/reject/accept/disable.
   - Admin tabs, dynamic language dropdown, password fieldset inside Settings.
   - Sitemap HTML/XML; existing SPA/security/Docker/worker/MariaDB tests still pass.
3. **Browser skill live E2E** (Playwright headless Chromium at 127.0.0.1:8093 with isolated temp state):
   - Design assertions and screenshots; SPA marker/back navigation; admin login/tabs/language dropdown; live theme preview (not persisted until save); settings upload/header/footer/menu toggles; nested 3-level categories/submenus/breadcrumbs; Trix page/article creation; date formatting; search/pagination; downloads upload/stream/delete; sitemap page/XML; comment CAPTCHA valid/invalid; login CAPTCHA enable/disable; zero console/page errors.

## Environment
- PHP 8.5 CLI with pdo_sqlite, apcu, curl, mbstring, dom, fileinfo; Playwright Core `/opt/browser-tools/node_modules/playwright-core` + `/usr/sbin/chromium-browser`.
- No Docker daemon, external hCaptcha or MariaDB server required (test provider in `APP_ENV=test`).

## Exit Criteria
- [x] `php -d apc.enable_cli=1 tests/run.php` exits 0 with 0 failures.
- [x] Browser E2E script exits 0 with all assertions passing and screenshots saved under task scratch.
