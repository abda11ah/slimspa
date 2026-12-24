# Implement Blog CMS from AGENTS.md - Design
**Task**: 1 (feature)

## Task Reference
- **Tracker ID**: internal-1
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/1-implement-blog-cms-from-agentsmd
- **Template Version**: 2.2

## Goal
Define architecture and design decisions for Implement Blog CMS from AGENTS.md.

## Architecture Preferences
Composition over inheritance. Interfaces over singletons. Explicit over implicit.

## Key Decisions
### Existing code (from a-)
- none: a- named none (the repository holds only `AGENTS.md`, `implementation-guide/` and the CWF bootstrap).

### Architecture Choice
- **Decision**: A small Slim 4 application composed of one front controller (`index.php`), per-request `Runtime` service graph, thin controllers, PHP repositories over PDO, server-rendered PHP templates (full shell or partial fragment), and vendored micro-JS assets. No ORM, no template engine, no SPA framework, no build step.
- **Rationale**: The fixed stack is already minimal (Slim + Mujs.js + oat.ink + Trix); plain PHP templates and a repository layer keep the code small enough to test with PHP alone and match the brief's "lightweight" goal. A per-request Runtime makes worker-mode state isolation automatic and lets admin database-setting changes take effect on the next request.
- **Trade-offs**: **Simple** and **Efficient** are favoured over ORM conveniences (no migration framework, hand-written portable SQL) at a cost of roughly one extra query per page; **Correct** is favoured over **Simple** in security controls (CSRF, session handler, sanitisation, throttling, owner-only files) costing roughly a quarter of the code base.

### Technology Stack
- **Frontend**: Vendored Mujs.js (`@digicreon/mujs` 1.6.0, `mu.min.js` + `mu-setup.js`) for AJAX partial navigation, oat.ink CSS/JS for styling with named CSS-variable themes, Trix 2.x for article rich text, one small `app.css`.
- **Backend**: PHP 8.2+ with Slim 4.16 and Slim PSR-7 1.9 (`slim/slim`, `slim/psr7`), PHP templates, PHP native sessions stored in a PDO `sessions` table (custom `SessionHandlerInterface`).
- **Database**: PDO with SQLite default (`storage/database.sqlite`) and a switchable MariaDB PDO driver (`mysql:` DSN) selected from `storage/database.php`. `config/schema.sql` + `config/init.sql` for SQLite; `config/schema.mariadb.sql` + `config/init.mariadb.sql` for MariaDB.
- **Caching**: APCu via a `TranslationCache` façade (`ApcuTranslationCache` when the extension is available, `ArrayTranslationCache` fallback/test double), 60-second TTL and explicit delete on translation save.

## System Design
### Component Overview
- **`index.php` (front controller / worker entry)**: In FrankenPHP worker mode runs a `frankenphp_handle_request` loop that builds a fresh Slim app per request and emits the response; each iteration and the request handler are wrapped in try/catch/finally so one failing request logs and returns a generic 500 without stopping the worker loop. Under other SAPIs (including local `cli-server`) the same `$handleRequest` wrapper is used: `Runtime` services (PDO, captcha verifier, session) are constructed lazily on first use so database/config failures are caught by the app's Slim `ErrorMiddleware` and rendered as friendly/actionable HTML (naming the config file and recovery path, no stack traces in production); only failures outside the middleware (app construction) fall back to a generic 500. In `cli-server` mode returns `false` for existing files under `public/` so PHP's built-in server serves static assets; asset serving is left to the web server in every mode (no front-controller asset route).
- **`Config` / `DataFile` / `SecretStore` / `DatabaseConfigWriter`**: `Config` resolves fixed root-relative paths and parses validated `APP_ENV` (closed set; unknown behaves as production); path/count/CAPTCHA-endpoint environment overrides are honoured only when `APP_ENV` is exactly `test`, and traversal-shaped override values are refused (tests prove production ignores them). `DataFile` is the single atomic PHP data-file helper (`var_export` data-only payload, temp file + rename, `0600`/`0700` permissions); failed writes leave the previous file untouched, remove the temp file and throw an actionable error, and a permission-hardening failure is an error rather than silently accepted. `DataFile` also owns reading: a missing file reads as empty, while an unparseable/non-array database configuration surfaces an actionable error naming the file and recovery path instead of a fatal; a missing/corrupt secrets file yields no secret so the CAPTCHA verifier resolves `null` (fail-closed). `SecretStore` owns the owner-only CAPTCHA secrets file (`storage/secrets.php`); `DatabaseConfigWriter` owns the typed database connection configuration for `storage/database.php` (driver fields, password-preserving save/revert) and delegates its atomic write directly to `DataFile`; `Translations` uses `DataFile` for `lang/*.php`. `Database` treats an unknown driver in the config file as an actionable configuration error naming the file and recovery path.
- **`Database` / `DatabaseException`**: Build the PDO connection from the config file (SQLite pragmas: foreign keys on, `busy_timeout=5000`; MariaDB `mysql:` DSN), validate that the schema exists, and throw actionable messages naming the config file and recovery/init path for connection/schema/unknown-driver errors. Query-time failures are distinct: timeout/locked writes are mapped to a retryable 503 (`ServiceUnavailableException`) and write-time unique-constraint violations to a 422 validation error, with the repository transaction rolled back first — never a config-recovery message. Implement `transaction()` and parameterised query helpers.
- **Repositories (`CategoryRepository`, `ArticleRepository`, `CommentRepository`, `Settings`)**: All SQL lives here. `CategoryRepository` owns closure-table maintenance (create, reparent in transaction, cycle check, delete refusal, breadcrumbs, tree). `ArticleRepository::delete` removes comments in the same transaction. `Settings` uses the `settings` table with defaults; theme reads fall back to the default theme for an unknown stored value, while admin settings saves reject an unknown theme with a validation error.
- **`Translations` + `TranslationCache`**: The locale is resolved to a closed set of shipped codes (`fr`, `en`) before any path, cache key or map lookup is formed; an unknown or absent `?lang` maps to `fr`, and `save` accepts only a locale from that closed set. Paths are always the fixed `lang/<validated-locale>.php`; traversal-shaped values can never become path components. Load through the cache façade, provide fallback (requested → other locale → key); missing/unreadable/corrupt (non-array) locale files degrade to an empty map so the fallback still runs and failed loads are not cached. Validate keys (`^[a-z0-9_]{1,64}$`), save via `DataFile` safely (`var_export`), invalidate the locale cache key. Tests include traversal-shaped `?lang=` and admin locale values asserting no file outside `lang/` is read or written and the public request falls back to French.
- **`Slug`**: One normaliser (`iconv`/`Normalizer` transliteration, lowercase, `[^a-z0-9]+` → `-`, trim, 80-char cap) and one resolver (explicit duplicate rejected after normalisation; blank slug derived from source with `-2`, `-3` suffix inside the cap).
- **`RichText`**: DOMDocument allow-list sanitiser applied on save and render (tags + attributes allow-list, URL scheme restriction, dangerous elements removed). Fail-closed on parse failure: never returns raw HTML; falls back to escaped plain text. Encoding is normalised, fragments are wrapped before parsing and libxml errors are collected/suppressed; tests assert valid Trix preservation and malformed-input handling.
- **`Auth` / `Csrf` / `DbSessionHandler`**: Login with `password_verify`, `password_hash(PASSWORD_DEFAULT)`, 5 failures/15 min lockout (test overrides), session ID regeneration, idle/absolute lifetime checks, logout, current-password re-entry password change, DB-backed sessions with bounded retention (expired rows deleted lazily on read and swept on write), `login_attempts` rows pruned older than the lockout window, CSRF token in session for admin mutating requests.
- **Captcha classes (`CaptchaVerifier`, `HcaptchaVerifier`, `TestCaptchaVerifier`)**: `Runtime::captchaVerifier()` returns the configured verifier or `null` (fail-closed): `hcaptcha` with a stored secret yields `HcaptchaVerifier` (injectable transport/curl with timeout, any transport/parse error fails); `test` yields `TestCaptchaVerifier` only when `APP_ENV=test`; anything else yields `null`, and the comment handler rejects when it is `null`.
- **Slim `ErrorMiddleware` + `ErrorHandler`**: Slim 4's packaged `addErrorMiddleware()` is reused as the outermost middleware, with `ErrorHandler` registered as its default error handler: it maps 404/405/403-CSRF/422-validation/503-busy/database/uncaught exceptions to friendly HTML — production shows no stack traces, debug/test shows message details; document requests get the full shell and `X-Requested-With` requests get the partial error fragment; all errors are logged server-side. The error-render path loads only file-based translations through the closed-set locale resolver, uses a fixed default theme, and never queries a repository or the session, so a database outage cannot fail the error page itself. Unauthenticated admin GET/POST requests are answered by auth middleware with a 303 redirect to `/admin/login` (CSRF mismatch returns 403 friendly error); neither writes state.
- **`View` + templates (`templates/public/*`, `templates/admin/*`)**: Escaping and translation helpers injected into templates; public page renders full shell or, when requested with `X-Requested-With: XMLHttpRequest`, `<title>` + `<div id="app">` fragment; admin page renders separate layout with CSRF tokens and optional Trix assets.
- **Controllers (`PublicController`, `AdminController`)**: Route handlers for public pages/comments and admin CRUD/settings/translations/password; validation errors render 422 HTML with preserved input; success redirects (POST/redirect/GET); unknown ids on admin GET edit pages render the 404 error page (shell or fragment shape) and unknown ids on admin POST update/delete return a not-found/validation error with no write (asserted by tests); a comment POST whose article slug resolves to no article returns 404 in shell or fragment shape and persists nothing (asserted by tests), and CSRF mismatch returns a friendly 403 with no write.
- **CLI/init (`bin/db-init.php`)**: Applies schema/init SQL for SQLite or MariaDB and sets owner-only permissions on created storage files; README documents both backends. Re-running on an existing database is refused (exit 3) unless an explicit `--force` is given; SQLite initialisation runs in a transaction and on failure rolls back and removes the partial file, while MariaDB reports that non-transactional DDL may be partial and exits non-zero (asserted by tests).
- **Assets (`public/assets/`)**: Vendored `mu.min.js`, `mu-setup.js`, `oat.min.css`, `oat.min.js`, `trix.js`, `trix.css`, `app.css` with theme override blocks for `light`, `dark`, `sepia`, `ocean`, `forest`.
- **Packaging (`Dockerfile`, `docker-compose.yml`, `Caddyfile`)**: `dunglas/frankenphp:1-php8.4-alpine`, PHP extensions `pdo_sqlite pdo_mysql apcu mbstring intl curl`, Caddy root `/app/public`, worker `/app/index.php`, `APP_ENV=production`; compose mounts project and exposes port.
- **Tests (`tests/run.php`)**: One documented command runs direct PHP unit checks (repositories, slug, rich text, translations/cache, captcha, config writer/secret perms, APP_ENV/test override gates) and HTTP integration checks against a PHP built-in server with isolated temp config/lang/storage copies, plus worker-mode stub test and static Docker/Caddyfile checks.

### Data Flow
1. Browser requests a public page → `index.php` → per-request `Runtime` → Slim middleware (Slim `ErrorMiddleware` with `ErrorHandler` outermost, then session, CSRF, auth, routing) → `PublicController` loads settings/categories/articles/comments → `View` renders full shell or `#app` fragment (discriminated by `X-Requested-With: XMLHttpRequest`); any exception is rendered by the Slim error handler as friendly HTML (full shell or partial error fragment) without stack traces in production.
2. SPA link click → Mujs.js fetches the same URL with `X-Requested-With: XMLHttpRequest` → server returns `<title>` + `<div id="app">…</div>` partial → Mujs.js swaps `#app`, updates title/history; errors keep the library's native error fallback enabled.
3. Admin form POST → session middleware starts DB session → CSRF middleware validates `_csrf` → auth middleware checks session → `AdminController` validates fields, sanitises rich text, resolves slug → repository transaction writes DB (closure table for categories) → redirect with flash message.
4. Translation edit → `AdminController` → `Translations::save` validates keys, writes `lang/<locale>.php` through `DataFile` (atomic temp/rename; failures leave the old file intact and surface an error) → cache façade deletes the locale key → next request reloads (APCu) and serves the new string.
5. Worker request → `frankenphp_handle_request` calls the handler, which constructs a fresh app/`Runtime` from current globals and discards all state; the call is wrapped in try/catch/finally so one failed request never stops the loop and the next request cannot observe previous locale/auth/data.

## Interface Design
### API Endpoints
- `GET /` - Public home: category tree and latest articles (shell or fragment).
- `GET /category/{slug}` - Public category page: breadcrumbs, child categories, articles (shell or fragment).
- `GET /article/{slug}` - Public article page: breadcrumbs, sanitised body, comments, comment form (shell or fragment).
- `POST /article/{slug}/comment` - Validate comment fields and server-side CAPTCHA; persist and redirect on success, 422 HTML on validation/CAPTCHA failure.
- `GET /admin/login`, `POST /admin/login`, `POST /admin/logout` - Login form, credential check (throttled/generic errors), logout.
- `GET /admin` - Dashboard with counts and navigation.
- `GET /admin/categories`, `GET /admin/categories/new`, `POST /admin/categories`, `GET /admin/categories/{id}/edit`, `POST /admin/categories/{id}`, `POST /admin/categories/{id}/delete` - Category tree CRUD/move/delete.
- `GET /admin/articles`, `GET /admin/articles/new`, `POST /admin/articles`, `GET /admin/articles/{id}/edit`, `POST /admin/articles/{id}`, `POST /admin/articles/{id}/delete` - Article CRUD with Trix body.
- `GET /admin/translations`, `POST /admin/translations` - Edit language file values per locale.
- `GET /admin/settings`, `POST /admin/settings` - Theme, CAPTCHA provider/site key/secret (write-only), database connection configuration (write-only password).
- `GET /admin/password`, `POST /admin/password` - Change password (requires current password).
- All admin POST endpoints require `_csrf` matching the session token; validation errors return 422 with preserved input; success returns 303 redirect.

### Data Models
```
users(id INTEGER PK, username TEXT UNIQUE, password_hash TEXT, created_at TEXT)
settings(key TEXT PK, value TEXT)
categories(id INTEGER PK, parent_id INTEGER NULL FK, name TEXT, slug TEXT UNIQUE, created_at TEXT, updated_at TEXT)
category_closure(ancestor_id INTEGER, descendant_id INTEGER, depth INTEGER, PK(ancestor_id, descendant_id))
articles(id INTEGER PK, category_id INTEGER NOT NULL FK, title TEXT, slug TEXT UNIQUE, body_html TEXT, created_at TEXT, updated_at TEXT)
comments(id INTEGER PK, article_id INTEGER NOT NULL FK ON DELETE CASCADE, author_name TEXT, author_email TEXT NULL, body TEXT, created_at TEXT)
login_attempts(id INTEGER PK, username TEXT, ip TEXT, attempted_at INTEGER)
sessions(id TEXT PK, data TEXT, last_activity INTEGER)
```
Configuration files (outside the database and web root, `0600` in a `0700` directory):
```
storage/database.php: { driver: 'sqlite'|'mariadb', sqlite_path?: string,
  host?, port?, database?, user?, password? }
storage/secrets.php:  { captcha_secret?: string }
lang/fr.php, lang/en.php: { 'key' => 'translated string', ... }   (written with var_export)
```

## Constraints
- Fixed stack from `AGENTS.md`: FrankenPHP worker mode (`docker-compose.yml` + `dunglas/frankenphp` Alpine), Slim, SQLite default/MariaDB switch, Mujs.js partial navigation, oat.ink themes, Trix, APCu-backed translations, closure-table categories, hCaptcha-protected comments.
- Security: hashed passwords, CSRF on admin mutations, session regeneration/expiry/cookie flags, full rich-text allow-list applied on save and render (fail-closed on parse failure), CAPTCHA fail-closed on any verification error/unconfigured state, write-only secrets never echoed/logged, owner-only permissions on secret/config/DB files, public/ docroot (web server serves static assets) plus default-deny front-controller routing (only named routes; blocked-path tests include `/config/*`, `/src/*`, `/templates/*`, `/storage/*`, `/lang/*`, `/tests/*`, `/bin/*`, `/vendor/*`, dotfiles, `implementation-guide/`, packaging files), environment path overrides honoured only when `APP_ENV=test` and traversal refused, production mode fail-closed on unknown `APP_ENV`.
- Local verification without Docker/internet: PHP CLI + built-in server tests for all HTTP/unit flows; Docker/Caddy configuration statically checked; no live hCaptcha or MariaDB server required (test provider, injectable transport, config-file switch evidence). Production-mode tests use the fixed root-relative storage config (never test path overrides).

## Decomposition Check
Review these signals to determine if this task should be broken into subtasks:
- [ ] **Time**: Will this take >1 week? No.
- [ ] **People**: Does this need >2 people working on different parts? No.
- [x] **Complexity**: Does this involve 3+ distinct concerns? Yes — schema/DB, backend/auth, frontend SPA, admin UI, i18n, CAPTCHA, packaging.
- [ ] **Risk**: Are there high-risk components that need isolation? No — fallbacks and static checks mitigate runtime availability.
- [x] **Independence**: Can parts be worked on separately? Partially; the deliverable is one integrated CMS.

**Assessment**: kept as one task, consistent with a- and b-.

## Validation
- [x] Design review completed (rounds recorded in `plan-reviews/design/`)
- [x] Architecture approved — run under the round-limit route; findings applied
- [x] Integration points verified against Slim 4 / Mujs.js / FrankenPHP docs

## Status
**Status**: Finished
**Next Action**: /cwf-implementation-plan
**Blockers**: None identified

**See `.cwf/docs/workflow/phases.md#status-values` for valid status values**

## Actual Results
Design delivered and followed in implementation: per-request Runtime, DataFile, Slim ErrorMiddleware + ErrorHandler, closure-table repository, fail-closed sanitiser/CAPTCHA, closed-set locale/theme/driver, Docker/Caddy worker.

## Lessons Learned
Naming one owner per config file and one home per helper reduced duplication; error rendering kept DB/session-free.
