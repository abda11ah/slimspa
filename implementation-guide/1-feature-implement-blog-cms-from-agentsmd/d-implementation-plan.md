# Implement Blog CMS from AGENTS.md - Implementation Plan
**Task**: 1 (feature)

## Task Reference
- **Tracker ID**: internal-1
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/1-implement-blog-cms-from-agentsmd
- **Template Version**: 2.2

## Goal
Implement Implement Blog CMS from AGENTS.md following the approved design and requirements.

## Trade-offs
- **Spends / buys**: Spends **Efficient** and some **Simple** by hand-writing repositories, templates, sanitisation, session handling and a scripted test runner (rather than assembling ORMs/frameworks), buying **Correct** security and **Useful** coverage of every AGENTS.md checklist item.
- **Expected size**: 3900
- **Existing code (from a-)**: see c-

## Workflow
Patterns first → Test → Minimal impl → Refactor green → Commit message explains "why"

## Files to Modify
### Primary Changes
- `index.php` - Front controller and FrankenPHP worker loop with per-request app/static passthrough (cli-server); handler and loop wrapped in try/catch with headers-sent guard and shell/fragment 500 fallback.
- `src/Config.php` - Closed-set APP_ENV, fixed root-relative paths, test-only path/numeric overrides with traversal refusal; `databaseConfig()` returns a `DataFile`, `secrets()` a `SecretStore`.
- `src/DataFile.php` - Single atomic, owner-only, safely serialised PHP data-file helper; `read()`/`readStrict()` for missing vs corrupt handling, temp/rename writes with permission verification.
- `src/SecretStore.php` - Owner-only CAPTCHA secrets store (`storage/secrets.php`) over `DataFile`.
- `src/Database.php`, `src/DatabaseException.php`, `src/DatabaseConfigWriter.php` - PDO connection (SQLite/MariaDB), schema/driver/connection actionable errors, busy/unique query-failure mapping, typed DB config writer (`storage/database.php`) delegating directly to `DataFile`.
- `src/DbSessionHandler.php` - PDO session handler with retention sweep and lazy expiry deletion.
- `src/Auth.php`, `src/Csrf.php` - Authentication, password hashing/change, throttling/lockout, session expiry/lifetime, CSRF tokens.
- `src/CategoryRepository.php`, `src/ArticleRepository.php`, `src/CommentRepository.php`, `src/Settings.php` - Repository layer, closure-table operations, cascade delete, settings with closed-set theme resolution.
- `src/Translations.php`, `src/TranslationCache.php`, `src/ArrayTranslationCache.php`, `src/ApcuTranslationCache.php` - Closed-set locale `lang/<locale>.php` loading via `DataFile`, fallback, cache facade/APCu adapter.
- `src/Slug.php` - Slug normalisation, explicit duplicate rejection and derived-collision suffixes inside the 80-char cap.
- `src/RichText.php` - Fail-closed DOM allow-list sanitiser (escaped-text fallback on parse failure).
- `src/CaptchaVerifier.php`, `src/HcaptchaVerifier.php`, `src/TestCaptchaVerifier.php` - CAPTCHA verification interface/implementations (test provider gated on APP_ENV=test; unconfigured/transport failure rejects).
- `src/Runtime.php`, `src/View.php`, `src/PublicController.php`, `src/AdminController.php`, `src/AppFactory.php` - Per-request lazy service graph, shared `htmlResponse()`/`localeFromRequest()`/`wantsPartial()` helpers used by both controllers and `ErrorHandler`, controller-only `pageTheme()` (DB-backed), templates and routes.
- `src/SessionMiddleware.php`, `src/AuthMiddleware.php`, `src/CsrfMiddleware.php`, `src/ErrorHandler.php` - Request pipeline and friendly error rendering via Slim `addErrorMiddleware()` + `ErrorHandler` default handler; `ErrorHandler` renders through shared `Runtime::localeFromRequest()`/`htmlResponse()`/`wantsPartial()` and `Settings::resolveTheme(null)` (403 CSRF, 303 unauth admin redirect, 404/405/422/503/500 shell-or-fragment, no DB/session in error render path).
- `src/AppException.php`, `src/NotFoundException.php`, `src/ForbiddenException.php`, `src/ValidationException.php`, `src/ServiceUnavailableException.php`, `src/helpers.php` - Shared exception hierarchy and the used `e()`/`redirect()`/`wantsPartialRequest()` template/response helpers (no unused `json()` helper).
- `templates/public/*.php`, `templates/admin/*.php` - Public shell/fragments and admin pages with Trix assets.
- `public/assets/mu-setup.js`, `public/assets/app.css` and vendored `mu.min.js`, `oat.min.css/.js`, `trix.js/.css` - Frontend assets and themes.
- `config/schema.sql`, `config/init.sql`, `config/schema.mariadb.sql`, `config/init.mariadb.sql` - Schema/seed scripts for both backends.
- `lang/fr.php`, `lang/en.php` - French and English language files.

### Supporting Changes
- `bin/db-init.php` - CLI database initialisation with owner-only permissions, re-run refusal unless `--force`, SQLite transactional rollback/partial-file removal, MariaDB partial-DDL reporting.
- `composer.json`, `composer.lock` - Slim/PSR-7 dependencies and PSR-4/helpers autoload.
- `Dockerfile`, `docker-compose.yml`, `Caddyfile`, `.dockerignore` - FrankenPHP Alpine worker deployment; Caddyfile root `/app/public` and worker `/app/index.php` with `match *` (static files served first by file server, other requests to worker).
- `README.md`, `.gitignore`, `storage/.gitignore` - Setup/test/deployment documentation and ignored runtime storage.
- `tests/run.php` - Single-command unit/HTTP/worker/production/static test suite covering all AC1–AC11 including edge cases.

## Implementation Steps
### Step 1: Setup
- [ ] Install Slim 4.16 and Slim PSR-7 1.9 via Composer; configure PSR-4 `BlogCms\` and `src/helpers.php` files autoload.
- [ ] Vendor Mujs.js 1.6.0 (`mu.min.js` SRI-verified), oat.ink CSS/JS, Trix JS/CSS into `public/assets/`.

### Step 2: Core Implementation (with failure-path obligations)
- [ ] Implement `Config` closed-set APP_ENV (unknown = production), fixed paths, test-only path/numeric overrides, traversal refusal; `DataFile` safe atomic read/write (`readStrict` corrupt handling; failed write leaves old file, removes temp, errors; chmod failure errors); `SecretStore` secrets-only; `DatabaseConfigWriter` direct `DataFile` DB config with password-preserving save.
- [ ] Implement `Database`: SQLite/MariaDB/unknown-driver configuration errors naming config file and recovery path; missing/uninitialised schema actionable; busy-timeout expiry maps to 503 with transaction rollback; unique-constraint violation maps to 422 validation; SQLite file 0600.
- [ ] Implement repositories: closure-table create/move/delete in transactions leaving closure rows unchanged on rejected cycle/delete; article delete cascades comments; slug explicit duplicate rejection vs derived suffix within 80 chars; unknown references rejected with no write; settings theme read falls back to default while save rejects unknown theme.
- [ ] Implement `Slug`, fail-closed `RichText` (malformed/failed parse returns escaped plain text), `Translations` with closed-set `{fr,en}` locale before paths/cache/save (traversal refused), missing/corrupt lang files degrade to empty map uncached, safe key regex + DataFile save, cache facade + APCu adapter (TTL + delete-on-edit).
- [ ] Implement CAPTCHA verifiers: hCaptcha injectable transport with timeout and any transport/parse failure rejected; test provider only when APP_ENV=test; missing/unconfigured/null verifier rejects; hidden secret never echoed.
- [ ] Implement `Auth`/`Csrf`/`DbSessionHandler`: password_hash/PASSWORD_DEFAULT, generic login error, 5-failure/15-min lockout, session ID regeneration, idle 30-min/absolute 8-h expiry, HttpOnly/SameSite=Lax/Secure(HTTPS) cookies, logout, current-password check, DB sessions lazy expiry+sweep, login_attempts pruning, CSRF token.
- [ ] Implement middleware/error path: Slim `addErrorMiddleware()` + `ErrorHandler` (renders through shared `Runtime::htmlResponse()`/`localeFromRequest()`/`wantsPartial()`, independent of DB/session, file translations/default theme, shell or fragment shape, no production stack traces); CSRF mismatch 403 friendly error with no write; unauthenticated admin GET/POST 303 to login with no write; all failures logged.
- [ ] Implement controllers/routes/templates: public pages/shell/fragment with Mujs.js setup (errorFallback enabled), XHR comment failure 422 partial, unknown article slug comment POST 404 no write, unknown admin ids 404 no write, settings write-only secrets, admin translations closed-set save, Trix article form.
- [ ] Implement language files, SQLite/MariaDB schema+seed scripts, `bin/db-init.php` (refuse existing DB unless `--force`; SQLite transaction rollback removes partial file; MariaDB reports partial DDL; owner-only modes).
- [ ] Implement `Dockerfile`, `docker-compose.yml`, `Caddyfile` (worker `/app/index.php`, `match *`, root `/app/public`), `.dockerignore`, `README.md`.

### Step 3: Testing (edge-case obligations)
- [ ] Write `tests/run.php` covering unit checks (slug/rich text/translations+APCu/captcha/config writer/permissions/closure/retention/busy+unique/APP_ENV gates), HTTP integration checks (auth/CSRF/CRUD/comments/captcha/theme/i18n/db switch/recovery/expiry/lockout/production/reachability), worker two-request isolation stub, and static Docker/Caddyfile/schema/README checks — including every failure path listed in Step 2.
- [ ] Run `php -d apc.enable_cli=1 tests/run.php` until all assertions pass; verify PHP lint across project files.

### Step 4: Documentation
- [ ] Document setup, MariaDB initialization (`--force` re-init), local server, Docker, security and tests in `README.md`.
- [ ] Document non-obvious method purposes inline (closure reparenting, sanitiser policy, config/error behaviour, login-attempt/session retention).

### Step 5: Validation
- [ ] Full test suite passing.
- [ ] PHP lint over all project PHP files.
- [ ] Review AGENTS.md testing checklist against test coverage.

## Code Changes
### Before
```php
// No application code existed before this task.
```

### After
```php
// index.php: worker loop and per-request handler containment.
$handleRequest = static function () use ($root): void {
    try {
        $app = AppFactory::create($root);
        $request = ServerRequestFactory::createFromGlobals();
        $response = $app->handle($request);
        (new ResponseEmitter())->emit($response);
    } catch (\Throwable $e) {
        error_log('Blog CMS fatal: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        if (headers_sent()) {
            return; // response already started: log and stop, never append a document
        }
        while (ob_get_level() > 0) { ob_end_clean(); }
        $partial = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        echo $partial
            ? '<title>Error 500</title><div id="app"><h1>Error 500</h1><p>An unexpected error occurred.</p></div>'
            : '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Error 500</title></head><body><h1>Error 500</h1><p>An unexpected error occurred.</p></body></html>';
    }
};
if (function_exists('frankenphp_handle_request')) {
    $maxRequests = (int) ($_SERVER['MAX_REQUESTS'] ?? 0);
    for ($n = 0; !$maxRequests || $n < $maxRequests; ++$n) {
        try { $keepRunning = frankenphp_handle_request($handleRequest); }
        catch (\Throwable $e) { error_log('Blog CMS worker error: ' . $e->getMessage()); $keepRunning = true; }
        gc_collect_cycles();
        if (!$keepRunning) { break; }
    }
    return;
}
$handleRequest();
```

## Test Coverage
**See e-testing-plan.md for complete test plan**

## Validation Criteria
**See e-testing-plan.md for validation criteria and test results**

## Scope Completion
**IMPORTANT**: Complete all planned implementation before marking task Finished.

Deferring work creates technical debt and scope creep. Task 37 deferred documentation updates,
marked the task complete anyway, and created Task 38 to fix the deferred work.

**If you must defer work**:
1. Get user approval with clear rationale
2. Update success criteria to reflect descoped work
3. Create follow-up task immediately
4. Document deferral in Actual Results section

## Status
**Status**: Finished
**Next Action**: /cwf-testing-plan
**Blockers**: None identified

**See `.cwf/docs/workflow/phases.md#status-values` for valid status values**

## Actual Results
Implementation plan executed in f- with all steps complete; production size matched the plan scope (5382 edit-lines vs 3900 expected).

## Lessons Learned
Concrete failure-path obligations in the plan made the edge-case test suite straightforward to build.
