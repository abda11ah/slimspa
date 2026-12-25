# Changelog

## Task 1: implement blog cms from agentsmd

### Status: Complete (2026-12-24)
### Impact: Built a lightweight multilingual Blog CMS from AGENTS.md (Slim 4, FrankenPHP worker mode, SQLite/MariaDB, closure-table categories, Trix, Mujs.js SPA, oat.ink themes, APCu i18n, hCaptcha comments) with a passing test suite.

### Changes
Added backend/controllers/repositories/templates/assets, SQLite+MariaDB schema/init scripts, Docker/Caddy packaging, README, and tests/run.php with 335 passing assertions.

## Task 2: redesign frontend and add new CMS features

### Status: Complete (2026-12-25)
### Impact: Applied the oat.ink editorial blog design and implemented the expanded AGENTS.md feature set with a passing PHP suite (455 assertions) and Browser skill Playwright E2E (75 assertions).

### Changes
- New public layout: topbar with dynamic language dropdown, header brand/logo/nav/search, recursive CSS category submenus, hero + featured posts + card grid, section headings, oat pagination/breadcrumbs, footer Admin link.
- Static pages CRUD (no datetime), article `published_at`/`in_menu` with per-language `date_style` formatting, dynamic sitemap page + XML, public downloads with admin upload/stream/delete.
- Admin CSS tabs, Settings fieldsets for header/footer/logo image, sitemap/downloads menu toggles, items-per-page, login CAPTCHA, password fieldset inside Settings; live theme preview on `<select id="theme">`; dynamic admin language dropdown.
- Front/admin search + oat pagination; safe upload storage; automatic idempotent schema upgrade for existing databases; DataFile opcache invalidation.
- SQLite/MariaDB schema/init updates, lang fr/en keys, README updates, tests/run.php extended.
- Fixed MuJS intercepting `/admin`, download-file and XML links (native full-page navigation + `mu-disabled` guards), added public navigation/language links on the admin login page, and made logout redirect to the public index (`/?lang=...`) instead of looping on `/admin/login`.
- Removed the public `.topbar` bar entirely and dropped the footer search link; footer Admin link remains and the dynamic language dropdown moved into the footer.
- Added AJAX slug autocomplete on new article/page/category admin forms when the title/name input loses focus (`GET /admin/slug`).
