# Redesign frontend and add new CMS features - Implementation Plan
**Task**: 2 (feature)

## Task Reference
- **Tracker ID**: internal-2
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/2-redesign-frontend-and-add-new-cms-features
- **Template Version**: 2.2

## Goal
Implement Redesign frontend and add new CMS features following the approved design and requirements.

## Trade-offs
- **Spends / buys**: Spends a little per-connection schema check and extra template/CSS layout; buys complete AGENTS.md feature set, safe uploads, and a single shared oat.ink editorial layout.
- **Expected size**: ~2500 edit lines (actual ~2200 production lines excluding docs/tests).
- **Existing code (from a-)**: see c-.

## Files to Modify
### Primary Changes
- `src/PublicController.php`, `src/AdminController.php`, `src/AppFactory.php` — routes, shell vars, CRUD, search/pagination, settings/upload/captcha.
- `src/PageRepository.php`, `src/DownloadRepository.php`, `src/DateFormatter.php` — new domain services.
- `src/ArticleRepository.php`, `src/CategoryRepository.php`, `src/Settings.php`, `src/Config.php`, `src/Runtime.php`, `src/View.php`, `src/helpers.php`, `src/Database.php`, `src/DataFile.php`.
- `templates/public/*`, `templates/admin/*` — redesign, tabs, settings password fieldset, pages/downloads forms, search/pagination, login CAPTCHA.
- `public/assets/app.css`, `public/assets/app.js` — oat-based layout/theme and minimal JS.
- `config/schema*.sql`, `config/init*.sql`, `lang/fr.php`, `lang/en.php`.
### Supporting Changes
- `tests/run.php` — new feature/migration-style integration tests; multipart helper; date formatter tests.
- `README.md` — features, schema auto-upgrade, tests layout.
- Remove obsolete `templates/admin/password.php`.

## Implementation Steps
### Step 1: Setup
- [x] Create `/cwf-newtask` task 2 branch and scratch directory.
- [x] Review existing Task-1 code and oat.ink documentation via Context7.

### Step 2: Core Implementation
- [x] Extend schema/init/lang/settings and domain repositories.
- [x] Implement public design, routes, search/pagination, sitemap/downloads/logo.
- [x] Implement admin pages/downloads CRUD, tabs, settings fieldsets, live theme preview, login captcha.
- [x] Add automatic idempotent schema upgrade + opcache data-file invalidation.

### Step 3: Testing
- [x] Extend PHP test suite (462 assertions passing).
- [x] Write and run Browser skill Playwright E2E (80 assertions passing, 8 screenshots).

### Step 4: Documentation
- [x] Update README and task docs/changelog.
