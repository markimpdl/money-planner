<?php
// =============================================================
// Money Planner v2 — PersonController
// =============================================================

require_once ROOT_PATH . '/models/Person.php';
require_once ROOT_PATH . '/services/AuditService.php';
require_once ROOT_PATH . '/services/ProjectionService.php';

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

        $activePage = 'people';
        $pageTitle  = __t('ppl.title');
        require ROOT_PATH . '/views/people/index.php';
    }

    public function form(?int $id = null): void
    {
        $userId = auth_id();
        $person = null;
        $errors = [];

        if ($id !== null) {
            $person = $this->model->find($id, $userId);
            if (!$person) {
                flash('danger', __t('flash.person.not_found'));
                redirect('/people.php');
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
                redirect('/people.php');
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
            redirect('/people.php');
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
        redirect('/people.php');
    }

    public function reactivate(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/people.php');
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
        redirect('/people.php');
    }

    /**
     * Exclui pessoa e TODAS as receitas/despesas vinculadas, em transação.
     * O usuário foi avisado na confirmação que essa cascata é definitiva.
     */
    public function delete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/people.php');
        }
        csrf_verify();

        $userId = auth_id();
        $person = $id > 0 ? $this->model->find($id, $userId) : null;
        if (!$person) {
            flash('danger', __t('flash.person.not_found'));
            redirect('/people.php');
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
        redirect('/people.php');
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
