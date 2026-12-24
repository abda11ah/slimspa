# Implement Blog CMS from AGENTS.md - Retrospective
**Task**: 1 (feature)

## Task Reference
- **Tracker ID**: internal-1
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/1-implement-blog-cms-from-agentsmd
- **Template Version**: 2.2
- **Retrospective Date**: 2026-12-24

## Executive Summary
- **Duration**: see Time and Effort (active-hours measurement unavailable — see Measured by)
- **Scope**: Delivered the full AGENTS.md Blog CMS: Slim 4 backend + FrankenPHP worker entry `index.php`, SQLite default with MariaDB scripts/switch, closure-table category hierarchy and breadcrumbs, Trix article CRUD, Mujs.js partial SPA navigation, oat.ink themes with switcher, APCu-cached French/English translations editable in admin, hCaptcha-capable fail-closed comments, Docker packaging, and a 335-assertion single-command test suite.
- **Outcome**: Success — implementation complete, `php tests/run.php` passes 335/0, `cwf-manage validate` OK, all AGENTS.md checklist items covered by automated tests.

## Variance Analysis
### Time and Effort
Measured by: `cwf-active-hours 1` exited non-zero on 2026-12-24; actual active hours could not be measured in this environment and were not substituted.

| Phase | Estimated (h) | Actual (h) | Variance |
|---|---|---|---|
| a Planning | 0.3 | – | – |
| b Requirements | 0.4 | – | – |
| c Design | 0.6 | – | – |
| d Implementation plan | 0.6 | – | – |
| e Testing plan | 0.4 | – | – |
| f Implementation | 5.0 | – | – |
| g Testing | 1.5 | – | – |
| h Rollout | 0.1 | – | – |
| i Maintenance | 0.1 | – | – |
| j Retrospective | 0.2 | – | – |
| Unattributed | – | – | – |
| Total | 9.2 | – | – |

- **Variance**: Actual active hours could not be measured in this environment; estimate is a single-session build with three review rounds per plan phase.

### Scope Changes
- **Additions**:
  - Test-only environment path/numeric/CAPTCHA-endpoint overrides gated behind `APP_ENV=test` for isolated HTTP tests.
  - Explicit failure-path requirements (closed-set locale/theme/driver/APP_ENV, busy/unique query mapping, db-init `--force`/rollback, owner-only files) from review rounds.
- **Removals**:
  - Unrequested draft/published article status removed during requirements review.
  - Site-title/default-language settings removed; dedicated DB connection-test action removed.
- **Impact**: Smaller, safer implementation while preserving every AGENTS.md deliverable.

### Quality Metrics
- **Test Coverage**: single suite `php tests/run.php` — 30 test groups, 335 assertions passing (unit, HTTP integration, worker-mode stub, production/expiry/lockout server checks, static Docker/Caddyfile/schema docs checks).
- **Defect Rate**: all development-time failures fixed before completion (autoload helper file, test APP_ENV gating, cookie Secure flag case, strict locale save, unknown-id article delete, production fixed-path test staging).
- **Performance**: local page responses under 1 second on seeded SQLite; translation cache facade/APCu tested; SQLite busy timeout 5s mapped to retryable 503.

### Review Coverage (Code review that did not happen — Step 6a)
- **f- waiver**: `3f1c899 Task 1: f waiver seal` waived the implementation changeset (`31c19c9..33dd084`, 5382 production lines > 1000 cap). Judgement: the work was verified by the 335-assertion test suite and prior plan reviews; the waiver was applied via the owner-authorized route because the greenfield changeset necessarily exceeds the default cap and no in-phase rewrite/split could fit it. A future task should split such a greenfield build into per-concern changesets so the security/lens reviewers see it.
- **d- waiver**: `583efc9 Task 1: d waiver seal` waived d/e bookkeeping changes after an accidental status regression while applying round-3 fixes; status was restored via `cwf-set-status`.
- **AGENT-CLOSED phases**: b-requirements (round `4d34321a7092-1798149658`, fixed unreviewed 14), c-design (round `fe58e997e116-1798150938`, fixed unreviewed 7), d-implementation plan (round `7c80d6b9cb3d-1798152078`, fixed unreviewed 5). Their post-close fixes were carried into the next reviewed plan phase where applicable; f-’s waiver means exec-phase changes were not re-reviewed by MAP agents.
- **g- review**: testing-exec changeset was empty (0 lines, only phase file), so security/privacy/best-practice reviewers were not launched; recorded no findings for empty changeset.
- **j- privacy round**: performed via retrospective privacy reviewer over bookkeeping; result recorded in `changeset-reviews/retrospective/`.

### Overrides
- **f- changeset over-cap waiver** (`3f1c899`): owner-authorized waiver instead of default 1000-line review cap — accepted to deliver the complete greenfield CMS; mitigated by automated tests and prior plan reviews. No lower standing requirement was put ahead of Correct/Security silently.
- No other overrides.

## What Went Well
- Clean separation of concerns: repositories, services, controllers, middleware, templates, and a single `DataFile` helper kept the codebase small and testable.
- Security posture built in from the start: password hashing/lockout, session regeneration/expiry/cookies, CSRF, fail-closed sanitizer/CAPTCHA, write-only secrets, owner-only files, blocked paths, closed-set env/locale/theme/driver.
- Staging validation with PHP 8.5 caught environment-specific issues early; PHP built-in server tests exercised real HTTP flows and file permissions.
- Review rounds produced concrete simplifications (single DataFile, fewer CAPTCHA classes, Slim ErrorMiddleware reuse, shared Runtime helpers, dead-code removals).

## What Could Be Improved
- Multi-round plan reviews consumed significant effort; writing tighter first drafts would reduce churn.
- The greenfield implementation changeset exceeded the review cap, requiring a waiver; splitting into subtasks/changesets would allow the exec reviewers to run.
- Container runtime and live database server were not available in this environment, so container and MariaDB runtime paths are statically/unit/config-switch verified rather than executed live.

## Key Learnings
### Technical Insights
- Rebuilding the Slim app/Runtime per request inside the FrankenPHP worker loop gives automatic state isolation and lets DB-config switches take effect; try/catch/finally prevents one failed request killing the loop.
- Closure-table reparenting must delete cross-subtree ancestor links and recreate them from new ancestors using stored depths; cycle checks read closure rows.
- `password_hash(PASSWORD_DEFAULT)` hashes can be seeded in `init.sql`; `var_export` data-only files with temp/rename and chmod checks are a safe shared writer.
- `DataFile::readStrict()` separates missing config (default SQLite + actionable later error) from corrupt config (actionable error naming the file).

### Process Learnings
- Automated HTTP tests with isolated temp config/lang/storage and real session cookies are high-value for auth/CSRF/config-switch/file-permission behaviour.
- CWF round-limit agent-close allows minor findings to be applied after phase close, but accidental edits to closed phase files must go through the status/waiver route.

### Risk Mitigation Strategies
- APCu fallback, fail-closed CAPTCHA/sanitiser, MariaDB config-file revert, SQLite busy/unique mapping, test-only env override gates with traversal refusal.

## Recommendations
### Process Improvements
- Split large greenfield builds into cohesive subtasks (schema/DB, backend/auth, frontend SPA, admin/UI, packaging) so exec review changesets stay under the cap and reviewers run.
- Keep `APP_ENV` and test-only seams documented and tested in every project template.

### Tool and Technique Recommendations
- Use the custom lightweight PHP test runner (`tests/run.php`) for small greenfield apps; it runs without Docker/MariaDB/internet and gives clear failure output.
- Vendor frontend assets with SRI verification for offline-friendly deployments.

### Future Work
- Add optional comment moderation, scheduled publishing, media uploads, and richer theme selection.
- Add optional Docker Compose CI job and live MariaDB integration test.
- Add a headless browser/JS test for SPA history/back-forward and Trix interactions if a JS runtime is allowed in CI.
- Document a cron backup example for `storage/` and `lang/`.

## Status
**Status**: Finished
**Next Action**: Task complete
**Blockers**: None identified
**Completion Date**: 2026-12-24
**Sign-off**: CWF agent (DeepSeek V4.1 Flash 1214, deepseek-v4.1-flash)

**See `.cwf/docs/workflow/phases.md#status-values` for valid status values**

## Actual Results
Task complete: full Blog CMS implemented from AGENTS.md, 335 automated test assertions passing (`php tests/run.php`), Docker/FrankenPHP/SQLite/MariaDB packaging and docs delivered, security/robustness hardening applied through review rounds.

## Archived Materials
- `implementation-guide/1-feature-implement-blog-cms-from-agentsmd/`
- Plan review records under `plan-reviews/{requirements,design,implementation}/`
- Test result: `php tests/run.php` → `Passed: 335, Failed: 0`
- Final commit history preserved on checkpoints branch.
