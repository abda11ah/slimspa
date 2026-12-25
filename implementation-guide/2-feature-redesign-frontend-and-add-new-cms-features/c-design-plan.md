# Redesign frontend and add new CMS features - Design
**Task**: 2 (feature)

## Task Reference
- **Tracker ID**: internal-2
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/2-redesign-frontend-and-add-new-cms-features
- **Template Version**: 2.2

## Goal
Define architecture and design decisions for Redesign frontend and add new CMS features.

## Key Decisions
### Existing code
- Public/admin layouts, controllers, repositories, settings, schema/lang/assets/tests: **changes** to add features and design while preserving existing routes/contracts.
- SPA contract (`<title>` + `#app` fragment) and oat/Trix/Mujs vendored assets: **stays**.

### Architecture Choice
- Keep Slim controllers + repository classes; add `PageRepository`, `DownloadRepository`, and `DateFormatter`.
- `View::publicPage`/`adminPage` pass full template vars to layout so shell chrome (menu/locales/user) renders outside `#app` while SPA replaces `#app` only.
- `PublicController` builds one `shellVars()` map for header/footer/menu/settings, rendered by `_header.php` / `_footer.php` (with safe defaults for DB-error pages).
- Recursive `<details>/<summary>` submenus handled in pure HTML/CSS (oat.ink details styling) with minimal JS to close outside clicks; infinite depth is recursive rendering.
- Admin CSS tabs use oat.ink `role="tablist"` + `<a role="tab">`.
- Logo/downloads stored under `storage/uploads` and `storage/downloads` (owner-only), served via controller routes; downloads always `attachment`.
- `Database::migrate()` idempotently upgrades older schemas; fresh installs still use SQL scripts.
- `DataFile` invalidates opcache on mutable data files before/after writes.

### Technology Stack
- Frontend: existing oat.ink CSS/JS, Mujs.js, Trix, small `app.js` (theme preview, language select navigation, submenu outside-click).
- Backend: Slim 4, FrankenPHP worker-compatible per-request `Runtime`, APCu translations.
- Database: SQLite default / MariaDB switchable; new `pages`, `downloads` tables and article columns/settings added to both schema scripts.

## Interface Design
### Routes added
- Public: `GET /page/{slug}`, `/search`, `/sitemap`, `/sitemap.xml`, `/downloads`, `/downloads/{id}/file`, `/site/logo`.
- Admin: `/admin/pages[/new|/{id}/edit|/{id}|/{id}/delete]`, `/admin/downloads[/new|/{id}/edit|/{id}|/{id}/delete]`.
- Existing `/admin/password` GET renders Settings with the password fieldset; POST remains the password mutation endpoint.

### Data Models
- `articles`: + `in_menu` int default 0, `published_at` datetime/text nullable.
- `pages`: id, title, slug unique, body_html, in_menu, created_at, updated_at.
- `downloads`: id, title, description, filename (random stored), original_name, mime, size, created_at.
- `settings`: + `login_captcha_enabled`, `header_html`, `footer_html`, `logo_filename`, `sitemap_in_menu`, `downloads_in_menu`, `items_per_page`.

## Constraints
- Must not break existing PHP test suite or SPA partial contract.
- hCaptcha/test CAPTCHA fail-closed; test provider only under `APP_ENV=test`.
- Upload limits: logo 2 MB (png/jpg/gif/webp), download 20 MB; filenames sanitized.
