<?php
// =============================================================
// Money Planner v2 — PersonController
// =============================================================

require_once ROOT_PATH . '/models/Person.php';
require_once ROOT_PATH . '/services/AuditService.php';
require_once ROOT_PATH . '/services/ProjectionService.php';
require_once ROOT_PATH . '/services/StatementService.php';
require_once ROOT_PATH . '/controllers/StatementController.php';

class PersonController
{
    private Person       $model;
    private AuditService $audit;

    public function __construct()
    {
        $this->model = new Person();
        $this->audit = new AuditService();
    }

    public function index(): void
    {
        $userId = auth_id();
        $all    = $this->model->all($userId);

        // Resumo do mês corrente por pessoa (mesma regra de ocorrência do painel).
        $year       = (int)date('Y');
        $month      = (int)date('n');
        $projection = new ProjectionService();
        $incomeBy   = $projection->incomeByPersonForMonth($userId, $year, $month);
        $expenseBy  = $projection->expenseByPersonForMonth($userId, $year, $month);
        $countBy    = $projection->entryCountByPersonForMonth($userId, $year, $month);
        $totalsBy   = $this->model->entryCounts($userId);

        $people   = [];
        $inactive = [];
        foreach ($all as $p) {
            $pid  = (int)$p['id'];
            $name = (string)$p['name'];
            $p['month_in']    = (float)($incomeBy[$name] ?? 0);
            $p['month_out']   = (float)($expenseBy[$name] ?? 0);
            $p['month_count'] = (int)($countBy[$pid] ?? 0);
            $p['total_count'] = (int)($totalsBy[$pid] ?? 0);
            if ($p['active']) {
                $people[] = $p;
            } else {
                $inactive[] = $p;
            }
        }
        $monthLabel = __t('month.long.' . $month);
        $canAdd     = can_use('family_members');
        $canReport  = can_use('member_reports');

        $activePage = 'people';
        $pageTitle  = __t('ppl.title');
        require ROOT_PATH . '/views/people/index.php';
    }

    public function form(?int $id = null): void
    {
        // Cadastrar membros da família é Premium; editar os que já existem, não.
        if ($id === null) {
            require_feature('family_members');
        }
        $userId = auth_id();
        $person = null;
        $errors = [];

        if ($id !== null) {
            $person = $this->model->find($id, $userId);
            if (!$person) {
                flash('danger', __t('flash.person.not_found'));
                redirect('/people');
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $data   = ['name' => trim($_POST['name'] ?? '')];
            $errors = $this->validate($data);

            if (empty($errors)) {
                if ($id !== null) {
                    $before = $person;
                    $this->model->update($id, $userId, $data);
                    $after  = $this->model->find($id, $userId);
                    $auditId = $this->audit->record(
                        $userId, 'person', AuditService::ACTION_UPDATE,
                        $id, $this->entityLabel($after ?? $data),
                        $before, $after,
                    );
                    flash('success', __t('flash.person.updated'), $auditId ?: null);
                } else {
                    $newId = $this->model->create($userId, $data);
                    $after = $this->model->find($newId, $userId);
                    $auditId = $this->audit->record(
                        $userId, 'person', AuditService::ACTION_CREATE,
                        $newId, $this->entityLabel($after ?? $data),
                        null, $after,
                    );
                    flash('success', __t('flash.person.created'), $auditId ?: null);
                }
                redirect('/people');
            }

            $person = array_merge($person ?? [], $data);
        }

        $activePage = 'people';
        $pageTitle  = $id ? __t('ppl.edit') : __t('ppl.new');
        require ROOT_PATH . '/views/people/form.php';
    }

    public function deactivate(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/people');
        }
        csrf_verify();

        $userId = auth_id();
        $person = $id > 0 ? $this->model->find($id, $userId) : null;
        if ($person) {
            $this->model->deactivate($id, $userId);
            $after = $this->model->find($id, $userId);
            $auditId = $this->audit->record(
                $userId, 'person', AuditService::ACTION_UPDATE,
                $id, $this->entityLabel($person),
                $person, $after,
            );
            flash('success', __t('flash.person.deactivated'), $auditId ?: null);
        }
        redirect('/people');
    }

    public function reactivate(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/people');
        }
        csrf_verify();

        $userId = auth_id();
        $person = $id > 0 ? $this->model->find($id, $userId) : null;
        if ($person) {
            $this->model->reactivate($id, $userId);
            $after = $this->model->find($id, $userId);
            $auditId = $this->audit->record(
                $userId, 'person', AuditService::ACTION_UPDATE,
                $id, $this->entityLabel($person),
                $person, $after,
            );
            flash('success', __t('flash.person.reactivated'), $auditId ?: null);
        }
        redirect('/people');
    }

    /**
     * Exclui pessoa e TODAS as receitas/despesas vinculadas, em transação.
     * O usuário foi avisado na confirmação que essa cascata é definitiva.
     */
    public function delete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/people');
        }
        csrf_verify();

        $userId = auth_id();
        $person = $id > 0 ? $this->model->find($id, $userId) : null;
        if (!$person) {
            flash('danger', __t('flash.person.not_found'));
            redirect('/people');
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('DELETE FROM incomes  WHERE person_id = ? AND user_id = ?');
            $stmt->execute([$id, $userId]);
            $cascadedIncomes = $stmt->rowCount();

            $stmt = $pdo->prepare('DELETE FROM expenses WHERE person_id = ? AND user_id = ?');
            $stmt->execute([$id, $userId]);
            $cascadedExpenses = $stmt->rowCount();

            $this->model->delete($id, $userId);

            $pdo->commit();

            $cascadedTotal = $cascadedIncomes + $cascadedExpenses;
            $auditId = $this->audit->record(
                $userId, 'person', AuditService::ACTION_DELETE,
                $id, $this->entityLabel($person, $cascadedTotal),
                $person, null,
            );
            flash('success', __t('flash.person.deleted'), $auditId ?: null);
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('danger', __t('flash.person.delete_error'));
        }
        redirect('/people');
    }

    // ----------------------------------------------------------
    // Relatório por membro (Premium: member_reports)
    // ----------------------------------------------------------

    public function report(int $id): void
    {
        require_feature('member_reports');
        $userId = auth_id();
        $person = $id > 0 ? $this->model->find($id, $userId) : null;
        if (!$person) {
            flash('danger', __t('flash.person.not_found'));
            redirect('/people');
        }

        $now   = new DateTime();
        $year  = (int)($_GET['year'] ?? $now->format('Y'));
        $month = (int)($_GET['month'] ?? $now->format('n'));
        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            $year  = (int)$now->format('Y');
            $month = (int)$now->format('n');
        }

        $canExport = can_use('statement_pdf');
        $printMode = ($_GET['print'] ?? '') === '1';
        $csvMode   = ($_GET['format'] ?? '') === 'csv';
        if (($printMode || $csvMode) && !$canExport) {
            flash('warning', __t('feature.upgrade_required'));
            redirect('/plans');
        }

        $service  = new StatementService();
        $currency = $_SESSION['display_currency'] ?? 'AED';
        $mine     = fn(array $st): array => array_values(array_filter($st['movements'], fn($m) => (int)($m['person_id'] ?? 0) === $id));

        $statement = $service->getStatement($userId, $year, $month, $currency);
        $movements = $mine($statement);

        if ($csvMode) {
            // Saldo corrido só dos lançamentos da pessoa, começando do zero.
            $run = 0.0;
            foreach ($movements as &$m) {
                $run += $m['direction'] === 'in' ? $m['amount_display'] : -$m['amount_display'];
                $m['running_balance_display'] = round($run, 2);
            }
            unset($m);
            $statement['movements'] = $movements;
            $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $person['name']) ?: 'pessoa')), '-');
            StatementController::sendCsv($statement, $year, $month, '-' . $slug, false);
        }

        $totalIn  = 0.0;
        $totalOut = 0.0;
        $byCat    = [];
        foreach ($movements as $m) {
            if ($m['direction'] === 'in') {
                $totalIn += $m['amount_display'];
            } else {
                $totalOut += $m['amount_display'];
                $cat = $m['category'] ?: 'uncategorized';
                $byCat[$cat] = ($byCat[$cat] ?? 0) + $m['amount_display'];
            }
        }
        arsort($byCat);

        // Últimos 6 meses (o selecionado e os 5 anteriores).
        $history = [];
        $ref = new DateTime(sprintf('%04d-%02d-01', $year, $month));
        for ($i = 5; $i >= 0; $i--) {
            $d  = (clone $ref)->modify("-{$i} month");
            $ms = $i === 0 ? $movements : $mine($service->getStatement($userId, (int)$d->format('Y'), (int)$d->format('n'), $currency));
            $in = 0.0;
            $out = 0.0;
            foreach ($ms as $m) {
                $m['direction'] === 'in' ? $in += $m['amount_display'] : $out += $m['amount_display'];
            }
            $history[] = ['label' => __t('month.short.' . (int)$d->format('n')) . '/' . $d->format('y'), 'in' => round($in, 2), 'out' => round($out, 2)];
        }

        $prev     = (clone $ref)->modify('-1 month');
        $next     = (clone $ref)->modify('+1 month');
        $isCurrent = $ref->format('Y-m') === $now->format('Y-m');
        $base     = APP_URL . '/people?action=report&id=' . $id;
        $prevUrl  = $base . '&year=' . $prev->format('Y') . '&month=' . (int)$prev->format('n');
        $nextUrl  = $isCurrent ? null : $base . '&year=' . $next->format('Y') . '&month=' . (int)$next->format('n');
        $csvUrl   = $base . "&year={$year}&month={$month}&format=csv";
        $printUrl = $base . "&year={$year}&month={$month}&print=1";
        $monthName = __t('month.long.' . $month);

        $activePage = 'people';
        $pageTitle  = __t('ppl.report_title', ['name' => $person['name']]);
        $pageCss    = ['people'];
        require ROOT_PATH . '/views/people/report.php';
    }

    private function validate(array $data): array
    {
        $errors = [];
        if (empty($data['name'])) {
            $errors[] = __t('err.person.name_required');
        } elseif (mb_strlen($data['name']) > 100) {
            $errors[] = __t('err.person.name_max');
        }
        return $errors;
    }

    private function entityLabel(array $row, int $cascadedCount = 0): string
    {
        $name = (string)($row['name'] ?? '');
        if ($cascadedCount > 0) {
            $name .= " (+{$cascadedCount} cascata)";
        }
        return mb_substr($name, 0, 255);
    }
}
