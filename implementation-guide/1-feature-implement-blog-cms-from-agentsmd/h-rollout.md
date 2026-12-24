# Implement Blog CMS from AGENTS.md - Rollout
**Task**: 1 (feature)

## Task Reference
- **Tracker ID**: internal-1
- **Task URL**: N/A (internal task)
- **Parent Task**: N/A
- **Branch**: feature/1-implement-blog-cms-from-agentsmd
- **Template Version**: 2.2

## Goal
Define deployment strategy and rollout plan for Implement Blog CMS from AGENTS.md.

## Deployment Strategy
### Release Type
- **Strategy**: Single-environment local/Docker deployment (greenfield CMS, no existing traffic)
- **Rationale**: The task builds the CMS from scratch; there is no production traffic to migrate, so a staged blue-green rollout would add process without reducing risk. Deployment is reproducible from the README: Composer install, `php bin/db-init.php sqlite` (or MariaDB scripts), then PHP built-in server or `docker compose up --build`.
- **Rollback Plan**: Stop the PHP/Docker process; restore `storage/database.sqlite` from backup (or point `storage/database.php` back to SQLite), restore `lang/` from version control/backup. Because the code is greenfield on a feature branch, reverting the merge/commit is the code rollback.

### Pre-Deployment Checklist
- [x] Code review completed via CWF review rounds (plan and exec changeset reviews)
- [x] All tests passing (`php tests/run.php`: 305 assertions, exit 0)
- [x] Security checks in test suite (hashed passwords, CSRF, CAPTCHA fail-closed, sanitisation, owner-only files, blocked paths)
- [x] Documentation updated (`README.md` setup, MariaDB init, local/Docker run, tests)
- [ ] Operator commits/merges the task branch (CWF policy: agent suggests merge, does not run it)
- [ ] Docker image built and container started in the target environment (optional; Container runtime not available in this environment; Caddyfile/Dockerfile statically verified)

## Rollout Plan
### Stage 1: Local verification
- **Scope**: Developer workstation via `php -d apc.enable_cli=1 -S 127.0.0.1:8080 -t public index.php`
- **Success Metrics**: `/admin/login` reachable with `admin`/`admin123`; public SPA navigation returns fragments; full test suite exits 0.

### Stage 2: Container verification
- **Scope**: `docker compose up --build` on a host with Docker using `dunglas/frankenphp:1-php8.4-alpine`
- **Success Metrics**: port 8080 serves the site, worker mode processes requests, `storage/` persisted, admin edits translations/theme persist.

### Stage 3: Production use
- **Scope**: Change seeded admin password in `/admin/password`; optionally configure hCaptcha keys in `/admin/settings` (leave unconfigured to keep comments fail-closed); choose SQLite or MariaDB in `/admin/settings`.
- **Monitoring**: PHP error log for `Blog CMS error:`/`Blog CMS fatal:` lines; storage files remain 0600 in 0700 directory; backup `storage/` and `lang/`.

## Monitoring
### Key Metrics
- **Performance**: local page responses well under 1 second on seeded SQLite; APCu hit ratio for translations.
- **Errors**: PHP error log entries for database/config errors, failed CAPTCHA transport, 500s.
- **Business**: comments accepted/rejected, admin content changes.

### Alerting
- Critical error thresholds: any 500 in production error log; missing/uninitialised DB actionable message.
- Performance degradation: page responses exceeding 1 second on seeded dataset.

## Rollback Plan
### Triggers
- Critical error rate or data corruption after deployment
- Failed Docker start or unreachable database with no config-file recovery

### Procedure
1. **Immediate**: Stop the web process/container.
2. **Rollback**: Restore previous `storage/` database backup and `lang/` files; revert the task branch merge if code rollback is required.
3. **Communication**: Notify site owner.
4. **Analysis**: Inspect PHP error log and CWF test output before retrying.

## Success Criteria
- [ ] Deployment completed without issues
- [ ] All monitoring metrics within acceptable ranges
- [ ] User feedback positive or neutral
- [ ] Business objectives met
- [ ] No rollbacks required

## Status
**Status**: Finished
**Next Action**: /cwf-maintenance
**Blockers**: None identified

**See `.cwf/docs/workflow/phases.md#status-values` for valid status values**

## Actual Results
Local deployment verified via PHP built-in server and the 335-assertion test suite (exit 0). Docker/FrankenPHP deployment is packaged (`Dockerfile`, `docker-compose.yml`, `Caddyfile` with root `/app/public` and worker `/app/index.php` `match *`) and statically verified by tests; container runtime verification was not available in this environment. Owner must merge the task branch (CWF policy: agent suggests merge, does not run it) and may build/run the Docker image before production use.

## Lessons Learned
Container runtime verification should be run where Docker is available; the Caddyfile worker match behaviour was verified against FrankenPHP documentation.
