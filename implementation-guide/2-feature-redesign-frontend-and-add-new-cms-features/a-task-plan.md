# Redesign frontend and add new CMS features - Plan
**Task**: 2 (feature)

## Task Reference
- **Tracker ID**: internal-2
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/2-redesign-frontend-and-add-new-cms-features
- **Baseline Commit**: 6586bc3f00521771b9e11a509e6198737a3c30c8
- **Template Version**: 2.2
- **Phase Set**: a-task-plan.md, b-requirements-plan.md, c-design-plan.md, d-implementation-plan.md, e-testing-plan.md, f-implementation-exec.md, g-testing-exec.md, h-rollout.md, i-maintenance.md, j-retrospective.md

## Goal
Apply the new editorial blog design (HubSpot-style hero/featured/cards layout)
while strictly adhering to oat.ink components and CSS variables, then implement
all new features described in `AGENTS.md`, and verify everything in a real
Chromium browser with the Browser skill.

**Why (intent):** The Task-1 CMS had the original minimal template and lacked
the newly expanded AGENTS.md feature set (static pages, downloads, sitemap,
editable header/footer/logo, nested submenus, search/pagination, admin tabs,
live theme preview, password fieldset, login CAPTCHA, date_style).
**Explicit request:** `/cwf-newtask : apply this new design while strictly adhere to oak.ink CSS framework , then apply all new features described in @AGENTS.md . Then run tests using Browser skill`
**Useful?** Yes — delivers the agreed visual direction and completes the CMS feature contract.
**Existing code touched:** Public/admin templates, `src/` controllers/repositories/runtime, config SQL schema/seed, lang files, assets, tests, README.

## Success Criteria
- [x] Public pages use the new editorial layout (topbar, header nav/search, hero + featured sidebar, cards, section heading, footer admin link) built on oat.ink classes/components/variables.
- [x] All new AGENTS.md features work: static pages, article publish datetime with lang `date_style` + optional menu, dynamic sitemap page + XML, public downloads with admin upload, editable header/footer/logo, recursive CSS submenus, admin tabs, password fieldset in Settings, dynamic language dropdown, live theme preview, front/admin search + pagination + items-per-page setting, login CAPTCHA toggle.
- [x] Existing behavior and security remain intact; `php -d apc.enable_cli=1 tests/run.php` passes.
- [x] Browser E2E (Playwright/Chromium via Browser skill) passes with screenshots and no console errors.

## Original Estimate
- Implementation + tests: Medium complexity, ~4 active hours (recorded as one session).

## Major Milestones
1. Task 2 branch and schema/domain extensions (pages, downloads, article menu/date, settings).
2. Redesign public layout + admin tabs/settings/search/pagination on oat.ink.
3. Automated PHP suite and live Browser skill walkthrough to green.

## Risk Assessment
### High Priority Risks
- **Existing databases missing new tables/columns**: mitigated by idempotent `Database::migrate()` auto-upgrade and fresh schema/init updates.
- **Breaking SPA partial/shell contract or existing security tests**: mitigated by keeping `#app` partial shape and re-running the full 455-assertion suite.

### Medium Priority Risks
- **Opcode cache serving stale mutable data files**: fixed with `opcache_invalidate()` in `DataFile::readStrict()/write()`.
- **Upload safety**: files stored outside public root with random names, validated size/type, streamed as attachments.

## Dependencies
- PHP 8.5 CLI + extensions (pdo_sqlite, apcu, curl, mbstring, dom, fileinfo), Playwright Core + system Chromium (Browser skill), existing Slim/FrankenPHP project.
