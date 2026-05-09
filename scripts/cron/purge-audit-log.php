#!/usr/bin/env php
<?php
// =============================================================
// Money Planner v2 — Cron: purge audit_log > 30 days
//
// Deletes rows from audit_log whose created_at is older than the
// configured retention window. Designed to be invoked by cron daily.
//
// Suggested cPanel cron entry (daily at 03:00):
//   0 3 * * * /usr/local/bin/php /home/USER/public_html/scripts/cron/purge-audit-log.php >> /home/USER/logs/audit-purge.log 2>&1
//
// Exit codes:
//   0 — success (zero or more rows deleted)
//   1 — failure (DB error, etc.) — cron will email the configured MAILTO
// =============================================================

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the CLI.\n");
    exit(1);
}

require_once __DIR__ . '/../../bootstrap.php';
require_once ROOT_PATH . '/services/AuditService.php';

$retentionDays = 30;

try {
    $svc     = new AuditService();
    $deleted = $svc->purgeOlderThan($retentionDays);
    fwrite(STDOUT, sprintf(
        "[%s] purge-audit-log: %d row(s) deleted (>%d days)\n",
        date('c'),
        $deleted,
        $retentionDays,
    ));
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, sprintf(
        "[%s] purge-audit-log FAILED: %s\n",
        date('c'),
        $e->getMessage(),
    ));
    exit(1);
}
