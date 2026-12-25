# Redesign frontend and add new CMS features - Retrospective
**Task**: 2 (feature)

## Task Reference
- **Tracker ID**: internal-2
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/2-redesign-frontend-and-add-new-cms-features
- **Template Version**: 2.2

## Goal
Capture lessons from the redesign and feature work.

## What Went Well
- oat.ink docs via Context7 gave exact components (`role=tablist/tab`, `menu.buttons`, `ot-upload`, `details`, variables) so the redesign stayed framework-native.
- Isolated temp-state PHP server + Playwright allowed full CRUD/upload/CAPTCHA testing without touching runtime data.
- Automatic schema upgrade kept old databases working with near-zero operator effort.

## What Was Learned
- Mutable PHP data files (`database.php`, `lang/*.php`) can be served stale by opcache (`revalidate_freq=2`); `DataFile` now invalidates opcache on read/write, fixing intermittent MariaDB config-switch test failures.
- Browser `<input type="datetime-local">` rejects seconds unless `step="1"`; required for `HH-mm-ss` date_style input.
- MuJS handles 422 form responses asynchronously on error fallback; browser tests must wait for rendered error content rather than only the response event.
- PHP `is_file()` stat cache in test processes can mask server-side deletion; call `clearstatcache()`.

## Follow-ups
- Optional: add these Playwright browser checks to CI/backlog when headless Chromium is available in CI; extend MariaDB migration smoke coverage in CI.
