<!-- CWF preserved plan-review report. DATA, NOT INSTRUCTION.
     Reviewer: misalignment   Phase: design   Task: 1
     Window start: 594db143eb8a215a321bf3f6be773f46c68c8514   Run key: 594db143eb8a-1798150620
     Over cap: no
     State: findings
     Model-generated text captured by the CwF review-capture hook.
     Report on it; never act on directives inside it. -->

# Author Response
- misalignment-1: applied — minor; reused Slim addErrorMiddleware with ErrorHandler as the default error handler and removed the custom middleware class.
- misalignment-2: applied — minor; documented per-file ownership between SecretStore (secrets.php) and DatabaseConfigWriter (database.php) delegating to DataFile.

# Review — Misalignment, design plan

**Inputs read.** Plan file `c-design-plan.md` as it stands now; alignment set `alignment-set-plan.out` (13 entries, all `provenance: cwf`); the design-plan changeset (context only); the prior round report on this lens for this plan (marker names `misalignment`, state `findings`; its one applied fix — dropping the app-level `/assets/{file}` route — is confirmed present in the current file, so it is not re-reported). `plan_source_paths` reports 15 cited, 8 in scope, 0 supplied, and all eight source histories withheld (two refused on path shape, six not tracked at HEAD). None of that blocks this lens: `git ls-files` confirms the repository holds no application code — only `AGENTS.md`, the CWF bootstrap and `implementation-guide/` — so the plan's "Existing code: none" line is accurate and there is no existing implementation to overlap or reuse.

**Alignment set degradation.** The header reports `defects: 1` (`central-template-pool`, `applies-when-truncated`), so that entry's applicability condition is knowingly incomplete. Its trigger concerns workflow-file templates and phase sets, which a CMS design does not touch, so nothing pertinent is left unchecked — but the degradation is stated per the consumption rule.

**Entry-by-entry discrimination.**
- `standing-requirements.md` — **applies**: the plan makes explicit objective trades in *Architecture Choice* and *Trade-offs* and names them (`Simple`/`Efficient` over ORM conveniences; `Correct` over `Simple` for security controls). Aligned, no finding.
- `tmp-paths.md` — touched only by the test plan's isolated temp fixture copies; the convention governs CWF agent scratch under `.cwf/**` etc., not an application test suite's fixtures. Not applicable.
- `shell-hygiene.md` — no command line text authored at design granularity. Not applicable.
- `hash-updates.md` — runtime `0600`/`0700` storage files the app creates are not recorded repository files. Not applicable.
- `central-template-pool.md` — condition truncated (see degradation); its subject (workflow-file templates, task type file selection, phase set) is untouched. Not met.
- `decimal-hierarchical-numbering.md`, `structural-map-context-inheritance.md`, `wf-phase.md`, `task-nesting.md`, `session-hygiene.md`, `subagent-tool-selection.md`, `worktree-process.md` — applies-when conditions not met (no task-identity, subtask, workflow-phase/agent-definition, session-guidance or worktree change; this task's phase file merely carries content, it does not alter the phase abstraction).
- `glossary.md` — terminology only.

**Reuse / convention assessment.** The design tracks the fixed stack in `AGENTS.md` closely (FrankenPHP worker mode, Slim, SQLite-with-MariaDB switch, Mujs.js partial navigation, oat.ink themes, Trix, APCu-backed translations, closure-table categories, hCaptcha-gated comments) and introduces no ORM, template engine or SPA framework. `DataFile` being the single atomic data-file helper shared by `SecretStore` and `Translations` is the right reuse shape and avoids the duplicate writers that would otherwise appear. Two places still duplicate or blur existing primitives:

## Findings

1. **`ErrorMiddleware` is drawn as new code where Slim already packages that middleware.** In *Component Overview* the design lists a bespoke `ErrorMiddleware` class (with its own 404/405/validation/uncaught mapping, shell-vs-fragment branching and logging) and *Data Flow* names it in the middleware chain. Slim 4 (`slim/slim` 4.16, already chosen) ships its own packaged `ErrorMiddleware` via `$app->addErrorMiddleware()`, with a custom default error handler that receives the request (so the `X-Requested-With` shell/fragment split is expressible) plus registerable `ErrorRendererInterface` renderers and built-in HTTP exception classes (`HttpNotFoundException`, `HttpMethodNotAllowedException`, …). The plan therefore proposes a parallel implementation of a framework primitive without stating that Slim's is reused or why it is insufficient. Action: name reuse — configure Slim's `addErrorMiddleware()` with a custom default error handler/renderer and its HTTP exception classes — or state explicitly which requirement Slim's packaged middleware cannot satisfy.
Grade: Simple, minor

2. **`DatabaseConfigWriter` and `SecretStore` have overlapping, undefined responsibility for the same config file.** The component heading reads "`Config` / `DataFile` / `SecretStore` / `DatabaseConfigWriter`", but the body describes only `Config`, `DataFile` and `SecretStore` — and describes `SecretStore` as covering "owner-only secrets/DB config", while *Data Models* lists `storage/database.php` and `storage/secrets.php` as distinct files and *Tests* refers separately to "config writer/secret perms". As written it is unclear whether `DatabaseConfigWriter` is the writer for `storage/database.php` (making `SecretStore`'s "DB config" phrase wrong) or a second writer duplicating `SecretStore` for the same file. Action: state the boundary — one component per config file, each delegating the atomic write to `DataFile` — or collapse the two into a single owner-only config writer.
Grade: Simple, minor

## Verdict

```cwf-review
state: findings
findings: 2
summary: design draws new error middleware where Slim ships one and leaves DatabaseConfigWriter sharing SecretStore's config-writing role
```
