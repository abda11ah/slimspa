# Implement Blog CMS from AGENTS.md - Plan
**Task**: 1 (feature)

## Task Reference
- **Tracker ID**: internal-1
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/1-implement-blog-cms-from-agentsmd
- **Baseline Commit**: 7b1c46b1985141b030aa8f66354cc091c84c1e02
- **Template Version**: 2.2
- **Phase Set**: a-task-plan.md, b-requirements-plan.md, c-design-plan.md, d-implementation-plan.md, e-testing-plan.md, f-implementation-exec.md, g-testing-exec.md, h-rollout.md, i-maintenance.md, j-retrospective.md

## Goal
Implement the Blog CMS described in `AGENTS.md`, from scratch, and run all tests until the CMS is done.

**Why (intent):** The repository currently holds only the project brief (`AGENTS.md`) and the CWF bootstrap — there is no application code. The owner wants a working, tested, lightweight multilingual blog CMS built from that brief so the project moves from specification to a runnable product.

**Explicit request:** `/cwf-new-task implement ./AGENTS.md tasks and run all tests until CMS is done, all commands allowed`

Deliverables named in `AGENTS.md`, preserved:
- "build from scratch a lightweight Multilingual blog CMS (currently only french and english but everyone can edit lang file on admin panel) built as a Single Page Application (SPA) powered by a PHP backend (FrankenPHP) and SQLite/MariaDB"
- "Web Server & Runtime: FrankenPHP (dunglas/frankenphp Alpine image) running index.php in worker mode via Docker (with docker-compose.yml file)"
- "Main PHP framework will be slim (https://www.slimframework.com/)"
- "Database: SQLite by default, with easy switching to MariaDB (including for the admin panel)"
- "Frontend & SPA: Micro-JS architecture powered by Mujs (https://mujs.org/).js (fetching partial HTML page fragments from the backend) and styled with the oat.ink CSS framework"
- "Rich Text Editor: Trix (https://github.com/basecamp/trix) (WYSIWYG) for article creation and editing"
- "Internationalization (i18n): French language support cached exclusively via APCu"
- "Hierarchy Management: Closure table pattern for unlimited category depth and breadcrumb generation"
- "the oat.ink CSS framework allow theme switching on admin panel and save it as global setting"
- Features: SPA frontend navigation with partial HTML rendering via Mujs.js; unlimited category nesting and dynamic breadcrumbs via a closure table; admin authentication and dashboard; full CRUD management for categories (tree structure) and articles (WYSIWYG); public comment submission system protected by CAPTCHA (configurable hcaptcha from admin panel, example https://github.com/abda11ah/plxHCaptcha); high-performance French localization stored in APCu (many connections share RAM translated strings)
- Database setup: `config/schema.sql` (creates required tables including category closure table) and `config/init.sql` (initial sample data)
- Admin access: login URL `/admin/login`, username `admin`, password `admin123` (changeable in admin panel)
- Testing checklist: admin authentication and dashboard access; create/edit/delete nested categories (tree structure & breadcrumbs); create/edit/delete articles using Trix; SPA frontend navigation and partial page rendering via Mujs.js; public comment submission with CAPTCHA validation; French/English localization loading properly from APCu; "run all tests until CMS is done, all commands allowed"

**Useful?** Yes — without it the repository has no CMS at all; the alternative is a specification-only repo. The cost is building and testing a full small application (backend routes, schema, frontend SPA, admin UI, tests) in this task.
- "Implement ./AGENTS.md tasks": the brief's deliverables are the product itself; building them is the only way to have the CMS.
- "run all tests until CMS is done": without executable verification the CMS would be asserted rather than demonstrated; automated tests are the evidence that each feature works.
- "all commands allowed": grants permission to run the build/install/test commands needed to verify the result; no extra product feature.

**Existing code touched:** none — only `AGENTS.md`, `implementation-guide/`, and the CWF bootstrap exist; the CMS is greenfield (new `config/`, application code, frontend assets, tests, Docker files).

<!-- The goal is owner-owned. Do not unilaterally narrow or widen it. Surface any
     scope change (either direction) or goal/why tension to the owner as a decision. -->

## Success Criteria
<!-- Criteria must be outcome-shaped (observable results), never named after a
     not-yet-chosen mechanism. See `planning.md`, "Open-decisions gate & outcome-shaped
     criteria", for the definition and worked examples. -->
- [ ] An admin can sign in at `/admin/login` with username `admin` / password `admin123`, reach the dashboard, and change the password from the admin panel.
- [ ] An admin can create, edit, move (reparent) and delete categories at unlimited nesting depth, and public pages show correct dynamic breadcrumbs for the chosen category path.
- [ ] An admin can create, edit and delete articles with a Trix rich-text body, assign them to a category, and view them on the public site.
- [ ] A visitor can browse the SPA frontend with client-side navigation that fetches partial HTML fragments, and pages load the active theme.
- [ ] A visitor can submit a comment on an article; submission is rejected without a valid CAPTCHA and accepted with one, and the CAPTCHA provider/keys are configurable from the admin panel.
- [ ] All public UI strings exist in French and English, an admin can edit language strings from the admin panel, and translated strings are served from shared APCu cache.
- [ ] The schema and sample data initialise cleanly from `config/schema.sql` and `config/init.sql` on SQLite, and the documented database setting can be switched to MariaDB without code changes.
- [ ] The application runs under FrankenPHP in worker mode via Docker (`docker-compose.yml`), and the full automated test suite passes, covering every item of the AGENTS.md testing checklist.

## Original Estimate
**Effort** (active hours — see `.cwf/docs/glossary.md#active-hours`; n/a for phases this
task type lacks):
- a Planning: 0.3 h · b Requirements: 0.4 h · c Design: 0.6 h · d Implementation plan: 0.6 h
- e Testing plan: 0.4 h · f Implementation: 5 h · g Testing: 1.5 h · h Rollout: 0.1 h
- i Maintenance: 0.1 h · j Retrospective: 0.2 h · **Total**: 9.2 h
**Complexity**: High
**Dependencies**: PHP 8.x CLI for local testing, Composer packages (Slim, PSR-7 implementation, PDO SQLite extension), Mujs.js and Trix and oat.ink browser assets (vendored or CDN), a running runtime for integration checks (PHP built-in server or FrankenPHP; Docker for container verification), optional APCu extension for i18n cache.

## Major Milestones
1. **Milestone 1**: Database schema and seed data (`config/schema.sql`, `config/init.sql`) plus DB connection layer working on SQLite with a MariaDB-switchable configuration and closure-table category operations.
2. **Milestone 2**: Slim backend routes: public SPA fragments/pages, admin authentication and dashboard, category CRUD, article CRUD, comments + CAPTCHA, admin-editable i18n (APCu) and settings (theme, CAPTCHA, database).
3. **Milestone 3**: Frontend: SPA shell with Mujs.js partial navigation, oat.ink styling with theme switching, Trix editor in admin, French/English UI.
4. **Milestone 4**: Packaging: FrankenPHP worker-mode entry `index.php` + `docker-compose.yml`, and an automated test suite covering the AGENTS.md testing checklist, all passing.

## Risk Assessment
### High Priority Risks
- **APCu missing in the test environment**: French i18n is required to be cached via APCu, and CLI only enables APCu with `apc.enable_cli=1`.
  - **Mitigation**: Use APCu when available with a documented CLI flag, provide a graceful fallback for environments without the extension while still testing the APCu path where present; document runtime requirements.
- **Mujs.js / Trix / oat.ink availability and exact APIs**: the brief points at `https://mujs.org/` and external repos; assets may need vendoring or reading from CDN.
  - **Mitigation**: Use Context7 / fetch the official docs and vendored copies during implementation; keep frontend micro-JS thin so a broken asset cannot break server-rendered fragments.
- **FrankenPHP worker mode cannot be run if Docker or the binary is unavailable in this environment**.
  - **Mitigation**: Still ship `index.php` worker-mode entry and `docker-compose.yml`; verify behaviour through a local PHP server and static checks, and run Docker if the runtime permits.

### Medium Priority Risks
- **MariaDB switchable schema**: SQL dialect differences (AUTOINCREMENT vs AUTO_INCREMENT, datetime functions) can break a single `schema.sql`.
  - **Mitigation**: Keep schema portable or supply dialect-aware initialisation, and test SQLite path plus document MariaDB DSN switch in admin settings.
- **Closure table integrity on move/delete**: reparenting/deleting a subtree without updating closure rows corrupts breadcrumbs.
  - **Mitigation**: Centralise closure mutations in a repository/helper with transactional updates, covered by tests for nested move/delete.

## Dependencies
- PHP CLI with `pdo_sqlite` (and `apcu` if available) for local tests; Composer for Slim and PSR-7 dependencies.
- Optionally Docker for FrankenPHP container verification.
- External frontend assets: Mujs.js, Trix editor, oat.ink CSS framework (vendored into `public/` when possible).

## Constraints
- Must follow the stack named in `AGENTS.md`: FrankenPHP worker mode via `docker-compose.yml`, Slim, SQLite default/MariaDB switch, Mujs.js partial-HTML SPA, oat.ink with theme switch, Trix, APCu-backed French i18n, closure-table categories, hCaptcha-capable comments.
- Must keep the CMS lightweight (single-app PHP backend, no heavy build pipeline).
- Admin credentials at init: `admin` / `admin123`, changeable from the admin panel.
- Tests must cover every item of the AGENTS.md testing checklist and all pass.

## Open Decisions
Each is named for requirements/design; none is resolved in this phase.
- What automated test mechanism should exercise routes and database logic (PHPUnit vs a lightweight scripted runner), given the repo currently has no test tooling?
- Should frontend assets (Mujs.js, Trix, oat.ink) be vendored into the repository or loaded from pinned CDN URLs?
- How should the CAPTCHA be verified so tests can run without live hCaptcha network calls — a pluggable verifier with a test/dummy provider, or hCaptcha-only?
- How should the MariaDB switch be expressed — an admin-panel DSN/password setting stored in DB/config, environment variables, or both?
- Which oat.ink themes are offered in the admin theme switcher, and where is the global theme stored?
- Should comments be moderated (pending/approved) by default, and who can approve them in the admin panel?
- What is the per-request worker lifecycle for FrankenPHP worker mode (state reset between requests) and how is it tested outside Docker?

## Decomposition Check
Review these signals to determine if this task should be broken into subtasks:
- [ ] **Time**: Will this take >1 week? No — scoped as a single-session build with automated verification.
- [ ] **People**: Does this need >2 people working on different parts? No — single implementer.
- [x] **Complexity**: Does this involve 3+ distinct concerns? Yes — schema/DB, backend routes/auth, frontend SPA, admin UI, comments/CAPTCHA, i18n.
- [ ] **Risk**: Are there high-risk components that need isolation? Partially (APCu/FrankenPHP runtime availability) — mitigated by fallbacks and static/static-server checks.
- [x] **Independence**: Are parts separately workable? Partially — layers are separable in code, but the deliverable is one integrated CMS verified end-to-end.

**Assessment**: 2 signals are weakly triggered (complexity and partial independence), but the work is one cohesive greenfield build with sequential dependencies and a single implementer, and the owner asked for one task to implement the brief and run tests until the CMS is done. Kept as a single task; subtasks can be extruded later if the owner wishes.

## Status
**Status**: Finished
**Next Action**: /cwf-requirements-plan
**Blockers**: None identified

**See `.cwf/docs/workflow/phases.md#status-values` for valid status values**

## Actual Results
Task completed: Blog CMS implemented from AGENTS.md with all phases, security/robustness review fixes, Docker packaging and 335 passing test assertions.

## Lessons Learned
Capturing the goal and explicit deliverables before design kept scope faithful; early enumeration of risks (APCu/Docker/MariaDB availability) guided fallbacks.
