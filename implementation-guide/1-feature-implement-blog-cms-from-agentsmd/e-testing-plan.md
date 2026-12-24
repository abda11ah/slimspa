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

### Test Coverage Targets
- **Overall Coverage**: every FR1–FR10 and NFR critical path exercised by `tests/run.php`.
- **Critical Paths**: 100% — login/CSRF/CRUD/comments/captcha/theme/i18n/db switch/worker/error paths each have explicit assertions.
- **Edge Cases**: duplicate/derived/empty slugs, cycle moves, delete guards, malformed rich text, missing/corrupt lang files, transport failure, unconfigured CAPTCHA, traversal/unknown APP_ENV, file permissions.
- **Regression**: single deterministic suite runnable locally with `php tests/run.php` (no Docker/internet required).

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

### Non-Functional Test Cases
- **Performance Tests**: translation cache warm-hit avoids re-read (cache facade test); page response assertions under local server; no explicit benchmark required beyond NFR1 sanity.
- **Security Tests**: hashed password, CSRF, session cookie flags, rich-text sanitisation negative cases, CAPTCHA failure modes, secrets write-only/0600, owner-only storage dir 0700, traversal override refusal, blocked paths 404, production error no trace.
- **Usability Tests**: validation errors return 422 with preserved form values (title/name/slug/comment fields) and friendly localized messages.
- **Reliability Tests**: category closure rollback on rejected cycle, article/comment cascade, SQLite missing/uninitialised actionable errors, MariaDB revert path, session/login-attempt retention code, worker request isolation.

## Test Environment
### Setup Requirements
- PHP 8.2+ CLI with `pdo_sqlite`, `mbstring`, `dom`, `curl`, `apcu` (tests run with `-d apc.enable_cli=1` in server/subprocess), Composer-installed `slim/slim` + `slim/psr7`.
- Isolated per-run temp dirs for SQLite DB, database config, secrets, lang copy and cookie jars; no external network, container runtime, live database server or live hCaptcha is required (hCaptcha transport failure points at a closed local port; test provider for pass path).
### Automation
- Single command: `php tests/run.php`; custom assertion runner prints per-failure lines and exits non-zero on any failure.
- No CI configuration required for acceptance; suite is self-contained and deterministic.

## Validation Criteria
- [x] All test cases passing (`Passed: 335, Failed: 0`, exit 0).
- [x] Coverage targets met (AC1–AC11 mapped to explicit assertions).
- [x] Performance benchmarks achieved (cache path + local response checks; no separate benchmark required).
- [x] Security validation completed (see TC-5/6/8/9/10 assertions).
- [x] Regression tests passing (single run after implementation).

## Status
**Status**: Finished
**Next Action**: /cwf-implementation-exec
**Blockers**: None identified

**See `.cwf/docs/workflow/phases.md#status-values` for valid status values**

## Actual Results
Test plan executed in g-: `php tests/run.php` passed all 335 assertions (exit 0), covering AC1–AC11.

## Lessons Learned
A custom PHP runner with isolated temp server state and static packaging checks matches the no-Docker/no-internet constraint.
