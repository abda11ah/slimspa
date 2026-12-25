# Redesign frontend and add new CMS features - Requirements
**Task**: 2 (feature)

## Task Reference
- **Tracker ID**: internal-2
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/2-redesign-frontend-and-add-new-cms-features
- **Template Version**: 2.2

## Goal
Define functional and non-functional specifications for Redesign frontend and add new CMS features.

## Standing Requirements
Useful > Correct (incl. security) > Simple > Efficient. This task favors
correctness/security for uploads and admin auth, and simplicity by reusing
oat.ink components and vanilla JS/CSS instead of adding new libraries.

## Trade-offs
- Reuse oat.ink components/CSS variables over pixel-perfect custom artwork (Simple/Efficient vs visual fidelity; design structure preserved).
- Automatic idempotent schema upgrade over requiring manual migration (Simple for operators, tiny per-connection cost).

## Functional Requirements
### Core Features
- **FR1**: New editorial public design using oat.ink: topbar with dynamic language dropdown, brand/logo header, category menu with recursive submenus, search bar, hero featured article + featured posts, card grid, section heading, footer with Admin link.
- **FR2**: Static pages CRUD (Trix body, slug, main-menu option, no datetime, public route `/page/{slug}`) and articles with optional main-menu placement and publish datetime formatted by active language `date_style`.
- **FR3**: Dynamic `/sitemap` HTML page and `/sitemap.xml`, each menu item toggleable from admin settings for sitemap/downloads.
- **FR4**: Downloads admin upload/list/search/paginate/edit/delete and public `/downloads` page + safe file stream outside web root.
- **FR5**: Admin settings can edit header HTML, footer HTML and logo image; logo served via `/site/logo`; header/footer sanitized.
- **FR6**: Admin menu items are oat tabs; password change is a fieldset inside Settings; admin language selector is a dynamic dropdown from detected `lang/*.php` files.
- **FR7**: Theme selector previews instantly on change and only persists on save.
- **FR8**: Search and oat pagination on front (articles/pages/categories, items-per-page setting) and admin (articles/pages/categories/downloads).
- **FR9**: Optional CAPTCHA (hCaptcha/test provider) required on admin login when enabled in Settings; footer Admin link present.
- **FR10**: Existing Task-1 behavior (SPA with Mujs.js, categories closure/breadcrumbs, Trix, APCu i18n, CAPTCHA comments, SQLite/MariaDB switch, security) remains working.

### User Stories
- As a visitor I want a clear editorial home page with featured and recent posts, search, language switch and deep category menus so I can browse quickly.
- As an admin I want tabs, search/pagination, page/download management and site appearance settings so I can run the blog without editing code.

## Non-Functional Requirements
- **NFR1 Performance**: APCu translation cache retained; list/pagination queries bounded; no new frontend libraries.
- **NFR2 Usability**: oat.ink components for buttons, cards, forms, tabs, pagination, breadcrumbs, alerts, upload, switches; validation errors visible.
- **NFR3 Maintainability**: small repositories/services (`PageRepository`, `DownloadRepository`, `DateFormatter`), shared pagination helper, templates split into partials.
- **NFR4 Security**: CSRF on admin mutations, sanitized rich text/header/footer, upload validation/random names/attachment streaming, obfuscated secrets, datanfile opcache invalidation.
