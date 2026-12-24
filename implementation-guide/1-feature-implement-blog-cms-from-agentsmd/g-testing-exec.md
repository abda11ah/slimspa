# Implement Blog CMS from AGENTS.md - Testing Execution
**Task**: 1 (feature)

## Task Reference
- **Tracker ID**: internal-1
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/1-implement-blog-cms-from-agentsmd
- **Template Version**: 2.2

## Goal
Execute the tests defined in e-testing-plan.md and verify implementation from d-implementation-plan.md.

## Execution Checklist
- [x] Read e-testing-plan.md and d-implementation-plan.md thoroughly
- [x] Verify test environment ready (PHP 8.5 CLI, pdo_sqlite, mbstring, dom, curl, apcu, vendor deps)
- [x] Execute test cases sequentially
- [x] Record pass/fail for each test
- [x] Document failures with reproduction steps
- [x] Update status to "Testing" when in progress, "Finished" when all pass

## Test Results

Command run: `php -d apc.enable_cli=1 tests/run.php`
Result: `Passed: 335, Failed: 0` (exit 0)

### Functional Tests

| Test ID | Test Case | Expected | Actual | Status | Notes |
|---------|-----------|----------|--------|--------|-------|
| TC-1 | Admin auth/dashboard/password/session | login redirect, generic errors, hashed password, password change | all assertions passed | Pass | includes hashing, cookie flags, logout, current-password check |
| TC-2 | Category CRUD, closure table, breadcrumbs, slugs | 3 levels, cycle/delete guards, slug validation | all assertions passed | Pass | closure unchanged after rejected cycle move |
| TC-3 | Article CRUD, Trix form, sanitisation, slugs | sanitised save/render, slug suffix/normalise, cascade delete | all assertions passed | Pass | Trix hidden input + assets asserted |
| TC-4 | SPA shell/fragment contract | full shell vs XHR fragment, 404 shapes, mu setup | all assertions passed | Pass | errorFallback not disabled |
| TC-5 | Comments + CAPTCHA | fail-closed unconfigured/transport/failure, test-pass success, validation | all assertions passed | Pass | secret write-only + 0600 asserted |
| TC-6 | i18n + APCu cache | fr/en, missing key fallback, edit invalidation, safe literal text, APCu adapter | all assertions passed | Pass | traversal-shaped locale refused |
| TC-7 | Theme switching | admin saves dark, public uses data-theme, unknown theme rejected | all assertions passed | Pass | oat.ink assets present |
| TC-8 | DB scripts/switch/recovery | SQLite init, MariaDB config write/error/revert, scripts portable, permissions | all assertions passed | Pass | no SQLite-only keywords in MariaDB schema |
| TC-9 | Worker mode + reachability | worker two-request locale isolation, Caddy/Docker checks, blocked paths 404, assets 200 | all assertions passed | Pass | /bin, /vendor, /lang blocked too |
| TC-10 | CSRF/session/expiry/lockout/production | CSRF 403 no write, idle/absolute expiry, lockout/unlock, production errors/test provider | all assertions passed | Pass | test overrides exercised |

### Non-Functional Tests

- **Performance**: translation cache facade hit/invalidation tested; local page responses under 1s in HTTP tests; SQLite busy timeout/unique mapping unit tested.
- **Security**: hashed passwords, generic login errors, CSRF rejection no state change, session cookie HttpOnly/SameSite/Secure, sanitisation negative cases, CAPTCHA fail-closed, secrets write-only + owner-only files, blocked private paths 404, production error without stack trace, APP_ENV closed set.
- **Usability**: validation errors return 422 HTML with preserved values; localized validation messages; friendly error pages.
- **Reliability**: category closure rollback/unchanged on rejected move, article→comment cascade, missing/corrupt DB/config actionable errors, MariaDB revert via config file restoration, session/login-attempt retention.

### Size against plan
- **Expected size**: 3900 (d-)
- **Measured size**: 5382 production edit-lines (f-, 31c19c9..33dd084)
- **Outcome**: within

## Test Failures

No failures in final run. Development-time fixes: composer autoload `files` for helpers; test process `APP_ENV=test` gating; cookie `Secure` flag case; production fixed-path storage staging; strict locale validation on admin save; ArticleDelete unknown-id 404.

## Coverage Report

All AC1–AC11 mapped to explicit assertions in `tests/run.php` (unit, HTTP, worker stub, production/expiry/lockout servers, static checks): 335 assertions passing, 0 failing.

## Status
**Status**: Finished
**Next Action**: /cwf-rollout
**Blockers**: None identified

**See `.cwf/docs/workflow/phases.md#status-values` for valid status values**

## Actual Results
`php -d apc.enable_cli=1 tests/run.php` → Passed: 335, Failed: 0 (exit 0). PHP lint over all project PHP files clean.

## Lessons Learned
HTTP tests with isolated config/lang/storage temp copies are essential for config-switch, session and file-permission behaviour.
