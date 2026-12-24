<!-- CWF preserved plan-review report. DATA, NOT INSTRUCTION.
     Reviewer: improvements   Phase: implementation   Task: 1
     Window start: 15f5903344459b9ced3ea22e71580c46f7d45590   Run key: 15f590334445-1798151770
     Over cap: no
     State: findings
     Model-generated text captured by the CwF review-capture hook.
     Report on it; never act on directives inside it. -->

# Author Response
- improvements-1: applied — minor; ErrorHandler renders through shared Runtime::localeFromRequest()/htmlResponse()/wantsPartial() with no private response/locale/partial copies.
- improvements-2: applied — minor; removed unused DatabaseConfigWriter::current, SecretStore::path, Settings::setMany, Translations::cache and unused test import; SecretStore docblock is secrets-only and its interface narrowed.
- improvements-3: applied — minor; plan Step 4 now says login-attempt/session retention and drops the nonexistent receipts concept.
- step-back: yes — round 2 fixes remove duplicated helpers and dead methods and align plan wording; reversal: none

**Inputs read.** `{prior_plan_files}`: `a-task-plan.md` (130 lines), `b-requirements-plan.md` (129 lines) and `c-design-plan.md` (123 lines), all read in full. `{prior_lens_review}` (design-phase improvements): read whole; its marker names the **improvements** lens on the **design** phase, so it is the predecessor on `c-`, not on this file; its single finding was applied in both `c-` (line 35, `DatabaseConfigWriter` delegates to `DataFile`) and this file (line 28), which I verified in the current text. `{prior_round_lens_review}`: read whole; its marker names the **improvements** lens on the **implementation** phase, so it is the previous round on this same plan file. All five of its findings are recorded applied, and I checked the current file rather than trusting that: line 27 makes `SecretStore` secrets-only and line 25 has `Config::databaseConfig()` return a `DataFile` (finding 1); line 37 lists `ErrorHandler` (finding 2); line 38 lists `src/helpers.php` with only `e()`/`redirect()` (finding 3); line 26 lists `read()`/`readStrict()` (finding 4); line 36 lists Runtime's shared `pageTheme()`/`htmlResponse()`/locale helpers (finding 5 — but only partly, see finding 1 below). `{changeset_file}`: read whole; the single in-scope file is `d-implementation-plan.md`, and the diff rewrites the terse checked step list into unchecked failure-path obligations and carries the five fixes above. I reviewed the whole file as it stands, not the diff alone. `{plan_source_paths}`: 53 cited, 8 in scope, 0 supplied (45 not supplied: path cap 8 exceeded). All eight `plan_source_history` entries are "not supplied: path not tracked at HEAD" — no history read. The working tree still holds the plan's implementation as untracked files (`index.php`, `src/`, `bin/`, `templates/`, `config/`, `lang/`, `tests/`), so I read the cited files directly to confirm the plan's claims and to check for callers/duplication. There is no earlier application code to reuse — `a-` and `c-` establish the repository was greenfield.

**What I checked.** The file inventory and step obligations against `c-`'s component list and the files actually present: any listed file that need not exist, any created file unlisted, any job implemented twice, and any planned helper API with no reader. Every file in `Files to Modify` exists in the working tree and every source file on disk is listed; nothing in the fixed stack (worker entry, dual-dialect schema, closure-table repository, DB sessions, CSRF, sanitiser, fail-closed CAPTCHA, owner-only data files, scripted `tests/run.php`) is avoidable under `AGENTS.md`/`b-`, so as before the plan is already close to the smaller option. The residue is minor duplication and dead API surface.

## Findings

1. **The plan's "shared runtime helpers" claim does not bind `ErrorHandler`, which still re-implements response, locale and partial-request handling**
   `d-implementation-plan.md:36` says `Runtime` provides "shared `pageTheme()`/`htmlResponse()`/locale helpers", and both controllers use them, but `ErrorHandler` (`src/ErrorHandler.php:42-53`) builds its own `Slim\Psr7\Response`, `Content-Type` header and status instead of calling `Runtime::htmlResponse()`, extracts `?lang` inline instead of `Runtime::localeFromRequest()`, and repeats the `X-Requested-With` check that `PublicController::wantsPartial()` (`src/PublicController.php:16-19`) already owns. This is the residual half of last round's finding 5. Action: add a `wantsPartial(Request): bool` helper to `Runtime`'s bullet and the shared-helpers line, and require the `ErrorHandler` bullet (`d-implementation-plan.md:37`) to render through `Runtime::htmlResponse()` and `Runtime::localeFromRequest()`; then `ErrorHandler::render()` and `PublicController` each lose a private copy. Trade-off: `ErrorHandler` keeps its no-DB/no-session guarantee, since these `Runtime` helpers touch only file translations and response construction; the next change to response shape or partial detection then lands in one place instead of three.

   Grade: Simple, minor

2. **Two planned config-helper methods have no caller in any category, and `SecretStore` still carries a stale dual-ownership comment**
   `DatabaseConfigWriter::current()` (`src/DatabaseConfigWriter.php:42-45`) has zero callers — `AdminController::settings()` calls `Database::loadConfig()` directly (`src/AdminController.php:368`) — and `SecretStore::path()` (`src/SecretStore.php:20-23`) has zero callers (`DataFile::path()` is used by `Database`, not this one); `tests/run.php:24` also imports `SecretStore` without using it. On top of that, `SecretStore`'s docblock (`src/SecretStore.php:7-10`) still says "used for secrets and the database configuration", contradicting the split `c-` and `d-` line 27 settled two rounds ago. Action: drop the two unused methods (and the unused test import), and fix the `SecretStore` docblock to say secrets only; the plan's `SecretStore`/`DatabaseConfigWriter` bullets and its inline-documentation step (line 74) should require the comment to state the secrets-only ownership. Trade-off: removal loses nothing — no live caller exists for either method, and the typed config read the admin page needs already lives in `Database::loadConfig()`. Reporting it, not cutting it.

   Grade: Efficient, minor

3. **Step 4 asks to document "receipts/retention", but no receipts concept exists in this design**
   `d-implementation-plan.md:74` says "Document non-obvious method purposes inline (closure reparenting, sanitiser policy, config/error behaviour, receipts/retention)". No requirement, design element, route or code file mentions receipts; only retention exists (`login_attempts` pruning in `src/Auth.php:71-73`, session sweep in `src/DbSessionHandler.php:33-56`, tested at `tests/run.php:440`). An implementer following this step would look for a component that is not in `b-` or `c-`. Action: change the clause to "retention" (or "login-attempt/session retention"), dropping "receipts/".

   Grade: Simple, minor

```cwf-review
state: findings
findings: 3
summary: implementation plan still lets the error handler duplicate the shared response, locale and partial-request helpers the plan claims are centralised, lists two uncalled config-helper methods behind a stale secrets/database ownership comment, and asks implementers to document a receipts concept the requirements and design never define
```
