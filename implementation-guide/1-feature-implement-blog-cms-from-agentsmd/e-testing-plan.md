# Implement Blog CMS from AGENTS.md - Testing Plan
**Task**: 1 (feature)

## Task Reference
- **Tracker ID**: internal-1
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/1-implement-blog-cms-from-agentsmd
- **Template Version**: 2.2

## Goal
Define test strategy and validation approach for Implement Blog CMS from AGENTS.md.

## Test Strategy
### Test Levels
- **Unit Tests**: Direct PHP checks of slug rules, rich-text sanitisation, translation facade/cache/APCu adapter, CAPTCHA verifier failure paths, closure-table category repository, article/comment cascade, database config writer and connection errors, APP_ENV closed set, SQLite init CLI permissions.
- **Integration Tests**: HTTP checks against a PHP built-in server with isolated temp SQLite database, config/secrets/lang/storage dirs and session cookie clients covering public pages/fragments, assets/blocked paths, auth/session/CSRF, category/article/comment/translation/settings/password flows.
- **System Tests**: Worker-mode stub invoking `index.php` for two requests with different locales; production-mode server tests (missing DB friendly error, test CAPTCHA provider rejected); idle/absolute session expiry and lockout/unlock servers with test overrides.
- **Acceptance Tests**: Static packaging checks (Dockerfile/compose/Caddyfile/schema MariaDB keyword test/README commands) and AGENTS.md testing checklist mapping.
- **Live Deployment Tests (Docker/Compose + Dockge)**: Build and run the project as a live Docker Compose stack managed through a local Dockge instance, with Composer dependencies deployed inside the image; verify worker-mode serving, persistence, reachability and admin/public flows.
- **Live Browser E2E Tests (Browser skill)**: Drive the live deployed site through the Browser skill to verify the AGENTS.md checklist in a real browser: admin login/dashboard, nested category CRUD + breadcrumbs, Trix article CRUD, SPA partial navigation/history, theme switching, translations/APCu behaviour and comment CAPTCHA fail-closed/accept paths.

### Test Coverage Targets
- **Overall Coverage**: every FR1–FR10 and NFR critical path exercised by `tests/run.php`, plus the live Docker/Dockge deployment and Browser skill checklist.
- **Critical Paths**: 100% — login/CSRF/CRUD/comments/captcha/theme/i18n/db switch/worker/error paths each have explicit assertions locally and in the live browser checklist.
- **Edge Cases**: duplicate/derived/empty slugs, cycle moves, delete guards, malformed rich text, missing/corrupt lang files, transport failure, unconfigured CAPTCHA, traversal/unknown APP_ENV, file permissions, container restart persistence, blocked private paths through the live container.
- **Regression**: single deterministic local suite runnable with `php tests/run.php` (no Docker/internet required), plus live deployed stack smoke and browser E2E tests.

## Test Cases
### Functional Test Cases
- **TC-1**: Admin authentication and dashboard (AC1) — Given seeded SQLite DB, When admin logs in at `/admin/login` with `admin`/`admin123`, Then 303 to `/admin`, dashboard renders; wrong/unknown credentials return the same generic 401; hashed password verified; sign-out ends session; password change requires current password and accepts new password.
- **TC-2**: Category CRUD, closure table and breadcrumbs (AC2) — Given authenticated admin, When creating root/child/grandchild with derived/explicit slugs, Then public category page shows breadcrumbs; duplicate/empty slugs and unknown parents return 422; cycle move rejected with closure unchanged; non-empty delete refused; empty delete removes closure rows.
- **TC-3**: Article CRUD with Trix and sanitisation (AC3) — Given Trix form assets and category-existing check, When creating/editing/deleting articles with script/on*/javascript payloads, Then stored/rendered HTML strips them, safe markup preserved, explicit duplicate rejected, derived collisions suffixed, accented titles normalised, delete cascades comments.
- **TC-4**: SPA partial navigation contract (AC4) — Given public route, When requested without `X-Requested-With`, Then full shell with mu/oat assets; with header, Then `<title>` + `#app` fragment; 404 XHR returns partial error and non-XHR returns full error; shell setup does not disable error fallback.
- **TC-5**: Public comments + CAPTCHA (AC5) — Given CAPTCHA unconfigured/hCaptcha transport failure/test provider, When submitting with absent/wrong/valid tokens and valid/invalid fields, Then failures return 422 with nothing persisted; `test-pass` in test mode persists and displays comment; secret never echoed and stored 0600.
- **TC-6**: i18n and APCu cache (AC6) — Given fr/en lang files and cache facade, When switching `?lang=`, missing keys, editing a translation with quote/PHP syntax, Then fallbacks work, new string served after invalidation, literal text round-trips safely, APCu adapter tested with `apc.enable_cli=1`.
- **TC-7**: Theme switching (AC7) — Given admin settings, When saving theme `dark`, Then subsequent public HTML carries `data-theme="dark"` and oat assets.
- **TC-8**: Database scripts and switching (AC8) — Given SQLite schema/init and temp config, When applying scripts, Then usable DB/admin created; MariaDB config save writes owner-only config, next request selects MariaDB driver and yields actionable error naming config file, reverting to SQLite restores site; MariaDB scripts contain no SQLite-only keywords.
- **TC-9**: FrankenPHP worker mode and file reachability (AC9) — Given index.php worker loop with stub function, When handling two differing-locale requests in one process, Then second response unaffected; Dockerfile/compose/Caddyfile static checks pass; blocked paths (config/src/templates/storage/lang/tests/bin/vendor/dotfiles/implementation-guide/AGENTS/CLAUDE/packaging) 404 while assets 200.
- **TC-10**: Password/session/CSRF hardening (AC1/AC11) — Given login and admin POST, When CSRF token missing/wrong, Then 403 with no state change; cookie flags HttpOnly/SameSite=Lax/Secure(HTTPS); idle/absolute expiry redirect to login; lockout after 5 failures returns 429 then unlocks; production mode friendly error has no stack trace and rejects test CAPTCHA provider.
- **TC-11**: Composer dependency deployment and live container startup (AC9) — Given the project directory and `Dockerfile`/`docker-compose.yml`/`Caddyfile`, When Docker builds the image (deploying Composer dependencies with `composer install --no-dev --optimize-autoloader` in the build stage) and Compose starts the service with a persistent `storage/`/`lang/` mount, Then the container is running/healthy, FrankenPHP worker handles requests, `/` and `/admin/login` return 200, `php bin/db-init.php sqlite` (or entrypoint init) seeds the database, assets return 200 and blocked private paths (`/config/schema.sql`, `/src/...`, `/storage/...`, `/bin/...`, `/vendor/...`, `.git/*`, `implementation-guide/...`) return 404 through the live port.
- **TC-12**: Local Docker + Dockge stack registration (AC9) — Given Docker Engine and the Docker Compose plugin are installed locally and Dockge (https://github.com/louislam/dockge) is running locally, When the project directory is added to Dockge as a Compose stack using the project's `docker-compose.yml` and started from Dockge, Then Dockge lists the stack as running, the mapped host port serves the CMS, logs contain no fatal errors, and a container restart preserves data written to `storage/` and `lang/`.
- **TC-13**: Live Browser E2E via Browser skill (AGENTS.md checklist) — Given the live deployed stack with Composer dependencies deployed, When using the Browser skill to navigate the real site, Then: `/admin/login` logs in with `admin`/`admin123` and dashboard is visible; create/edit/delete nested categories and verify public breadcrumbs; create/edit/delete a Trix article and verify it appears on the public category/article page; internal SPA navigation updates title/content via Mujs.js partial requests without a full reload and back/forward restores pages; admin theme switch persists to public pages; admin translation edit updates the live UI and detected language switchers (including an added `lang/de.php`) reflect the files; comment submission is rejected fail-closed when CAPTCHA is unconfigured in production, and (in a test-mode live instance with test provider) a `test-pass` comment is persisted and displayed; logout ends the session. The Browser skill records each step's result and evidence.

### Non-Functional Test Cases
- **Performance Tests**: translation cache warm-hit avoids re-read (cache facade test); page response assertions under local server; no explicit benchmark required beyond NFR1 sanity.
- **Security Tests**: hashed password, CSRF, session cookie flags, rich-text sanitisation negative cases, CAPTCHA failure modes, secrets write-only/0600, owner-only storage dir 0700, traversal override refusal, blocked paths 404, production error no trace.
- **Usability Tests**: validation errors return 422 with preserved form values (title/name/slug/comment fields) and friendly localized messages.
- **Reliability Tests**: category closure rollback on rejected cycle, article/comment cascade, SQLite missing/uninitialised actionable errors, MariaDB revert path, session/login-attempt retention code, worker request isolation, live container restart persistence, Dockge stack start/stop health.

## Test Environment
### Setup Requirements
- **Local unit/integration suite**: PHP 8.2+ CLI with `pdo_sqlite`, `mbstring`, `dom`, `curl`, `apcu` (tests run with `-d apc.enable_cli=1` in server/subprocess), Composer-installed `slim/slim` + `slim/psr7`.
- **Isolated local fixtures**: per-run temp dirs for SQLite DB, database config, secrets, lang copy and cookie jars; no external network, container runtime, live database server or live hCaptcha is required for the local suite (hCaptcha transport failure points at a closed local port; test provider for pass path).
- **Live deployment environment**: Docker Engine + Docker Compose plugin installed locally; Dockge cloned/run locally from https://github.com/louislam/dockge with a stack directory (`/home/client/projects`, configured via `DOCKGE_STACKS_DIR`) and web UI reachable on port 5001; project directory `/home/client/projects/slimspa` listed as a Compose stack using its `docker-compose.yml`; Composer dependencies deployed inside the Docker build (`composer install --no-dev --optimize-autoloader`) and locally for direct commands; mapped host port (default 8088, override `WEB_PORT`) reachable; Browser skill available for live browser E2E (Playwright Core + headless Chromium); live CAPTCHA tests use production fail-closed + temporary test-mode instance (`APP_ENV=test`, test provider) without requiring live hCaptcha/internet.
### Automation
- Local suite command: `php tests/run.php`; custom assertion runner prints per-failure lines and exits non-zero on any failure.
- Live deployment: Docker image build + `docker compose up -d` (and the same stack managed from Dockge), followed by HTTP smoke checks and Browser skill E2E checklist execution with recorded results/screenshots.
- No CI configuration required for acceptance; both the local suite and live stack tests are scripted/documented and deterministic where the environment permits.

## Validation Criteria
- [x] All local test cases passing (`php tests/run.php`, all assertions pass, exit 0; 367 assertions after dynamic-language tests).
- [x] Coverage targets met (AC1–AC11 mapped to explicit assertions).
- [x] Performance benchmarks achieved (cache path + local response checks; no separate benchmark required).
- [x] Security validation completed (see TC-5/6/8/9/10 assertions).
- [x] Regression tests passing (single run after implementation).
- [x] TC-11 live container built with Composer dependencies deployed and HTTP smoke checks pass.
- [x] TC-12 Docker + Dockge stack added/started and healthy with persistence across restart.
- [x] TC-13 Browser skill live E2E checklist pass with recorded evidence.

## Status
**Status**: Finished
**Next Action**: /cwf-implementation-exec
**Blockers**: None identified

**See `.cwf/docs/workflow/phases.md#status-values` for valid status values**

## Actual Results
Local test plan executed in g-: `php tests/run.php` passed all 367 assertions (exit 0), covering AC1–AC11 (including dynamic language autodetection tests).

Live deployment and Browser skill E2E executed on 2026-12-25:
- **Environment**: Fedora 45 host; installed `moby-engine` 29.10.2 and `docker-compose` 5.8.1 via `dnf`; Docker daemon enabled/running; cloned `https://github.com/louislam/dockge` to `/opt/dockge` and ran `louislam/dockge:1` on `http://127.0.0.1:5001` with `DOCKGE_STACKS_DIR=/home/client/projects` (host path bind-mounted). Installed Chromium 159 (`chromium` RPM) and Playwright Core in `/opt/browser-tools`; created a local Browser skill at `/root/.config/opencode/skills/browser/SKILL.md` (skill tool returned Permission denied, so browser E2E scripts were executed directly with Playwright Core/headless Chromium following the skill workflow).
- **TC-11 PASS**: `docker compose build` deployed Composer dependencies inside the image (`slim/slim`, `slim/psr7` verified via `vendor/autoload.php` inside container); `docker compose up -d` brought `slimspa-web-1` up healthy on host port 8088; `php bin/db-init.php sqlite --force` seeded SQLite; HTTP smoke: `/`, `/?lang=en`, `/admin/login`, `/assets/oat.min.css`, `/assets/mu-setup.js`, `/assets/favicon.svg` all 200; blocked private paths (`/config/schema.sql`, `/src/Database.php`, `/storage/database.sqlite`, `/storage/database.php`, `/bin/db-init.php`, `/vendor/autoload.php`, `/.git/config`, `/implementation-guide/README.md`, `/AGENTS.md`) all 404; SPA fragment returns `<title>` + `#app` partial; worker healthy metrics check passed. Added `COPY Caddyfile /etc/frankenphp/Caddyfile` so the packaged `Caddyfile` is actually used, removed `admin off` so the image's localhost healthcheck endpoint works, added `favicon.svg` and set default host port to 8088 to avoid local 8080 conflict.
- **TC-12 PASS**: Dockge UI listed `slimspa` stack (`/compose/slimspa`) as active; container shown `web` healthy on 8088; clicking Dockge **Restart** restarted the stack and returned healthy; an admin-created article "Persist Restart Article" and admin DB session survived the Dockge restart (`/article/persist-restart-article` 200 with title/body intact; admin session still valid), then the article was deleted via admin UI; `storage/` and `lang/` are bind-mounted for persistence.
- **TC-13 PASS (30/30 Browser checks, production)**: `live-browser-e2e.cjs` verified admin login/dashboard; 3-level nested category create/edit/public breadcrumbs/delete; Trix article create/edit/delete with public rendering; SPA partial navigation (`X-Requested-With: XMLHttpRequest`, `<title>` + `#app` fragment, no full reload, browser back restores home without reload); theme switch dark persists to public HTML; add/remove dynamically autodetected locale (`de-<random>`) shows in public/admin switchers and admin translation edit updates live UI; production comment CAPTCHA unconfigured rejects fail-closed (422) and displays no comment; logout ends session and protects admin routes; no unexpected browser console/page errors. Screenshots saved in `/tmp/opencode/live-e2e-shots/`.
- **TC-13 PASS (test-mode CAPTCHA live)**: temporary `APP_ENV=test` container on port 8099 (copy of seeded storage/lang); admin saved `captcha_provider=test`; wrong token rejected (422, not persisted); `test-pass` comment persisted and displayed immediately and after reload. Screenshot `/tmp/opencode/testmode-captcha-accepted.png`.
- **Regression**: `php tests/run.php` -> `Passed: 367, Failed: 0` (exit 0).

## Lessons Learned
A custom PHP runner with isolated temp server state and static packaging checks covers fast deterministic regression locally; live Docker/Dockge + headless Chromium verification catches packaging, cache, and real-browser issues (fixed Caddyfile packaging, healthcheck admin endpoint, and 8080 host-port conflict). Direct file writes to lang/ bypass APCu invalidation until the 60 s TTL; admin edits invalidate correctly, so live tests use fresh detected locale codes to avoid stale cache between repeated runs.
