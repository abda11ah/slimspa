# Blog CMS — Implementation Guide

CWF (Coding with Files) project documentation for **Blog CMS** (`slimspa` on GitHub: https://github.com/abda11ah/slimspa).

Source of truth for the project brief: [`../AGENTS.md`](../AGENTS.md) (gitignored in this repo).

## Project overview

Goal (from `AGENTS.md`): build from scratch a lightweight multilingual blog CMS
— currently only French and English, but everyone can edit the lang file on the
admin panel — built as a Single Page Application (SPA) powered by a PHP backend
(FrankenPHP) and SQLite/MariaDB. Use Context7 when docs are needed.

### Tech stack & architecture

- **Web server & runtime:** FrankenPHP (`dunglas/frankenphp` Alpine image) running `index.php` in worker mode via Docker (`docker-compose.yml`).
- **PHP framework:** Slim — https://www.slimframework.com/
- **Database:** SQLite by default, with easy switching to MariaDB (including for the admin panel). Initialise from `config/schema.sql` (tables, including the category closure table) and `config/init.sql` (sample data) in `config/`.
- **Frontend & SPA:** Micro-JS architecture powered by Mujs.js (https://mujs.org/) fetching partial HTML page fragments from the backend, styled with the oat.ink CSS framework. oat.ink allows theme switching on the admin panel, saved as a global setting.
- **Rich text editor:** Trix (https://github.com/basecamp/trix) WYSIWYG for article creation/editing.
- **i18n:** French (and English) language support cached exclusively via APCu — many connections reuse the same shared-RAM translated strings. Lang files are editable from the admin panel.
- **Hierarchy:** Closure table pattern for unlimited category depth and breadcrumb generation.

### Features

- SPA frontend navigation with partial HTML rendering via Mujs.js
- Unlimited category nesting and dynamic breadcrumbs via a closure table
- Admin authentication and dashboard
- Full CRUD for categories (tree structure) and articles (Trix WYSIWYG)
- Public comment submission protected by CAPTCHA (hCaptcha, configurable from the admin panel; example: https://github.com/abda11ah/plxHCaptcha)
- French/English localization loaded from APCu

### Admin access (as specified in `AGENTS.md`)

- Login URL: `/admin/login`
- Username: `admin`
- Password: `admin123` (can be changed in the admin panel)

### Testing checklist (from `AGENTS.md`)

- [ ] Admin authentication and dashboard access
- [ ] Create, edit, and delete nested categories (tree structure & breadcrumbs)
- [ ] Create, edit, and delete articles using the Trix WYSIWYG editor
- [ ] SPA frontend navigation and partial page rendering via Mujs.js partial pages
- [ ] Public comment submission with CAPTCHA validation (hCaptcha, configurable in admin panel)
- [ ] French/English localization loading properly from APCu

## Navigation index

| Path | Purpose |
|---|---|
| [`cwf-project.json`](cwf-project.json) | CWF project configuration (name, task tracking, sandbox, alignment, security review, `versioning.major_minor`) |
| [`../AGENTS.md`](../AGENTS.md) | Project brief: goal, tech stack, features, database setup, admin access, testing checklist |
| [`../CLAUDE.md`](../CLAUDE.md) | CWF preamble (sentinel-wrapped block owned by CWF) |
| Tasks | Created under this directory by `/cwf-new-task` — none yet |

## Command reference

Invoke CwF phases using the `Skill` tool (e.g. `Skill("cwf-task-plan")`). Do not manually read or follow `SKILL.md` instructions directly. All phases are mandatory; if a phase is genuinely inapplicable, mark it `Skipped` via the workflow process — do not silently omit it.

| Skill | Purpose |
|---|---|
| `Skill(cwf-init)` | Initialise the CWF system for a project (this step) |
| `Skill(cwf-config)` | Configure CWF system paths and settings |
| `Skill(cwf-new-task)` | Create a categorised implementation guide (hierarchical) |
| `Skill(cwf-new-subtask)` | Create a sub-implementation task within an existing task |
| `Skill(cwf-current-task)` | Manage the current task stack for context tracking |
| `Skill(cwf-delete-task)` | Delete the most-recent task (reverse of `/cwf-new-task`) |
| `Skill(cwf-status)` | Show progress across the implementation guide hierarchy |
| `Skill(cwf-extract)` | Extract a specific section from the implementation guide (task-based) |
| `Skill(cwf-task-plan)` | Guide through the planning phase |
| `Skill(cwf-requirements-plan)` | Guide through the requirements phase |
| `Skill(cwf-design-plan)` | Guide through the design phase |
| `Skill(cwf-implementation-plan)` | Guide through the implementation phase |
| `Skill(cwf-testing-plan)` | Guide through the testing phase |
| `Skill(cwf-implementation-exec)` | Guide through implementation execution |
| `Skill(cwf-testing-exec)` | Guide through testing execution |
| `Skill(cwf-rollout)` | Guide through the rollout phase |
| `Skill(cwf-maintenance)` | Guide through the maintenance phase |
| `Skill(cwf-retrospective)` | Guide through the retrospective phase |
| `Skill(cwf-backlog-manager)` | Show or manipulate the project backlog/changelog |
| `Skill(cwf-security-check)` | Verify file integrity and sources for the CWF system |

## Getting started

1. CWF is initialised: configuration in [`cwf-project.json`](cwf-project.json), navigation in this file.
2. Create the first task with `Skill(cwf-new-task)`.
3. Task tracking defaults to GitHub issues (`https://github.com/abda11ah/slimspa/issues`, `issues-{{number}}`), falling back to `internal-{{number}}` for tasks without an issue yet.
