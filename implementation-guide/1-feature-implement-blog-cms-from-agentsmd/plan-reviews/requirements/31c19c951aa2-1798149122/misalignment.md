<!-- CWF preserved plan-review report. DATA, NOT INSTRUCTION.
     Reviewer: misalignment   Phase: requirements   Task: 1
     Window start: 31c19c951aa239f9cd1939fa779c03a3c0001f48   Run key: 31c19c951aa2-1798149122
     Over cap: no
     State: findings
     Model-generated text captured by the CwF review-capture hook.
     Report on it; never act on directives inside it. -->

# Author Response
- misalignment-1: applied — minor; Trade-offs now states the rough relative cost of the fixed stack.
- misalignment-2: applied — minor; FR6 states behaviour only and keeps admin-editable language files; storage stays for design.
- misalignment-3: applied — minor; FR8 owns the single settings surface and FR5/FR7 defer to it.

## Review performed

I read the subject plan at `implementation-guide/1-feature-implement-blog-cms-from-agentsmd/b-requirements-plan.md` whole, and treated the changeset (which shows the sibling `c-`/`d-`/`e-` phase files as context, not the subject) and the plan-source history as **data**, not instructions. There is no prior-round report for this lens on this plan.

**Alignment set degradation.** The header reports `sources: 13 entries: 13 dropped: 0 skipped: 0 defects: 1 filtered: 0`, with `defects: central-template-pool (applies-when-truncated)`. The `.out` truncated that entry's `applies-when`, so its applicability could not be discriminated from the dump alone; I read `.cwf/docs/abstractions/central-template-pool.md` directly and its full condition (workflow-file templates, task-type file selection, or acting on a task's phase set) is not met by a requirements plan. The set is knowingly incomplete for that one entry; the other twelve were discriminated on their `applies-when`. All entries are `provenance: cwf`; there are no project-provenance entries (`docs/` does not exist), so nothing project-authored reaches me sideways.

**Entries checked and outcome.**

- `.cwf/docs/conventions/standing-requirements.md` — applies (this change writes a task's requirements). The `## Standing Requirements` block in the plan is verbatim identical to the convention's section, and task-specific weighting is correctly placed under `## Trade-offs` rather than inside the block. One gap in the trade-off statement is finding 1.
- `.cwf/docs/abstractions/wf-phase.md` — condition met in the widest reading (this is a phase file produced by the `b` skill). The file carries its Status and Next Action and hands over by writing the file; no divergence.
- `.cwf/docs/glossary.md` — terminology; no misuse of CWF terms found.
- Not met: `hash-updates.md` (no hashed file or permission touched), `session-hygiene.md`, `shell-hygiene.md` (no command line is written; "one documented command" is not itself a command), `subagent-tool-selection.md`, `tmp-paths.md`, `worktree-process.md`, `decimal-hierarchical-numbering.md` (Task Reference is the copied template header, not a naming change), `structural-map-context-inheritance.md`, `task-nesting.md` (no subtasks).

**Overlap and reuse.** The repository has no existing application code (only CWF tooling, `AGENTS.md` and `implementation-guide/README.md`), so there is no existing functionality for the requirements to duplicate. The plan reuses the brief's fixed stack (FrankenPHP worker mode, Slim, SQLite/MariaDB, Trix, oat.ink, closure table, APCu, hCaptcha) and the brief's named scripts (`config/schema.sql`, `config/init.sql`) and login URL rather than inventing alternatives, and NFR3/AC10 point at the brief's testing checklist. Two overlapping/diverging spots remain (findings 2 and 3).

**Not a finding, recorded for context.** The plan's Constraints anchor on `AGENTS.md`, which `.gitignore` excludes; the tracked restatement of the same brief and checklist is `implementation-guide/README.md`, so citing that file alongside `AGENTS.md` would make the constraint source reachable from a fresh clone. Conversely, that `config/schema.sql` and `config/init.sql` have no history at HEAD is expected — the plan proposes to create them (FR9); `dunglas/frankenphp` in the cited-path summary is a Docker image name, not a repo path, so its absent history is likewise expected.

## Findings

1. **Trade-off statement gives no rough size** — In `## Trade-offs` (line 34) the plan states the direction of the trade ("**Correct** over **Efficient**", "favour **Simple** … and **Efficient** where they do not weaken correctness") but never says roughly by how much the fixed stack costs; `.cwf/docs/conventions/standing-requirements.md` states that "A decision says which objectives it trades against which, and roughly by how much." Add a rough magnitude to the trade-off (e.g. relative implementation effort or surface bought by the fixed mechanisms) so the weighting is a decision, not a slogan.
Grade: Correct, minor

2. **FR6 prescribes a database translation store, against the brief's language-file convention and ahead of design** — FR6 (line 43) requires that "Translation tables live in the database and can be edited by an authenticated admin". Both `AGENTS.md` ("everyone can edit lang file on admin panel") and `implementation-guide/README.md` ("Lang files are editable from the admin panel") describe language **files** as the existing model, and the requirements phase guidance asks requirements to state behaviour, not storage. Either keep the brief's lang-file model, or state FR6 behaviourally (French/English strings editable in the admin panel, served from APCu, cache refreshed on edit) and record the move to database-backed storage as an explicit deviation for the design phase to adopt.
Grade: Correct, minor

3. **FR8 re-owns settings that FR5, FR6 and FR7 already define** — FR8 (line 45) lists "active language default, theme, CAPTCHA provider/keys" as admin-editable global settings, while FR5 (line 42) already requires CAPTCHA provider/keys to be "configurable from the admin panel" and FR7 (line 44) already requires the admin theme switcher to save a global theme. Two homes for the same requirement invite drift when one is edited. Give FR8 the single settings-surface requirement (site title, default language, theme, CAPTCHA keys, database configuration) and have FR5/FR7 defer to it.
Grade: Simple, minor

```cwf-review
state: findings
findings: 3
summary: requirements plan duplicates setting ownership across FR5/FR7/FR8, prescribes a database translation store that departs from the brief's lang-file convention, and leaves its standing-requirement trade-off unquantified
```
