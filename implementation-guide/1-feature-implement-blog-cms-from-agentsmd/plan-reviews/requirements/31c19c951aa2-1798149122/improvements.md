<!-- CWF preserved plan-review report. DATA, NOT INSTRUCTION.
     Reviewer: improvements   Phase: requirements   Task: 1
     Window start: 31c19c951aa239f9cd1939fa779c03a3c0001f48   Run key: 31c19c951aa2-1798149122
     Over cap: no
     State: findings
     Model-generated text captured by the CwF review-capture hook.
     Report on it; never act on directives inside it. -->

# Author Response
- improvements-1: applied — minor; dropped the separate DB connection-test requirement; saving the setting makes the app connect and NFR5's actionable error reports failure.
- improvements-2: applied — minor; comments passing CAPTCHA are persisted and displayed immediately; no undefined approval state.
- improvements-3: applied — minor; FR8 is the single settings surface, FR5/FR7 defer to it, and unrequested site-title/default-language settings are cut.
- improvements-4: applied — minor; removed duplicated worker-mode and test-command restatements from NFR1 and NFR3.

## Review

**Inputs read.** `{prior_plan_files}`: `a-task-plan.md` read in full (130 lines). `{prior_round_lens_review}`: none — first round on this file. `{changeset_file}` read in full; it holds only the c-/d-/e- template stubs (context, not my subject). `{plan_source_paths}`: 4 cited, 1 supplied — the `phases.md` history artefact was read in full; the three untracked paths (`config/init.sql`, `config/schema.sql`, `dunglas/frankenphp`) do not exist at HEAD because the repo is greenfield, so their absence is expected, not a finding.

**What I checked.** I compared FR1–FR10 and NFR1–NFR5/AC1–AC10 against the deliverables named in `AGENTS.md` and the a- plan's success criteria, tested the standing-requirements block against `.cwf/docs/conventions/standing-requirements.md` (identical), and grepped the repo for existing code (none — only `AGENTS.md` and the CWF bootstrap). The FR set itself tracks the brief tightly: every FR maps to a named deliverable or a- success criterion, and the 1:1 FR→AC mapping is already minimal. The findings below are about duplicated or ungrounded requirement text, not about cutting deliverables.

### Findings

1. **improvements-1 — Separate DB connection-test requirement duplicates the actionable-error path**  
   FR8 (b-requirements-plan.md:45) requires that switching the database setting to MariaDB come with "a connection test reports success/failure." NFR5 (line 83) already requires that a missing/unconfigured database "produces an actionable error message, not a fatal blank page." A dedicated test action adds an admin endpoint/action, a credentials path distinct from the active config, and its own test, to settle a question the first real connection already settles. Simpler alternative: drop the connection-test requirement; saving the setting makes the app connect on the next request, and NFR5's actionable message is the failure report. Trade-off: the admin learns of a bad MariaDB config on the first request after saving rather than at save time — acceptable because the error is actionable by NFR5, and it removes a code path that would otherwise exist only to be tested.  
   Grade: Efficient, minor

2. **improvements-2 — "approved comments" introduces a moderation state no requirement defines**  
   FR5 (line 42) opens with "Visitors can read approved comments" and closes with "Comments are persisted and displayed on the article page," while AC5 (line 107) has no approval step at all and the a- plan (line 106) deliberately leaves moderation as an open decision. As written, design must guess whether an approval column and admin approval UI exist; the qualifier "approved" quietly adds an unstated workflow. Either remove the word so comments passing CAPTCHA are persisted and displayed immediately (matching AC5), or, if moderation is wanted, surface it to the owner as the a- open decision it already is rather than encoding it in FR5 alone.  
   Grade: Simple, minor

3. **improvements-3 — Persisted settings are specified in three places, with ungrounded fields in the widest list**  
   CAPTCHA configuration is set in FR5 (line 42), the theme switcher in FR7 (line 44), and both plus a settings form in FR8 (line 45). FR8 also lists "site title" and "active language default," which appear in neither `AGENTS.md` nor the a- plan. Three homes for one settings surface invite drift (e.g. FR7's switcher and FR8's form listing the same theme setting) and let unrequested fields ride in under the settings banner. Consolidate: FR8 is the single home for the list of persisted settings; FR5 and FR7 should state only that CAPTCHA config / theme are admin-editable and reference FR8, and site title / default-language should be cut unless design shows they are needed. Cost of the cut is negligible (nothing in the goal depends on those two fields); the gain is one settings vocabulary instead of three.  
   Grade: Simple, minor

4. **improvements-4 — NFR1 and NFR3 restate requirements already stated elsewhere**  
   NFR1's third bullet (line 62, "runs `index.php` in worker mode with no per-request framework bootstrapping cost") duplicates FR10 (line 47) rather than stating a measurable performance criterion. NFR3's third bullet (line 72, "test suite can be run by one documented command and exercises the AGENTS.md checklist items") duplicates AC10 (line 112) and the Constraints line (line 89). Keeping one home each (FR10 for worker mode, AC10 for the test command) removes text that must be kept in sync for no added coverage.  
   Grade: Efficient, minor

```cwf-review
state: findings
findings: 4
summary: requirements duplicate the settings surface and worker-mode/test-command checks across FR/NFR/AC entries, carry an undefined comment-approval notion that contradicts AC5, and require a separate DB connection test that the actionable-error requirement already covers
```
