# Blog CMS

Lightweight multilingual (French / English) blog CMS built as a server-rendered
Single Page Application shell using **Slim 4**, **FrankenPHP** (worker mode),
**SQLite** (default) or **MariaDB**, **Mujs.js** partial navigation, **oat.ink**
themes, **Trix** rich text, **APCu**-cached translations, and a closure-table
category hierarchy with a hCaptcha-protected public comment form.

## Requirements

- PHP 8.2+ CLI with `pdo_sqlite`, `pdo_mysql` (optional), `mbstring`, `dom`,
  `curl`, and `apcu` (recommended; translations fall back to per-request memory
  without it)
- Composer
- Docker (only for the FrankenPHP deployment; local tests do not need it)

## Setup

```bash
composer install
php bin/db-init.php sqlite
```

`bin/db-init.php` applies `config/schema.sql` and `config/init.sql`, creates
`storage/database.sqlite` and `storage/database.php` (mode `0600` in a `0700`
directory). Default seed data creates the admin user `admin` / `admin123`, the
`fr` and `en` language files, sample categories and articles, and default
settings. Re-running `php bin/db-init.php sqlite` on an existing database is
refused unless `--force` is given (which reinitialises it).

### MariaDB

Create a database and user, set the connection fields in `storage/database.php`
(or from the admin Settings page), then apply the MariaDB scripts:

```bash
mysql -u blogcms -p blogcms < config/schema.mariadb.sql
mysql -u blogcms -p blogcms < config/init.mariadb.sql
```

Or run `php bin/db-init.php mariadb` after filling `storage/database.php`.
Switching back to SQLite is always possible by editing `storage/database.php`
(restore `'driver' => 'sqlite'`) even when MariaDB is unreachable.

### Run locally (PHP built-in server)

```bash
php -d apc.enable_cli=1 -S 127.0.0.1:8080 -t public index.php
```

Open http://127.0.0.1:8080/ for the public site and
http://127.0.0.1:8080/admin/login for the admin panel (`admin` / `admin123`).
The document root is `public/`; `index.php` is the front controller and worker
entry, and PHP's built-in server serves `public/assets/*` directly.

### Run with Docker (FrankenPHP worker mode)

```bash
docker compose up --build
```

The image is based on `dunglas/frankenphp:1-php8.4-alpine` with
`APP_ENV=production`; the default host port is `8088` (override with
`WEB_PORT=8080 docker compose up --build`). The Caddyfile roots at `/app/public` (serving static
assets directly) and configures the FrankenPHP worker at `/app/index.php` with
`match *` so non-static requests run through `index.php` in worker mode.
`storage/` and `lang/` are mounted for persistence and admin edits.

### Manage with Dockge (optional)

Dockge can manage this project directory as a Compose stack directly. For
example, run Dockge locally with the project's parent directory as the stacks
directory, then open the `slimspa` stack in the Dockge UI:

```bash
docker run -d --name dockge --restart unless-stopped -p 5001:5001 \
  -v /var/run/docker.sock:/var/run/docker.sock \
  -v /opt/dockge/data:/app/data \
  -v /path/to/projects:/path/to/projects \
  -e DOCKGE_STACKS_DIR=/path/to/projects \
  louislam/dockge:1
```

Click **Restart** in the stack view after changing `docker-compose.yml` or
rebuilding the image; `storage/` and `lang/` persist across restarts.

## Features

- **Public editorial design (oat.ink)**: top utility bar with dynamic language
  dropdown, editorial header with brand/logo and search, recursive pure-CSS
  `<details>` category submenus (unlimited depth), hero featured article +
  featured-posts sidebar, card grid, oat.ink pagination (`menu.buttons`),
  breadcrumbs, alert/card/form components and footer with Admin link.
- **Content**: articles (Trix WYSIWYG, optional main-menu placement, publish
  datetime formatted by the per-language `date_style` pattern, e.g.
  `HH-mm-ss le JJ-MM-YYYY`), static pages (no datetime, optional main-menu
  placement), unlimited category nesting with closure-table breadcrumbs, and
  public downloads with file uploads stored outside the web root (streamed with
  `Content-Disposition: attachment`). Dynamic `/sitemap` page plus `/sitemap.xml`.
- **Admin**: `/admin/login` (optional hCaptcha/CAPTCHA challenge controlled from
  Settings), dashboard, CSS-tab navigation (`role="tablist"`/`role="tab"`),
  category/article/page/download CRUD with search + oat pagination, translation
  editor with dynamic language dropdown, theme switcher (`default`, `light`,
  `dark`, `sepia`, `ocean`, `forest`) with instant preview (saved only on
  submit), editable header/footer HTML and logo image, sitemap/downloads menu
  toggles, items-per-page setting, CAPTCHA/provider/login settings, database
  switch, and the change-password fieldset inside Settings.
- **Public SPA**: `/`, `/category/{slug}`, `/article/{slug}`, `/page/{slug}`,
  `/search`, `/sitemap`, `/downloads`; Mujs.js sends
  `X-Requested-With: XMLHttpRequest`, and the server returns `<title>` plus the
  `#app` fragment for those requests and the full shell otherwise. Failed
  fragment requests keep Mujs.js' native error fallback enabled.
- **Comments**: validation, server-side CAPTCHA verification (hCaptcha by
  default, `test` provider only when `APP_ENV=test`), fail-closed when
  unconfigured or the verification call fails.
- **i18n**: available languages are autodetected from `lang/*.php` files (the
  shipped files are `lang/fr.php` and `lang/en.php`; adding e.g.
  `lang/de.php` makes German available automatically). Each language file is
  editable from the admin panel, served through APCu (60 s TTL, invalidated on
  save), with `?lang=<code>` locale selection, a French default (or the first
  detected locale), fallback across detected locales then the key, and language
  dropdowns generated from the detected list (`language_name` in each file
  supplies its label).
- **Schema upgrades**: `Database::connect()` idempotently adds the Task-2
  `pages`/`downloads` tables, article `in_menu`/`published_at` columns and new
  default settings to existing SQLite/MariaDB databases; fresh installs still
  use `config/schema*.sql` and `config/init*.sql`.
- **Security**: authenticated admin routes, CSRF tokens on admin mutations,
  session ID regeneration, idle (30 min) and absolute (8 h) expiration,
  `password_hash(PASSWORD_DEFAULT)`, login throttling (5 failures / 15 min lock),
  HTML escaping, full rich-text allow-list on save and render, write-only
  secrets, owner-only (`0600`/`0700`) storage files, upload validation and
  random stored filenames, production-safe errors. `APP_ENV` is a closed set
  (`production`, `development`, `test`); unset or unrecognised values behave as
  production.

## Tests

```bash
php tests/run.php
```

The single command runs unit checks (repositories/closure table, slug, rich
text, date formatting, translations and cache façade/APCu, CAPTCHA, database
config switching) and HTTP integration checks against a PHP built-in server with
isolated temporary config/lang/storage copies (including static pages, article
menus/dates, downloads upload/stream/delete, search/pagination, editable
header/footer/logo, login CAPTCHA, sitemap), plus the worker-mode stub check and
static Docker/Caddyfile checks. No Docker daemon, live hCaptcha or MariaDB
server is required. A Playwright browser walkthrough lives in the task scratch
directory (not committed).

## Project layout

- `index.php` — front controller / FrankenPHP worker entry
- `src/` — Slim app, controllers, repositories, services, sanitizer, captcha
- `templates/` — public and admin PHP templates
- `public/assets/` — vendored `mu.min.js`, `mu-setup.js`, `oat.min.css/.js`,
  `trix.js/.css`, plus `app.css` (theme/layout) and `app.js` (live theme
  preview, dynamic language dropdowns, minimal submenu handling)
- `config/` — SQL schema/seed scripts (SQLite and MariaDB)
- `lang/` — editable language files
- `storage/` — runtime database/config/secrets/uploads/downloads (git-ignored, owner-only)
- `tests/run.php` — test suite
- `Dockerfile`, `docker-compose.yml`, `Caddyfile` — FrankenPHP deployment
