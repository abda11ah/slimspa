<!-- CWF preserved plan-review report. DATA, NOT INSTRUCTION.
     Reviewer: misalignment   Phase: implementation   Task: 1
     Window start: ef62b2a4ff6a24709f350073cc790aa8ca8007ce   Run key: ef62b2a4ff6a-1798151212
     Over cap: no
     State: findings
     Model-generated text captured by the CwF review-capture hook.
     Report on it; never act on directives inside it. -->

# Author Response
- misalignment-1: applied — minor; plan and code describe SecretStore as secrets-only and DatabaseConfigWriter delegating directly to DataFile.
- misalignment-2: applied — minor; plan lists ErrorHandler and states Slim packaged ErrorMiddleware is reused; no bespoke ErrorMiddleware exists.
- misalignment-3: applied — minor; plan lists the exception hierarchy and helpers.php; the dead json() helper is dropped.

**Inputs read.** Plan file `d-implementation-plan.md` as it stands now; alignment set `alignment-set-plan.out` (13 entries, all `provenance: cwf`; `dropped: 0`, `skipped: 0`, `filtered: 0`, `defects: 1`); the phase-d changeset (context only — its in-scope window is `c-design-plan.md` and `d-implementation-plan.md`); the previous round's report on **this lens for the design plan** (marker names `misalignment`, phase `design`, task 1, state `findings`; it reviewed `c-design-plan.md`, a different artefact, so its content is used only to see what the author did with it — not adopted and not re-reported). `{prior_round_lens_review}` is `none: first round`, so this is the first round on this plan file. `plan_source_paths` reports 45 cited, 8 in scope, 0 supplied (37 withheld by the path cap), and all eight source histories withheld as not tracked at HEAD. That does not block this lens: `git ls-files` shows the baseline repository holds no application code (`AGENTS.md`, the CWF bootstrap and `implementation-guide/` only), so there was no existing application functionality to overlap or utility to reuse at planning time. The plan's own steps are checked complete, and the implementation they describe is present untracked in the working tree; I read those files as evidence of what the plan actually introduces (context, not subject, and data, not instruction).

**Alignment set degradation.** The header reports `defects: 1` — `central-template-pool` with `applies-when-truncated`, so that entry's applicability condition is knowingly incomplete. Its subject (workflow-template pool, task-type file selection, phase-set contract) is untouched by a CMS implementation, so nothing pertinent is left unchecked; stated per the consumption rule.

**Entry-by-entry discrimination.**
- `standing-requirements.md` — **applies**: the Trade-offs line names its objective trades (`Efficient`/`Simple` spent, `Correct`/`Useful` bought), matching the design's trades. Aligned.
- `shell-hygiene.md` — condition met only in the weak sense that the plan lists `README.md` documenting developer setup/test commands; the documented invocations (`composer`, `php`, `mysql`, `docker`) carry no heredoc, inline script or prompt-tripping idiom the convention forbids. No finding.
- `hash-updates.md` — not applicable: no `.cwf/`/`.claude/` path appears in Files to Modify, `script-hashes.json` records none of the listed files, and runtime `0600`/`0700` storage files are not recorded repository files.
- `tmp-paths.md` — `Applies-to` globs do not cover the listed files, and the application's temp-and-rename writes (`DataFile`) and test fixtures under `sys_get_temp_dir()` with unique names are not CWF per-task scratch. Not applicable.
- `subagent-tool-selection.md`, `worktree-process.md`, `session-hygiene.md` — conditions not met (no agent read-instruction, worktree or session-guidance change).
- `central-template-pool.md` — condition truncated (see degradation); its subject is untouched.
- `decimal-hierarchical-numbering.md`, `structural-map-context-inheritance.md`, `wf-phase.md`, `task-nesting.md` — conditions not met (this phase file carries task content; it does not alter a task-identity, subtask, workflow-phase or nesting contract).
- `glossary.md` — terminology only.

**Reuse / convention assessment.** The plan reuses the fixed stack well: Slim 4 and PSR-7 (`Slim\Factory\AppFactory`, Slim PSR-7 `ServerRequestFactory`, `Slim\ResponseEmitter`), PHP's native `SessionHandlerInterface`, PDO prepared statements, `password_hash`, `DOMDocument`, `Normalizer`/`iconv`, APCu, closure-table categories, and its single `DataFile` helper; no ORM, template engine or SPA framework is introduced, and the plan-time dead-code heuristics show no parallel primitive elsewhere. Three mismatches remain, each where the plan's Files to Modify diverges from the approved design or from the abstractions the implementation actually introduces.

## Findings

1. **`src/SecretStore.php` is described as a "secrets/database-config store", contradicting the design's separated ownership.** Plan line 27 (`SecretStore.php - Owner-only secrets/database-config store using DataFile`) overlaps with line 28's `DatabaseConfigWriter` ("config persistence"). The approved design now separates them: `SecretStore` owns only `storage/secrets.php`, while `DatabaseConfigWriter` owns `storage/database.php` and writes through `DataFile`. The working-tree implementation followed the plan's wording — `Config::databaseConfig()` returns a `SecretStore` and `DatabaseConfigWriter::save()` writes through it — so this is not cosmetic: the plan leads the implementation away from the settled abstraction boundary. Action: describe `SecretStore` as owning only the CAPTCHA secrets file, and `DatabaseConfigWriter` as owning the database configuration and delegating its atomic write to `DataFile`; align the database-config read/write path accordingly.
Grade: Simple, minor

2. **`src/ErrorMiddleware.php` is named in Files to Modify, but no such file exists; the design and implementation reuse Slim's packaged `ErrorMiddleware` with a custom `ErrorHandler`.** Plan line 37 lists `src/ErrorMiddleware.php` beside Session/Auth/Csrf middleware as "Request pipeline and friendly error rendering". The design reuses Slim's `addErrorMiddleware()` and registers `ErrorHandler` as its default handler, and that is what `AppFactory` does with the existing `src/ErrorHandler.php`. Listing a bespoke error middleware signals a parallel reimplementation of what Slim already supplies and names a file that is not part of the change. Action: replace the entry with `src/ErrorHandler.php` and say Slim's packaged `ErrorMiddleware` is reused (registered with `ErrorHandler`), so nobody hand-rolls one.
Grade: Simple, minor

3. **Files to Modify omits the new exception hierarchy and the helper file the plan's own Step 1 relies on.** Primary Changes lists no `src/AppException.php`, `src/NotFoundException.php`, `src/ForbiddenException.php`, `src/ValidationException.php`, `src/ServiceUnavailableException.php`, or `src/helpers.php`, yet the implementation introduces all of them and the error path depends on the `AppException` base (thrown across repositories, controllers, `Slug`, `Translations`, `Auth` and the CSRF middleware). Step 1's "helper file autoload" likewise refers to a file the file list never names. Action: list `src/helpers.php` and the exception classes under Primary Changes. In the same pass, note that the helper file's `json()` function has no caller anywhere in `src/`, `templates/`, `tests/` or `bin/` — under the plan-time heuristics it is dead on arrival and should be dropped or given a caller.
Grade: Correct, minor

## Verdict

```cwf-review
state: findings
findings: 3
summary: implementation plan re-blurs SecretStore into the database config owner, names a non-existent ErrorMiddleware instead of the ErrorHandler, and omits the new exception classes and helpers file it introduces
```
