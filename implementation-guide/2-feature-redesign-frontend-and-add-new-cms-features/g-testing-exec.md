# Redesign frontend and add new CMS features - Testing Execution
**Task**: 2 (feature)

## Task Reference
- **Tracker ID**: internal-2
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/2-redesign-frontend-and-add-new-cms-features
- **Template Version**: 2.2

## Goal
Execute planned tests and record results.

## Test Results

### PHP suite
Command: `php -d apc.enable_cli=1 tests/run.php`
Result: `Passed: 455, Failed: 0` (exit 0)

Coverage added: date_style formatter; static pages; article menu/date; front/admin search + pagination + items_per_page; downloads upload/stream/permissions/delete; header/footer/logo upload and sanitization; sitemap page/XML/menu toggles; admin tabs; password fieldset; dynamic language dropdown; live theme persistence; login CAPTCHA enable/reject/accept/disable. Existing Task-1 tests all pass. `DataFile` opcache invalidation fixed intermittent stale MariaDB config switch test.

### Browser skill E2E
Command: `node /tmp/claude-0/cwf-home-client-projects-slimspa/task-2/browser-e2e.cjs`
Result: `Browser E2E passed: 75 assertions` (exit 0)
Evidence: log `/tmp/opencode/task2-browser-e2e-final.log`; screenshots in `/tmp/claude-0/cwf-home-client-projects-slimspa/task-2/shots/` (`01-home-fr.png`, `02-spa-home.png`, `03-admin-dashboard.png`, `04-home-sepia-custom.png`, `05-nested-submenu.png`, `06-article-dated.png`, `07-home-pagination.png`, `08-downloads.png`).
Verified: editorial design/oat styles, dynamic lang dropdown, SPA marker + back navigation, admin tabs/login/lang switch, live theme preview not persisted until save, settings upload/header/footer/toggles, 3-level categories/submenus/breadcrumbs, Trix page/article, date_style output `14-30-05 le 25-12-2026`, oat pagination/search, downloads upload/stream/delete, sitemap HTML/XML, comment CAPTCHA invalid/valid, login CAPTCHA enable/disable, no console/page errors.

### Manual / migration
- Old-schema SQLite connection auto-added `pages`, `downloads`, `articles.in_menu`, `articles.published_at` and new settings defaults.
- PHP lint across `src/`, `templates/`, `bin/` clean.

## Status
**Status**: Finished
**Next Action**: /cwf-rollout
**Blockers**: None
