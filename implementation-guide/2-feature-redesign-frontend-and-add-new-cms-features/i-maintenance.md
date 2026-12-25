# Redesign frontend and add new CMS features - Maintenance
**Task**: 2 (feature)

## Task Reference
- **Tracker ID**: internal-2
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/2-redesign-frontend-and-add-new-cms-features
- **Template Version**: 2.2

## Goal
Establish ongoing care for the new features.

## Maintenance Notes
- Uploads live under `storage/uploads` (logo, 2 MB max png/jpg/gif/webp) and `storage/downloads` (20 MB max). Monitor disk usage/back up the `storage/` volume; orphan cleanup happens on replace/delete via admin.
- If future settings/columns are added, extend `Database::migrate()` and both SQL schema/init pairs (SQLite + MariaDB) and add matching lang keys to all `lang/*.php` files (admin translation editor can fill translations).
- Browser regression script and screenshots are kept in task scratch (not committed); re-run `php -d apc.enable_cli=1 tests/run.php` for CI-style checks.
- No cron/background job introduced.
