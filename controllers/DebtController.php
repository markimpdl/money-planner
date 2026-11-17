<?php
// =============================================================
// OrtoFin — DebtController (controle de dívidas)
// Dívidas a pagar e a receber, com pagamentos, comprovantes e
// extrato. Não mexe em saldo, projeções, receitas nem despesas.
// =============================================================

require_once ROOT_PATH . '/models/Debt.php';
require_once ROOT_PATH . '/models/DebtPayment.php';
require_once ROOT_PATH . '/services/DebtService.php';
require_once ROOT_PATH . '/services/EntryValidator.php';

class DebtController
{
    private const RECEIPT_MAX_BYTES = 5 * 1024 * 1024;
    private const RECEIPT_TYPES = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
    ];

    private Debt        $model;
    private DebtPayment $payments;

    public function __construct()
    {
        $this->model    = new Debt();
        $this->payments = new DebtPayment();
    }

    // ----------------------------------------------------------
    // Lista
    // ----------------------------------------------------------

    public function index(): void
    {
        $userId = auth_id();
        $filter = in_array($_GET['dir'] ?? '', Debt::DIRECTIONS, true) ? $_GET['dir'] : 'all';

        $debts  = [];
        $totals = ['payable' => [], 'receivable' => []];   // moeda => saldo em aberto
        $counts = ['payable' => 0, 'receivable' => 0, 'overdue' => 0];

        foreach ($this->model->allWithPaid($userId) as $d) {
            $s = DebtService::summarize($d, (float)$d['paid_total']);
            unset($s['schedule']);
            $open = in_array($s['status'], ['on_track', 'overdue'], true);
            if ($open) {
                $counts[$d['direction']]++;
                $totals[$d['direction']][$d['currency']] = ($totals[$d['direction']][$d['currency']] ?? 0) + $s['remaining'];
                if ($s['status'] === 'overdue') {
                    $counts['overdue']++;
                }
            }
            if ($filter === 'all' || $filter === $d['direction']) {
                $debts[] = $d + ['summary' => $s, 'is_open' => $open];
            }
        }

        $hasAny     = $counts['payable'] + $counts['receivable'] > 0 || !empty($debts);
        $activePage = 'debts';
        $pageTitle  = __t('debt.title');
        require ROOT_PATH . '/views/debts/index.php';
    }

    // ----------------------------------------------------------
    // Criar / editar
    // ----------------------------------------------------------

    public function form(?int $id = null): void
    {
        $userId = auth_id();
        $debt   = $id ? $this->findOrBack($id, $userId) : null;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $data   = $this->normalize($_POST);
            $errors = $this->validate($data);

            if (empty($errors)) {
                if ($id) {
                    $this->model->update($id, $userId, $data);
                    flash('success', __t('debt.flash.updated'));
                } else {
                    $id = $this->model->create($userId, $data);
                    flash('success', __t('debt.flash.created'));
                }
                redirect('/debts?action=show&id=' . $id);
            }
            $debt = array_merge($debt ?? [], $data);
        }

        $isEdit     = $id !== null;
        $activePage = 'debts';
        $pageTitle  = $isEdit ? __t('debt.edit') : __t('debt.new');
        require ROOT_PATH . '/views/debts/form.php';
    }

    // ----------------------------------------------------------
    // Detalhe: situação, cronograma, pagamentos
    // ----------------------------------------------------------

    public function show(int $id): void
    {
        $userId   = auth_id();
        $debt     = $this->findOrBack($id, $userId);
        $payments = $this->payments->forDebt($id, $userId);
        $summary  = DebtService::summarize($debt, array_sum(array_column($payments, 'amount')));
        $ledger   = array_reverse(DebtService::ledger($summary['total'], $payments));

        $activePage = 'debts';
        $pageTitle  = $debt['counterparty'];
        require ROOT_PATH . '/views/debts/show.php';
    }

    /** Extrato para imprimir ou salvar em PDF pelo navegador. */
    public function statement(int $id): void
    {
        $userId   = auth_id();
        $debt     = $this->findOrBack($id, $userId);
        $payments = $this->payments->forDebt($id, $userId);
        $summary  = DebtService::summarize($debt, array_sum(array_column($payments, 'amount')));
        $ledger   = DebtService::ledger($summary['total'], $payments);
        $owner    = auth();

        $activePage = 'debts';
        $pageTitle  = __t('debt.statement.title') . ' · ' . $debt['counterparty'];
        require ROOT_PATH . '/views/debts/statement.php';
    }

    // ----------------------------------------------------------
    // Pagamentos
    // ----------------------------------------------------------

    public function addPayment(int $id): void
    {
        $this->requirePost('/debts?action=show&id=' . $id);
        $userId = auth_id();
        $debt   = $this->findOrBack($id, $userId);
        $back   = '/debts?action=show&id=' . $id;

        $amount = str_replace(',', '.', trim((string)($_POST['amount'] ?? '')));
        $date   = trim((string)($_POST['paid_on'] ?? ''));
        $notes  = mb_substr(trim((string)($_POST['notes'] ?? '')), 0, 255);

        if (!is_numeric($amount) || (float)$amount <= 0 || (float)$amount > 9999999999999) {
            flash('danger', __t('debt.err.amount'));
            redirect($back);
        }
        if (!EntryValidator::isDate($date)) {
            flash('danger', __t('debt.err.date'));
            redirect($back);
        }

        $receipt = null;
        $file    = $_FILES['receipt'] ?? null;
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $receipt = $this->storeReceipt($file, $userId);
            if ($receipt === null) {
                redirect($back);
            }
        }

        $this->payments->create($userId, (int)$debt['id'], [
            'paid_on' => $date,
            'amount'  => round((float)$amount, 2),
            'notes'   => $notes,
        ] + ($receipt ?? []));

        flash('success', __t($debt['direction'] === 'payable' ? 'debt.flash.paid' : 'debt.flash.received'));
        redirect($back);
    }

    public function deletePayment(int $id): void
    {
        $this->requirePost('/debts?action=show&id=' . $id);
        $userId  = auth_id();
        $payment = $this->payments->find((int)($_POST['payment_id'] ?? 0), $userId);
        if (!$payment || (int)$payment['debt_id'] !== $id) {
            flash('danger', __t('debt.flash.not_found'));
            redirect('/debts?action=show&id=' . $id);
        }
        $this->payments->delete((int)$payment['id'], $userId);
        $this->removeReceipt($payment['receipt_path']);
        flash('success', __t('debt.flash.payment_deleted'));
        redirect('/debts?action=show&id=' . $id);
    }

    /** Entrega o comprovante só ao dono; os arquivos ficam fora do acesso direto. */
    public function receipt(int $paymentId): void
    {
        $payment = $this->payments->find($paymentId, auth_id());
        $path    = $payment && $payment['receipt_path'] ? self::receiptDir() . '/' . $payment['receipt_path'] : null;
        if (!$path || !is_file($path)) {
            http_response_code(404);
            echo e(__t('debt.flash.not_found'));
            return;
        }

        $mime   = isset(self::RECEIPT_TYPES[$payment['receipt_mime']]) ? $payment['receipt_mime'] : 'application/octet-stream';
        $name   = preg_replace('/[^\w.\- ]+/u', '_', (string)$payment['receipt_name']) ?: 'comprovante';
        $inline = ($_GET['download'] ?? '') !== '1';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=0, no-store');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode((string)$payment['receipt_name']));
        readfile($path);
    }

    // ----------------------------------------------------------
    // Encerrar / reabrir / excluir
    // ----------------------------------------------------------

    public function close(int $id, bool $closed): void
    {
        $this->requirePost('/debts?action=show&id=' . $id);
        $userId = auth_id();
        $this->findOrBack($id, $userId);
        $this->model->setClosed($id, $userId, $closed);
        flash('success', __t($closed ? 'debt.flash.closed' : 'debt.flash.reopened'));
        redirect('/debts?action=show&id=' . $id);
    }

    public function delete(int $id): void
    {
        $this->requirePost('/debts');
        $userId = auth_id();
        $this->findOrBack($id, $userId);
        $files = $this->payments->receiptPathsForDebt($id, $userId);
        $this->model->delete($id, $userId);
        foreach ($files as $f) {
            $this->removeReceipt($f);
        }
        flash('success', __t('debt.flash.deleted'));
        redirect('/debts');
    }

    // ----------------------------------------------------------
    // Internos
    // ----------------------------------------------------------

    public static function receiptDir(): string
    {
        return ROOT_PATH . '/storage/receipts';
    }

    private function findOrBack(int $id, int $userId): array
    {
        $debt = $id > 0 ? $this->model->find($id, $userId) : null;
        if (!$debt) {
            flash('danger', __t('debt.flash.not_found'));
            redirect('/debts');
        }
        return $debt;
    }

    private function requirePost(string $back): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect($back);
        }
        csrf_verify();
    }

    private function normalize(array $in): array
    {
        $num = fn($v) => str_replace(',', '.', trim((string)$v));
        return [
            'direction'      => (string)($in['direction'] ?? ''),
            'counterparty'   => trim((string)($in['counterparty'] ?? '')),
            'description'    => trim((string)($in['description'] ?? '')),
            'currency'       => strtoupper((string)($in['currency'] ?? 'BRL')),
            'principal'      => $num($in['principal'] ?? ''),
            'total_interest' => $num(($in['total_interest'] ?? '') === '' ? '0' : $in['total_interest']),
            'installments'   => trim((string)($in['installments'] ?? '1')),
            'first_due_date' => trim((string)($in['first_due_date'] ?? '')),
            'notes'          => trim((string)($in['notes'] ?? '')),
        ];
    }

    private function validate(array $d): array
    {
        $errors = [];
        if (!in_array($d['direction'], Debt::DIRECTIONS, true)) {
            $errors['direction'] = __t('debt.err.direction');
        }
        if ($d['counterparty'] === '' || mb_strlen($d['counterparty']) > 120) {
            $errors['counterparty'] = __t('debt.err.counterparty');
        }
        if (mb_strlen($d['description']) > 255) {
            $errors['description'] = __t('debt.err.description');
        }
        if (!in_array($d['currency'], Debt::CURRENCIES, true)) {
            $errors['currency'] = __t('debt.err.currency');
        }
        if (!is_numeric($d['principal']) || (float)$d['principal'] <= 0 || (float)$d['principal'] > 9999999999999) {
            $errors['principal'] = __t('debt.err.principal');
        }
        if (!is_numeric($d['total_interest']) || (float)$d['total_interest'] < 0 || (float)$d['total_interest'] > 9999999999999) {
            $errors['total_interest'] = __t('debt.err.interest');
        }
        if (!ctype_digit($d['installments']) || (int)$d['installments'] < 1 || (int)$d['installments'] > 600) {
            $errors['installments'] = __t('debt.err.installments');
        }
        if (!EntryValidator::isDate($d['first_due_date'])) {
            $errors['first_due_date'] = __t('debt.err.first_due');
        }
        if (mb_strlen($d['notes']) > 2000) {
            $errors['notes'] = __t('debt.err.notes');
        }
        return $errors;
    }

    /** @return array{receipt_path:string,receipt_mime:string,receipt_name:string}|null */
    private function storeReceipt(array $file, int $userId): ?array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            $tooBig = in_array($file['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
            flash('danger', __t($tooBig ? 'debt.err.receipt_size' : 'debt.err.receipt_upload'));
            return null;
        }
        if ($file['size'] > self::RECEIPT_MAX_BYTES) {
            flash('danger', __t('debt.err.receipt_size'));
            return null;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!isset(self::RECEIPT_TYPES[$mime])) {
            flash('danger', __t('debt.err.receipt_type'));
            return null;
        }

        $dir = self::receiptDir();
        self::ensureStorage($dir);

        $rel = $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . self::RECEIPT_TYPES[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $rel)) {
            error_log('[debts] falha ao mover comprovante para ' . $dir);
            flash('danger', __t('debt.err.receipt_upload'));
            return null;
        }

        $original = mb_substr(basename((string)$file['name']), 0, 255) ?: $rel;
        return ['receipt_path' => $rel, 'receipt_mime' => $mime, 'receipt_name' => $original];
    }

    /** Cria a pasta e bloqueia o acesso direto (o deploy pode não ter enviado o .htaccess). */
    private static function ensureStorage(string $dir): void
    {
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $guard = dirname($dir) . '/.htaccess';
        if (!is_file($guard)) {
            file_put_contents($guard, "Require all denied\n");
        }
    }

    private function removeReceipt(?string $rel): void
    {
        if (!$rel || basename($rel) !== $rel) {
            return;
        }
        $path = self::receiptDir() . '/' . $rel;
        if (is_file($path)) {
            unlink($path);
        }
    }
}
