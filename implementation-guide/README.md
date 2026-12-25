# Blog CMS — Implementation Guide

CWF (Coding with Files) project documentation for **Blog CMS** (`slimspa` on GitHub:
https://github.com/abda11ah/slimspa).

Source of truth for the project brief: [`../AGENTS.md`](../AGENTS.md) (gitignored in this repo).

## Project overview

Blog CMS is a lightweight multilingual (French / English) blog CMS built as a
server-rendered Single Page Application shell powered by a PHP backend
(FrankenPHP) and SQLite by default with MariaDB switching. The actual sources
in this repository are:

- **Backend**: Slim 4 (`slim/slim`, `slim/psr7`) with PSR-4 namespace `BlogCms\` in `src/`.
- **Runtime / deployment**: FrankenPHP worker mode via `index.php` and `Dockerfile`
  (`dunglas/frankenphp:1-php8.4-alpine`), `docker-compose.yml`, `Caddyfile`.
- **Database**: SQLite default (`storage/database.sqlite`, configured via `storage/database.php`)
  or MariaDB; scripts in `config/schema*.sql`, `config/init*.sql`, initializer `bin/db-init.php`.
- **Frontend**: server-rendered shell + Mujs.js partial navigation (`public/assets/mu.min.js`,
  `mu-setup.js`), oat.ink CSS/JS (`oat.min.css`, `oat.min.js`), Trix WYSIWYG
  (`trix.js`, `trix.css`), app layout/theme CSS and small enhancements in `app.css` / `app.js`.
- **i18n**: languages auto-detected from `lang/*.php` (`fr`, `en`), editable in admin,
  cached through APCu (`src/ApcuTranslationCache.php`, `src/Translations.php`).
- **Hierarchy**: category closure table (`category_closure`) for unlimited nesting and breadcrumbs.

### Features implemented in the sources

- **Public SPA**: `/`, `/category/{slug}`, `/article/{slug}`, `/page/{slug}`, `/search`,
  `/sitemap` + `/sitemap.xml`, `/downloads` + `/downloads/{id}/file`, `/site/logo`.
  XHR requests with `X-Requested-With: XMLHttpRequest` receive `<title>` + `#app` fragment.
- **Public design (oat.ink)**: header with logo/brand, search, recursive `<details>`
  category submenus, hero featured article + featured-posts sidebar, card grid, breadcrumbs,
  oat pagination and footer with language dropdown and Admin link. No topbar; footer holds
  Admin link and search is in the header.
- **Content**: articles (Trix body, optional main-menu placement, `published_at` formatted
  by per-language `date_style`, e.g. `HH-mm-ss le JJ-MM-YYYY`), static pages (no datetime),
  downloads (uploads stored under `storage/downloads` and streamed as attachments),
  dynamic sitemap HTML/XML, comments with server-side CAPTCHA.
- **Admin**: `/admin/login` (optional login CAPTCHA), dashboard, CSS-tab navigation
  (`role="tablist"`/`role="tab"`): Tableau de bord, Gérer les catégories, Gérer les
  articles, Gérer les pages, Gérer les téléchargements, Gérer les traductions, Paramètres,
  Voir le site. Settings include theme live preview (`<select id="theme">`), editable
  header/footer HTML and logo upload, sitemap/downloads menu toggles, items-per-page,
  CAPTCHA provider/login CAPTCHA, database switch and the change-password fieldset.
  New article/page/category forms autocomplete `#slug` via AJAX (`GET /admin/slug`) on
  title/name blur. Logout redirects to the public index (`/?lang=...`).
- **Security**: authenticated admin routes, CSRF validation on admin mutations,
  session hardening, login throttling, HTML escaping and rich-text allow-list sanitization,
  write-only secrets, owner-only storage files, production-safe errors.

### Admin access

- Login URL: `/admin/login`
- Username: `admin`
- Password: `admin123` (changeable from Settings)

### Setup commands

```bash
composer install
php bin/db-init.php sqlite
php -d apc.enable_cli=1 -S 127.0.0.1:8080 -t public index.php
docker compose up --build
```

## Navigation index

| Path | Purpose |
|---|---|
| [`cwf-project.json`](cwf-project.json) | CWF project configuration (`project-name`, task tracking, sandbox, alignment, security, `versioning.major_minor`) |
| [`../AGENTS.md`](../AGENTS.md) | Project brief: goal, tech stack, features, database setup, admin access, testing checklist |
| [`../README.md`](../README.md) | Setup, MariaDB, local/Docker run, Dockge, feature summary |
| [`../CLAUDE.md`](../CLAUDE.md) | CWF preamble (sentinel-wrapped block owned by CWF) |
| [`../src/`](../src/) | Slim app, controllers, repositories, services, CAPTCHA, i18n, routing |
| [`../templates/`](../templates/) | Public and admin PHP templates |
| [`../config/`](../config/) | SQLite/MariaDB schema and seed scripts |
| [`../public/assets/`](../public/assets/) | Vendored Mujs.js, oat.ink, Trix and app assets |
| Tasks | Created under this directory by `/cwf-new-task` — none yet |

## Command reference

Invoke CwF phases using the `Skill` tool (e.g. `Skill("cwf-task-plan")`). Do not manually read or follow `SKILL.md` instructions directly. All phases are mandatory; if a phase is genuinely inapplicable, mark it `Skipped` via the workflow process — do not silently omit it.

| Skill | Purpose |
|---|---|
| `Skill(cwf-init)` | Initialise the CWF system for a project (this step) |
| `Skill(cwf-config)` | Configure CWF system paths and settings |
| `Skill(cwf-new-task)` | Create a categorised implementation guide (hierarchical) |
| `Skill(cwf-new-subtask)` | Create a sub-implementation task within an existing task |
| `Skill(cwf-current-task)` | Manage the current task stack for context tracking |
| `Skill(cwf-delete-task)` | Delete the most-recent task (reverse of `/cwf-new-task`) |
| `Skill(cwf-status)` | Show progress across the implementation guide hierarchy |
| `Skill(cwf-extract)` | Extract a specific section from the implementation guide (task-based) |
| `Skill(cwf-task-plan)` | Guide through the planning phase |
| `Skill(cwf-requirements-plan)` | Guide through the requirements phase |
| `Skill(cwf-design-plan)` | Guide through the design phase |
| `Skill(cwf-implementation-plan)` | Guide through the implementation phase |
| `Skill(cwf-testing-plan)` | Guide through the testing phase |
| `Skill(cwf-implementation-exec)` | Guide through implementation execution |
| `Skill(cwf-testing-exec)` | Guide through testing execution |
| `Skill(cwf-rollout)` | Guide through the rollout phase |
| `Skill(cwf-maintenance)` | Guide through the maintenance phase |
| `Skill(cwf-retrospective)` | Guide through the retrospective phase |
| `Skill(cwf-backlog-manager)` | Show or manipulate the project backlog/changelog |
| `Skill(cwf-security-check)` | Verify file integrity and sources for the CWF system |

## Getting started

1. CWF is initialised: configuration in [`cwf-project.json`](cwf-project.json), navigation in this file.
2. Create the first task with `Skill(cwf-new-task)`.
3. Task tracking defaults to GitHub issues (`https://github.com/abda11ah/slimspa/issues`, `issues-{{number}}`), falling back to `internal-{{number}}` for tasks without an issue yet.
