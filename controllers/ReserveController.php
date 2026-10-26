<?php
// =============================================================
// Money Planner v2 — ReserveController
// Etapa 3: movimentações integradas (deposit, withdraw, pay)
// Yield: yield projection per reserve
// =============================================================

require_once ROOT_PATH . '/models/Reserve.php';
require_once ROOT_PATH . '/models/ReserveMovement.php';
require_once ROOT_PATH . '/models/Income.php';
require_once ROOT_PATH . '/models/Expense.php';
require_once ROOT_PATH . '/services/ExchangeRateService.php';
require_once ROOT_PATH . '/services/FinancialIndexService.php';
require_once ROOT_PATH . '/services/YieldService.php';
require_once ROOT_PATH . '/services/AuditService.php';

class ReserveController
{
    private Reserve              $model;
    private ReserveMovement      $movModel;
    private Income               $incomeModel;
    private Expense              $expenseModel;
    private ExchangeRateService  $rateService;
    private FinancialIndexService $indexService;
    private YieldService         $yieldService;
    private AuditService         $audit;

    public function __construct()
    {
        $this->model         = new Reserve();
        $this->movModel      = new ReserveMovement();
        $this->incomeModel   = new Income();
        $this->expenseModel  = new Expense();
        $this->rateService   = new ExchangeRateService();
        $this->indexService  = new FinancialIndexService();
        $this->yieldService  = new YieldService();
        $this->audit         = new AuditService();
    }

    // ----------------------------------------------------------
    // Listagem: cartões das reservas + movimentações da selecionada
    // ----------------------------------------------------------

    public function index(?int $selectedId = null): void
    {
        $userId   = auth_id();
        $reserves = $this->model->all($userId);
        $types    = Reserve::types();
        $rate     = $this->rateService->getOrFetch() ?: [];

        $totalAed     = 0.0;
        $emergencyAed = 0.0;
        $hasEmergency = false;
        $balancesAed  = [];
        foreach ($reserves as $r) {
            $aed = $this->rateService->toAed((float)$r['balance'], $r['currency'], $rate);
            $balancesAed[(int)$r['id']] = $aed;
            if ($r['active']) {
                $totalAed += $aed;
                if ($r['reserve_type'] === 'emergency') {
                    $emergencyAed += $aed;
                    $hasEmergency  = true;
                }
            }
        }

        // Meta da reserva de emergência: 6 meses das despesas fixas recorrentes vigentes.
        $fixedMonthlyAed = $this->fixedMonthlyAed($userId, $rate);
        $goalAed         = round($fixedMonthlyAed * 6, 2);
        $coverageMonths  = $fixedMonthlyAed > 0 ? $emergencyAed / $fixedMonthlyAed : null;

        $activeReserves   = array_values(array_filter($reserves, fn($r) => (bool)$r['active']));
        $inactiveReserves = array_values(array_filter($reserves, fn($r) => !$r['active']));

        $selected = null;
        if ($selectedId !== null) {
            foreach ($reserves as $r) {
                if ((int)$r['id'] === $selectedId) {
                    $selected = $r;
                    break;
                }
            }
        }
        $selected ??= $activeReserves[0] ?? ($reserves[0] ?? null);

        $movements = $selected ? $this->movModel->allByReserve((int)$selected['id'], $userId) : [];
        $movTypes  = ReserveMovement::types();
        $yieldData = $selected ? $this->yieldService->calculate($selected, $movements) : null;

        $activePage = 'reserves';
        $pageTitle  = $selected && $selectedId !== null
            ? __t('movement.title', ['name' => $selected['name']])
            : __t('reserve.title');
        require ROOT_PATH . '/views/reserves/index.php';
    }

    // ----------------------------------------------------------
    // Formulário criar / editar
    // ----------------------------------------------------------

    public function form(?int $id = null): void
    {
        $userId  = auth_id();
        $reserve = null;
        $errors  = [];
        $types   = Reserve::types();
        $isEdit  = $id !== null;
        $indexes = $this->indexService->getLatest();

        if ($isEdit) {
            $reserve = $this->model->find($id, $userId);
            if (!$reserve) {
                flash('danger', __t('flash.reserve.not_found'));
                redirect('/reserves.php');
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $data   = $this->extractFormPost($isEdit);
            $errors = $this->validateForm($data, $isEdit);

            if (empty($errors)) {
                if ($isEdit) {
                    $before = $reserve;
                    $this->model->update($id, $userId, $data);
                    $after  = $this->model->find($id, $userId);
                    $auditId = $this->audit->record(
                        $userId, 'reserve', AuditService::ACTION_UPDATE,
                        $id, $this->entityLabel($after ?? $data),
                        $before, $after,
                    );
                    flash('success', __t('flash.reserve.updated'), $auditId ?: null);
                } else {
                    $newId = $this->model->create($userId, $data);
                    $after = $this->model->find($newId, $userId);
                    $auditId = $this->audit->record(
                        $userId, 'reserve', AuditService::ACTION_CREATE,
                        $newId, $this->entityLabel($after ?? $data),
                        null, $after,
                    );
                    flash('success', __t('flash.reserve.created'), $auditId ?: null);
                    ga_queue_event('add_reserve_completed');
                }
                redirect('/reserves.php');
            }

            $reserve = array_merge($reserve ?? [], $data);
        }

        $activePage = 'reserves';
        $pageTitle  = $isEdit ? __t('reserve.edit') : __t('reserve.new');
        require ROOT_PATH . '/views/reserves/form.php';
    }

    // ----------------------------------------------------------
    // Página de movimentações da reserva
    // ----------------------------------------------------------

    public function movements(int $id): void
    {
        if (!$this->model->find($id, auth_id())) {
            flash('danger', __t('flash.reserve.not_found'));
            redirect('/reserves.php');
        }
        $this->index($id);
    }

    // ----------------------------------------------------------
    // Depósito (extra: sem despesa / from_balance: cria despesa auto_generated)
    // ----------------------------------------------------------

    public function deposit(int $id): void
    {
        $this->requirePost();
        csrf_verify();

        $userId  = auth_id();
        $reserve = $this->model->find($id, $userId);
        if (!$reserve || !$reserve['active']) {
            flash('danger', __t('flash.reserve.inactive'));
            redirect('/reserves.php');
        }

        $amount        = (float)($_POST['amount'] ?? 0);
        $movementDate  = trim($_POST['movement_date'] ?? date('Y-m-d'));
        $notes         = trim($_POST['notes'] ?? '');
        $depositSource = trim($_POST['deposit_source'] ?? 'extra');

        if ($amount <= 0) {
            flash('danger', __t('flash.movement.amount_zero'));
            redirect('/reserves.php?action=movements&id=' . $id);
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();

            $expenseId = null;
            if ($depositSource === 'from_balance') {
                $expenseId = $this->expenseModel->create($userId, [
                    'person_id'           => null,
                    'description'         => __t('movement.deposit.transfer_desc', ['name' => $reserve['name']]),
                    'amount'              => $amount,
                    'currency'            => $reserve['currency'],
                    'category'            => 'other',
                    'entry_type'          => 'unique',
                    'expense_nature'      => 'variable',
                    'recurrence_interval' => null,
                    'recurrence_unit'     => null,
                    'start_date'          => $movementDate,
                    'end_date'            => null,
                ]);
                db()->prepare('UPDATE expenses SET auto_generated = 1 WHERE id = ?')->execute([$expenseId]);
            }

            $movId = $this->movModel->create(
                $id, $userId, 'deposit', $amount, 0,
                $movementDate, $notes ?: null, null, $expenseId
            );

            if ($expenseId) {
                $this->expenseModel->updateReserveMovementId($expenseId, $movId);
            }

            $newBalance = (float)$reserve['balance'] + $amount;
            $this->model->updateBalance($id, $userId, $newBalance);

            $pdo->commit();
            flash('success', __t('flash.movement.deposit_ok'));
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('danger', __t('flash.movement.error'));
        }

        redirect('/reserves.php?action=movements&id=' . $id);
    }

    // ----------------------------------------------------------
    // Retirada para saldo (cria receita auto_generated)
    // ----------------------------------------------------------

    public function withdrawToBalance(int $id): void
    {
        $this->requirePost();
        csrf_verify();

        $userId  = auth_id();
        $reserve = $this->model->find($id, $userId);
        if (!$reserve || !$reserve['active']) {
            flash('danger', __t('flash.reserve.inactive'));
            redirect('/reserves.php');
        }

        $amount       = (float)($_POST['amount'] ?? 0);
        $movementDate = trim($_POST['movement_date'] ?? date('Y-m-d'));
        $notes        = trim($_POST['notes'] ?? '');

        if ($amount <= 0) {
            flash('danger', __t('flash.movement.amount_zero'));
            redirect('/reserves.php?action=movements&id=' . $id);
        }

        if ($amount > (float)$reserve['balance']) {
            flash('danger', __t('flash.movement.insufficient'));
            redirect('/reserves.php?action=movements&id=' . $id);
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();

            $incomeId = $this->incomeModel->create($userId, [
                'person_id'   => null,
                'description' => __t('movement.withdraw.description', ['name' => $reserve['name']]),
                'amount'      => $amount,
                'currency'    => $reserve['currency'],
                'entry_type'  => 'unique',
                'start_date'  => $movementDate,
                'end_date'    => null,
            ]);
            db()->prepare('UPDATE incomes SET auto_generated = 1 WHERE id = ?')->execute([$incomeId]);

            $movId = $this->movModel->create(
                $id, $userId, 'withdraw_to_balance', $amount, 0,
                $movementDate, $notes ?: null, $incomeId, null
            );

            $this->incomeModel->updateReserveMovementId($incomeId, $movId);

            $newBalance = (float)$reserve['balance'] - $amount;
            $this->model->updateBalance($id, $userId, $newBalance);

            $pdo->commit();
            flash('success', __t('flash.movement.withdraw_ok'));
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('danger', __t('flash.movement.error'));
        }

        redirect('/reserves.php?action=movements&id=' . $id);
    }

    // ----------------------------------------------------------
    // Pagamento com reserva (cria apenas despesa auto_generated, sem receita)
    // ----------------------------------------------------------

    public function payWithReserve(int $id): void
    {
        $this->requirePost();
        csrf_verify();

        $userId  = auth_id();
        $reserve = $this->model->find($id, $userId);
        if (!$reserve || !$reserve['active']) {
            flash('danger', __t('flash.reserve.inactive'));
            redirect('/reserves.php');
        }

        $amount       = (float)($_POST['amount'] ?? 0);
        $description  = trim($_POST['description'] ?? '');
        $movementDate = trim($_POST['movement_date'] ?? date('Y-m-d'));
        $notes        = trim($_POST['notes'] ?? '');

        if ($amount <= 0) {
            flash('danger', __t('flash.movement.amount_zero'));
            redirect('/reserves.php?action=movements&id=' . $id);
        }

        if ($amount > (float)$reserve['balance']) {
            flash('danger', __t('flash.movement.insufficient'));
            redirect('/reserves.php?action=movements&id=' . $id);
        }

        if (empty($description)) {
            flash('danger', __t('flash.movement.desc_req'));
            redirect('/reserves.php?action=movements&id=' . $id);
        }

        if (mb_strlen($description) > 255) {
            flash('danger', __t('err.movement.desc_max'));
            redirect('/reserves.php?action=movements&id=' . $id);
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();

            $expenseId = $this->expenseModel->create($userId, [
                'person_id'           => null,
                'description'         => $description,
                'amount'              => $amount,
                'currency'            => $reserve['currency'],
                'category'            => 'other',
                'entry_type'          => 'unique',
                'expense_nature'      => 'variable',
                'recurrence_interval' => null,
                'recurrence_unit'     => null,
                'start_date'          => $movementDate,
                'end_date'            => null,
            ]);
            db()->prepare('UPDATE expenses SET auto_generated = 1 WHERE id = ?')->execute([$expenseId]);

            $movId = $this->movModel->create(
                $id, $userId, 'pay_with_reserve', $amount, 0,
                $movementDate, $notes ?: null, null, $expenseId
            );

            $this->expenseModel->updateReserveMovementId($expenseId, $movId);

            $newBalance = (float)$reserve['balance'] - $amount;
            $this->model->updateBalance($id, $userId, $newBalance);

            $pdo->commit();
            flash('success', __t('flash.movement.pay_ok'));
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('danger', __t('flash.movement.error'));
        }

        redirect('/reserves.php?action=movements&id=' . $id);
    }

    // ----------------------------------------------------------
    // Cancelar movimentação: estorna o saldo da reserva e remove o
    // lançamento (receita/despesa) vinculado, se houver.
    //   deposit             → saldo -= amount, apaga despesa vinculada
    //   withdraw_to_balance → saldo += amount, apaga receita vinculada
    //   pay_with_reserve    → saldo += amount, apaga despesa vinculada
    // ----------------------------------------------------------

    public function cancelMovement(int $id): void
    {
        $this->requirePost();
        csrf_verify();

        $userId      = auth_id();
        $movementId  = (int)($_POST['movement_id'] ?? 0);
        $movement    = $movementId > 0 ? $this->movModel->find($movementId, $userId) : null;

        // A movimentação precisa existir e pertencer à reserva informada.
        if (!$movement || (int)$movement['reserve_id'] !== $id) {
            flash('danger', __t('flash.movement.not_found'));
            redirect('/reserves.php?action=movements&id=' . $id);
        }

        $reserve = $this->model->find($id, $userId);
        if (!$reserve) {
            flash('danger', __t('flash.reserve.not_found'));
            redirect('/reserves.php');
        }

        $amount  = (float)$movement['amount'];
        $balance = (float)$reserve['balance'];

        // Depósito somou ao saldo → cancelar subtrai. Retirada e pagamento
        // subtraíram → cancelar devolve.
        if ($movement['type'] === 'deposit') {
            $newBalance = $balance - $amount;
            if ($newBalance < 0) {
                flash('danger', __t('flash.movement.cancel_negative'));
                redirect('/reserves.php?action=movements&id=' . $id);
            }
        } else {
            $newBalance = $balance + $amount;
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();

            if (!empty($movement['income_id'])) {
                $this->incomeModel->delete((int)$movement['income_id'], $userId);
            }
            if (!empty($movement['expense_id'])) {
                $this->expenseModel->delete((int)$movement['expense_id'], $userId);
            }

            $this->movModel->delete($movementId, $userId);
            $this->model->updateBalance($id, $userId, $newBalance);

            $pdo->commit();
            flash('success', __t('flash.movement.cancel_ok'));
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('danger', __t('flash.movement.error'));
        }

        redirect('/reserves.php?action=movements&id=' . $id);
    }

    // ----------------------------------------------------------
    // Inativar / Reativar
    // ----------------------------------------------------------

    public function deactivate(int $id): void
    {
        $this->requirePost();
        csrf_verify();

        $userId  = auth_id();
        $reserve = $id > 0 ? $this->model->find($id, $userId) : null;
        if ($reserve) {
            $this->model->deactivate($id, $userId);
            $after = $this->model->find($id, $userId);
            $auditId = $this->audit->record(
                $userId, 'reserve', AuditService::ACTION_UPDATE,
                $id, $this->entityLabel($reserve),
                $reserve, $after,
            );
            flash('success', __t('flash.reserve.deactivated'), $auditId ?: null);
        }
        redirect('/reserves.php');
    }

    public function reactivate(int $id): void
    {
        $this->requirePost();
        csrf_verify();

        $userId  = auth_id();
        $reserve = $id > 0 ? $this->model->find($id, $userId) : null;
        if ($reserve) {
            $this->model->reactivate($id, $userId);
            $after = $this->model->find($id, $userId);
            $auditId = $this->audit->record(
                $userId, 'reserve', AuditService::ACTION_UPDATE,
                $id, $this->entityLabel($reserve),
                $reserve, $after,
            );
            flash('success', __t('flash.reserve.reactivated'), $auditId ?: null);
        }
        redirect('/reserves.php');
    }

    // ----------------------------------------------------------
    // Exclusão definitiva: apaga reserva + movimentações (cascade) +
    // lançamentos auto_generated vinculados
    // ----------------------------------------------------------

    public function delete(int $id): void
    {
        $this->requirePost();
        csrf_verify();

        $userId  = auth_id();
        $reserve = $id > 0 ? $this->model->find($id, $userId) : null;
        if (!$reserve) {
            flash('danger', __t('flash.reserve.not_found'));
            redirect('/reserves.php');
        }

        $movements = $this->movModel->allByReserve($id, $userId);
        $incomeIds  = [];
        $expenseIds = [];
        foreach ($movements as $mov) {
            if (!empty($mov['income_id']))  { $incomeIds[]  = (int)$mov['income_id']; }
            if (!empty($mov['expense_id'])) { $expenseIds[] = (int)$mov['expense_id']; }
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();

            foreach ($incomeIds as $incId) {
                $this->incomeModel->delete($incId, $userId);
            }
            foreach ($expenseIds as $expId) {
                $this->expenseModel->delete($expId, $userId);
            }

            $this->model->delete($id, $userId);

            $pdo->commit();

            $cascadedCount = count($incomeIds) + count($expenseIds) + count($movements);
            $auditId = $this->audit->record(
                $userId, 'reserve', AuditService::ACTION_DELETE,
                $id, $this->entityLabel($reserve, $cascadedCount),
                $reserve, null,
            );
            flash('success', __t('flash.reserve.deleted'), $auditId ?: null);
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('danger', __t('flash.reserve.delete_error'));
        }

        redirect('/reserves.php');
    }

    // ----------------------------------------------------------
    // Helpers privados
    // ----------------------------------------------------------

    /**
     * Total mensal (em AED) das despesas fixas recorrentes vigentes hoje.
     * Recorrência a cada N meses vira valor/N; semanal vira valor × 52/12/N.
     */
    private function fixedMonthlyAed(int $userId, array $rate): float
    {
        $today      = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $total      = 0.0;
        foreach ($this->expenseModel->forProjection($userId) as $exp) {
            if (($exp['expense_nature'] ?? '') !== 'fixed' || $exp['entry_type'] !== 'recurring') {
                continue;
            }
            if ($exp['start_date'] > $today || (!empty($exp['end_date']) && $exp['end_date'] < $monthStart)) {
                continue;
            }
            $interval = max(1, (int)($exp['recurrence_interval'] ?? 1));
            $monthly  = ($exp['recurrence_unit'] ?? 'month') === 'week'
                ? (float)$exp['amount'] * 52 / 12 / $interval
                : (float)$exp['amount'] / $interval;
            $total += $this->rateService->toAed($monthly, $exp['currency'], $rate);
        }
        return round($total, 2);
    }

    private function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/reserves.php');
        }
    }

    private function extractFormPost(bool $isEdit): array
    {
        $yieldEnabled = isset($_POST['yield_enabled']) && $_POST['yield_enabled'] === '1';

        $data = [
            'name'             => trim($_POST['name']         ?? ''),
            'reserve_type'     => $_POST['reserve_type']      ?? 'other',
            'currency'         => $_POST['currency']          ?? 'AED',
            'from_balance'     => isset($_POST['from_balance']) && $_POST['from_balance'] === '1',
            'yield_enabled'    => $yieldEnabled,
            'yield_type'       => $yieldEnabled ? (trim($_POST['yield_type']       ?? '')) : '',
            'yield_rate_value' => $yieldEnabled ? (trim($_POST['yield_rate_value'] ?? '')) : '',
            'yield_frequency'  => $yieldEnabled ? (trim($_POST['yield_frequency']  ?? '')) : '',
            'yield_mode'       => 'compound',
            'yield_start_date' => $yieldEnabled ? (trim($_POST['yield_start_date'] ?? '')) : '',
        ];

        if (!$isEdit) {
            $data['balance'] = $_POST['balance'] ?? '';
        }

        return $data;
    }

    private function validateForm(array $data, bool $isEdit): array
    {
        $errors = [];

        if (empty($data['name'])) {
            $errors[] = __t('err.reserve.name_required');
        } elseif (mb_strlen($data['name']) > 100) {
            $errors[] = __t('err.reserve.name_max');
        }

        if (!array_key_exists($data['reserve_type'], Reserve::types())) {
            $errors[] = __t('err.reserve.type_invalid');
        }

        if (!in_array($data['currency'], ['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'], true)) {
            $errors[] = __t('err.reserve.currency_invalid');
        }

        if (!$isEdit) {
            if (!is_numeric($data['balance']) || (float)$data['balance'] < 0) {
                $errors[] = __t('err.reserve.balance_invalid');
            }
        }

        // Yield validation — only when enabled
        if ($data['yield_enabled']) {
            $validTypes = ['fixed', 'cdi', 'selic', 'ipca_plus'];
            if (!in_array($data['yield_type'], $validTypes, true)) {
                $errors[] = __t('err.yield.type_invalid');
            }

            if ($data['yield_rate_value'] === '' || !is_numeric($data['yield_rate_value']) || (float)$data['yield_rate_value'] <= 0) {
                $errors[] = __t('err.yield.rate_invalid');
            }

            if ($data['yield_type'] === 'fixed' && !in_array($data['yield_frequency'], ['monthly', 'annual'], true)) {
                $errors[] = __t('err.yield.frequency_invalid');
            }

            if (!empty($data['yield_start_date']) && !strtotime($data['yield_start_date'])) {
                $errors[] = __t('err.yield.start_date_invalid');
            }
        }

        return $errors;
    }

    private function entityLabel(array $row, int $cascadedCount = 0): string
    {
        $name     = (string)($row['name'] ?? '');
        $balance  = number_format((float)($row['balance'] ?? 0), 2, ',', '.');
        $currency = (string)($row['currency'] ?? '');
        $label    = trim("{$name} — {$balance} {$currency}");
        if ($cascadedCount > 0) {
            $label .= " (+{$cascadedCount} cascata)";
        }
        return mb_substr($label, 0, 255);
    }
}
