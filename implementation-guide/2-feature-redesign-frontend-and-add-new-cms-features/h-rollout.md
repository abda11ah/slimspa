# Redesign frontend and add new CMS features - Rollout
**Task**: 2 (feature)

## Task Reference
- **Tracker ID**: internal-2
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/2-redesign-frontend-and-add-new-cms-features
- **Template Version**: 2.2

## Goal
Coordinate safe cutover of the redesigned frontend and new CMS features.

## Rollout Notes
- Existing SQLite/MariaDB databases are upgraded automatically on connect (`Database::migrate()` adds `pages`, `downloads`, article `in_menu`/`published_at`, and default settings). Fresh installs continue to use `config/schema*.sql` + `config/init*.sql` (now including sample pages/articles).
- Docker/FrankenPHP packaging is unchanged; `storage/` mount now also persists `storage/uploads` (logo) and `storage/downloads` (public downloads).
- New optional settings default safely (`items_per_page=6`, sitemap/downloads menu visible, login CAPTCHA off, header/footer empty, no logo).
- Operator notes: set CAPTCHA provider to `hcaptcha` with site key/secret before enabling login CAPTCHA in production; `test` provider is only accepted under `APP_ENV=test`.
- No data migration command required; rollback = deploy previous image/code (new columns/tables are additive and ignored by Task-1 code).

## Validation
- PHP suite 474/474 pass; Browser skill E2E 75/86 assertions pass with screenshots and no console errors.
