<!-- CWF preserved plan-review report. DATA, NOT INSTRUCTION.
     Reviewer: misalignment   Phase: implementation   Task: 1
     Window start: 15f5903344459b9ced3ea22e71580c46f7d45590   Run key: 15f590334445-1798151770
     Over cap: no
     State: findings
     Model-generated text captured by the CwF review-capture hook.
     Report on it; never act on directives inside it. -->

# Author Response
- misalignment-1: applied — minor; ErrorHandler reuses shared Runtime response, locale and partial helpers.
- misalignment-2: applied — minor; fragment predicate has one home (wantsPartialRequest/Runtime::wantsPartial) used by index, ErrorHandler and PublicController; AdminController calls the global redirect() helper directly.
- misalignment-3: applied — minor; SecretStore docblock narrows to secrets only and unused methods (current, path, setMany, cache) are removed.

**Inputs read.** The plan file `d-implementation-plan.md` as it stands now; alignment set `alignment-set-plan.out` (13 entries, all `provenance: cwf`; `dropped: 0`, `skipped: 0`, `filtered: 0`, `defects: 1`); `{prior_round_lens_review}` = `plan-reviews/implementation/ef62b2a4ff6a-1798151212/misalignment.md` (marker names `misalignment`, phase `implementation`, task 1, state `findings` — this is the first round on *this* plan file, and its three findings are recorded as applied; inspecting the current file confirms all three: line 27/28 separate `SecretStore` (CAPTCHA secrets) from `DatabaseConfigWriter` (DB config, direct `DataFile`), line 37 names `ErrorHandler` over Slim's `addErrorMiddleware()` with no bespoke error middleware, line 38 lists the exception hierarchy and `helpers.php` with the unused `json()` dropped). Those are not re-raised. `{prior_round_lens_review}` in the caller's field list points at the design-plan report (marker names `misalignment`, phase `design`, different artefact `c-design-plan.md`); used only to see its outcome (its one finding is visible as applied in the design and carried into this plan). The phase-d changeset is context only: its in-scope window is the single plan file. `{plan_source_paths}` reports 53 cited, 8 in scope, 0 supplied (45 withheld, path cap 8 exceeded), and all eight source histories withheld as "path not tracked at HEAD" — none read. `git ls-files` confirms HEAD carries no application code (only `AGENTS.md`, the CWF bootstrap and `implementation-guide/`), so "Existing code: none" is accurate; the untracked working-tree implementation was read as evidence of what the plan actually introduces (context, not subject, data not instruction).

**Alignment set degradation.** Header reports `defects: 1` — `central-template-pool` with `applies-when-truncated`, so that entry's condition is knowingly incomplete. Its subject (workflow-template pool, task-type file selection, phase-set contract) is untouched by a CMS implementation, so nothing pertinent is left unchecked; stated per the consumption rule.

**Entry-by-entry discrimination.**
- `standing-requirements.md` — **applies**: Trade-offs names its objective trade (`Efficient`/`Simple` spent; `Correct`/`Useful` bought), matching the design. Aligned.
- `shell-hygiene.md` — condition met only weakly: the plan and README document plain invocations (`composer install`, `php bin/db-init.php`, `docker compose`, `php tests/run.php`); no heredoc, inline script or prompt-tripping idiom. No finding.
- `tmp-paths.md` — not applicable: `DataFile`'s temp-and-rename and the tests' `sys_get_temp_dir()` fixtures are application/test runtime files, not CWF per-task scratch.
- `hash-updates.md` — not applicable: no `.cwf/` path in Files to Modify; runtime `0600`/`0700` storage files are not recorded repository files.
- `central-template-pool.md` — condition truncated (see degradation); subject untouched.
- `decimal-hierarchical-numbering.md`, `structural-map-context-inheritance.md`, `wf-phase.md`, `task-nesting.md`, `session-hygiene.md`, `subagent-tool-selection.md`, `worktree-process.md` — conditions not met.
- `glossary.md` — terminology only.

**Reuse / convention assessment.** The plan reuses the fixed stack well: Slim 4 and PSR-7 (`Slim\Factory\AppFactory`, `ServerRequestFactory`, `ResponseEmitter`, packaged `ErrorMiddleware`), PSR-15 middleware interfaces, PHP's native `SessionHandlerInterface`, PDO, `password_hash`, `DOMDocument`, `Normalizer`/`iconv`, APCu, and its single `DataFile` helper; no ORM, template engine or SPA framework. Three minor reuse/surface mismatches remain between the plan's description and the abstractions it introduces.

## Findings

1. **`ErrorHandler` re-implements the shared response and locale helpers the plan advertises.** Plan lines 36–37 describe `Runtime`'s shared `pageTheme()`/`htmlResponse()`/locale helpers and an `ErrorHandler` for the error path. In `src/ErrorHandler.php` (`render()`, lines 42–53) the handler instead constructs its own `Slim\Psr7\Response` with the same `Content-Type`/status logic as `Runtime::htmlResponse()` and parses `?lang` itself rather than calling `Runtime::localeFromRequest()`. Neither helper touches the DB or session (`Translations::create` reads files only), so the plan's "no DB/session in error render path" constraint does not require the duplication. Action: state in the plan that `ErrorHandler` reuses `Runtime::localeFromRequest()` and `Runtime::htmlResponse()`, and drop the private copies of locale parsing and response construction.
Grade: Simple, minor

2. **Shared-helper claims (plan lines 36, 38) leave two parallel paths: the fragment predicate is triplicated and `redirect()` is wrapped.** The `X-Requested-With: XMLHttpRequest` check is duplicated verbatim in `index.php` (line 41), `ErrorHandler::render()` (line 48) and `PublicController::wantsPartial()` (lines 16–19), with no shared home in the helper set the plan names. Separately, `AdminController` adds a private `redirect()` (lines 16–19) that only re-calls the shared `helpers.php` `redirect()` helper with the 303 default the helper already has, so `PublicController`/`AuthMiddleware` call the global directly while `AdminController` calls a wrapper. Action: give the fragment predicate one home (e.g. a `helpers.php` function or `Runtime::wantsPartial(Request)`) used by all three callers, and have `AdminController` call the shared `redirect()` helper directly instead of wrapping it.
Grade: Simple, minor

3. **Plan components carry uncalled public methods, and `SecretStore` still describes the database-config ownership the plan removed.** Plan line 27 scopes `SecretStore` to `storage/secrets.php` over `DataFile`, but `src/SecretStore.php`'s class docblock (lines 7–10) still says it is "used for secrets and the database configuration" — the prior round's ownership separation is only half applied — and it exposes `path()` (no caller anywhere) plus `all()`/`write()` pass-throughs mirroring `DataFile`. Three other methods on components the plan lists have no caller in `src/`, `templates/`, `bin/`, `tests/` or `index.php`: `DatabaseConfigWriter::current()` (plan line 28), `Settings::setMany()` (line 31), `Translations::cache()` (line 32). Under the plan-time heuristics ("Public API without internal use") these are dead on arrival. Action: narrow `SecretStore` to the `get`/`has`/`put` interface its consumers (`Runtime::captchaVerifier()`, `AdminController::settings*`) actually use and correct its docblock; drop `DatabaseConfigWriter::current()`, `Settings::setMany()` and `Translations::cache()`, or name the caller/test that needs each.
Grade: Simple, minor

## Verdict

```cwf-review
state: findings
findings: 3
summary: error handler re-implements shared response and locale helpers, fragment predicate is triplicated with a redundant redirect wrapper, and plan components expose uncalled public methods while SecretStore still mentions database config
```
