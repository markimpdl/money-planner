<?php
// =============================================================
// Money Planner v2 — UndoController
// Receives POST /undo.php with a CSRF token + audit_id and reverts
// the recorded action when both validations pass:
//   1. The audit row belongs to the user
//   2. It was created within the last 10 seconds
//
// On any failure (expired window, unsupported module, runtime error)
// a generic flash message tells the user the undo did not happen.
// =============================================================

require_once ROOT_PATH . '/services/AuditService.php';
require_once ROOT_PATH . '/services/UndoService.php';

class UndoController
{
    private AuditService $audit;
    private UndoService  $undo;

    public function __construct()
    {
        $this->audit = new AuditService();
        $this->undo  = new UndoService();
    }

    public function handle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/dashboard.php');
        }
        csrf_verify();

        $userId  = auth_id();
        $auditId = (int)($_POST['audit_id'] ?? 0);
        $referer = $this->safeReferer();

        if ($auditId <= 0) {
            flash('danger', __t('undo.expired'));
            redirect($referer);
        }

        $audit = $this->audit->findRecent($userId, $auditId, 10);
        if (!$audit) {
            flash('danger', __t('undo.expired'));
            redirect($referer);
        }

        $result = $this->undo->revert($audit, $userId);
        switch ($result) {
            case UndoService::RESULT_OK:
                flash('success', __t('undo.success'));
                break;
            case UndoService::RESULT_UNSUPPORTED:
                flash('warning', __t('undo.unsupported'));
                break;
            case UndoService::RESULT_FAILED:
            default:
                flash('danger', __t('undo.failed'));
                break;
        }
        redirect($referer);
    }

    /**
     * Returns a same-host relative path from the Referer header, or
     * '/dashboard.php' as a safe fallback. Prevents open-redirect
     * vectors on the post-undo redirect.
     */
    private function safeReferer(): string
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        if ($ref === '') {
            return '/dashboard.php';
        }
        $parts = parse_url($ref);
        $host  = $parts['host'] ?? '';
        $path  = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';

        $appHost = parse_url(APP_URL, PHP_URL_HOST) ?? '';
        if ($host !== '' && $appHost !== '' && $host !== $appHost) {
            return '/dashboard.php';
        }
        return $path . $query;
    }
}
