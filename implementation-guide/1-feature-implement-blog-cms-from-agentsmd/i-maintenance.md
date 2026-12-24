# Implement Blog CMS from AGENTS.md - Maintenance
**Task**: 1 (feature)

## Task Reference
- **Tracker ID**: internal-1
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/1-implement-blog-cms-from-agentsmd
- **Template Version**: 2.2

## Goal
Define ongoing maintenance, monitoring, and support requirements for Implement Blog CMS from AGENTS.md.

## Monitoring Requirements
### System Health
- **Uptime**: target availability matches the hosting environment; monitor HTTP 200 on `/` and `/admin/login`.
- **Performance**: public page responses under 1 second on seeded SQLite; watch APCu availability/size (`apcu_cache_info`).
- **Resource Usage**: SQLite file growth and `storage/` disk usage; PHP-FPM/FrankenPHP worker memory.

### Application Metrics
- **Business KPIs**: published articles, categories, comments accepted/rejected.
- **User Metrics**: language usage (`?lang=fr|en`), theme changes, admin logins.
- **Error Rates**: PHP error log entries containing `Blog CMS error:` or `Blog CMS fatal:`; 500 responses.

### Alerting Rules
- **Critical**: missing/uninitialised database, MariaDB unreachable, storage permission drift (files not 0600/dirs not 0700), repeated login lockout.
- **Warning**: CAPTCHA transport failures, translation cache file corruption, failing test suite after changes.
- **Info**: weekly review of comments/admin changes and backups.

## Maintenance Tasks
### Regular Maintenance Schedule
- **Daily**: verify `/` and `/admin/login`, check PHP error log, confirm `storage/` backup completed.
- **Weekly**: review comments and translations; run `php tests/run.php`.
- **Monthly**: `composer update` review (Slim/PSR-7 security patches), refresh vendored Mujs.js/oat.ink/Trix if needed, SQLite `VACUUM`/backup validation.
- **Quarterly**: review hCaptcha keys/rotation, MariaDB schema compatibility, storage retention.

### Preventive Maintenance
- Database backup (`storage/database.sqlite` or MariaDB dump) and restore drill; `login_attempts`/`sessions` retention already prunes expired rows automatically.
- Log rotation: PHP error log managed by host; `storage/` permissions audit (0600 files / 0700 directories).
- Dependency audit: `composer audit`, check vendored asset versions (Mujs.js 1.6.0 SRI-verified, Trix 2.x, oat.ink).
- Dead-code audit: none required now (greenfield; CWF sweep available via `.cwf/docs/dead-code-audit.md`).
- Documentation: keep `README.md` setup/MariaDB/test commands current.

## Incident Response
### Common Issues
- **Database missing/uninitialised**: error page names config file and `config/schema.sql`/`config/init.sql`; run `php bin/db-init.php sqlite` or restore backup.
- **MariaDB unreachable after switch**: edit `storage/database.php` back to `'driver' => 'sqlite'` (or restore SQLite config) — site recovers without DB access.
- **Permissions drift**: run `chmod 0600 storage/database.* storage/secrets.php storage/database.sqlite` and `chmod 0700 storage`.
- **Comments all rejected**: CAPTCHA is fail-closed; configure provider/keys in `/admin/settings` or verify hCaptcha connectivity.

### Troubleshooting Guide
- **Symptom**: 500 page in production. **Diagnosis**: check PHP error log for `Blog CMS error:`; error page hides details in production by design. **Resolution**: check `storage/database.php`, `storage/secrets.php`, `lang/` readability; rerun tests.
- **Symptom**: translated text unchanged after edit. **Diagnosis**: check `lang/<locale>.php` writable/valid array; APCu TTL 60s + delete on save. **Resolution**: fix file permissions/contents; restart worker if needed.
- **Symptom**: worker crashes. **Diagnosis**: check log for `Blog CMS fatal:`/`worker error`; loop catches per-request errors. **Resolution**: fix failing extension/config; worker restart handled by container.

### Escalation Procedures
- **Level 1**: Site admin checks error log and runs `php tests/run.php`.
- **Level 2**: Developer inspects code/config; restores backup; verifies SQLite/MariaDB.
- **Level 3**: Owner decides rollback/merge or data recovery.

## Performance Optimisation
### Optimisation Areas
- APCu translation cache (shared RAM, 60s TTL) — verify extension loaded in FrankenPHP (`apcu` installed in Dockerfile).
- SQLite pragmas (`foreign_keys=ON`, `busy_timeout=5000`); indexes from unique slugs/primary keys; category closure table avoids recursive queries.
- OPcache in FrankenPHP image (built-in).

### Scaling Strategy
- Single FrankenPHP worker group sharing APCu (documented assumption for translation invalidation).
- Vertical scaling first; MariaDB switch via admin settings/storage config when multi-writer concurrency is needed.

## Documentation
### Runbooks
- `README.md`: setup, MariaDB init, local server, Docker, tests, security notes, layout.
- Backup/restore runbook: copy `storage/` (0600) and `lang/`; restore reverses.

### Knowledge Base
- `implementation-guide/` task docs (requirements, design, implementation, testing, retrospective).
- Design decisions: per-request `Runtime`, closure-table move algorithm, fail-closed CAPTCHA/sanitiser, test-only env overrides.

## Success Criteria
- [x] Monitoring and maintenance procedures documented
- [x] Maintenance tasks documented
- [x] Support/incident response documented
- [x] Backups and test suite defined for consistent performance

## Status
**Status**: Finished
**Next Action**: /cwf-retrospective
**Blockers**: None identified

**See `.cwf/docs/workflow/phases.md#status-values` for valid status values**

## Actual Results
Maintenance plan documented for the delivered Blog CMS: README runbook, health checks (`/`, `/admin/login`, `php tests/run.php`), storage permissions audit, backups of `storage/` and `lang/`, retention already implemented for sessions/login_attempts, MariaDB/SQLite switch recovery, and incident guidance. No production monitoring stack is part of this task; PHP error log and host/container monitoring cover alerts.

## Lessons Learned
Keep dependency/assets and storage permissions reviewed; the fail-closed CAPTCHA and database config recovery paths reduce common support incidents.
