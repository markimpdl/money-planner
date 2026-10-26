<?php
// =============================================================
// OrtoFin — Model: Payment (cobranças mensais da assinatura)
// =============================================================

class Payment
{
    /** Status do Asaas que contam como pago. */
    public const PAID = ['RECEIVED', 'CONFIRMED', 'RECEIVED_IN_CASH'];

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    public function forUser(int $userId, int $limit = 12): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, asaas_payment_id, billing_type, value, status, due_date, paid_at,
                    invoice_url, failure_reason, created_at
             FROM payments WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . max(1, $limit)
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Cobrança em aberto (pendente ou vencida) mais antiga da assinatura. */
    public function openPayment(int $userId, int $subscriptionId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM payments
             WHERE user_id = ? AND subscription_id = ? AND status IN ('PENDING','OVERDUE')
             ORDER BY due_date ASC, id ASC LIMIT 1"
        );
        $stmt->execute([$userId, $subscriptionId]);
        return $stmt->fetch() ?: null;
    }

    public function findByAsaasId(string $asaasPaymentId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM payments WHERE asaas_payment_id = ? LIMIT 1');
        $stmt->execute([$asaasPaymentId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Grava ou atualiza a cobrança a partir do objeto payment do Asaas.
     * Status pago nunca volta para pendente (webhooks podem chegar fora de ordem).
     */
    public function upsertFromAsaas(int $userId, ?int $subscriptionId, array $p, ?string $failure = null): void
    {
        $paidAt = null;
        if (in_array($p['status'] ?? '', self::PAID, true)) {
            $paidAt = ($p['clientPaymentDate'] ?? $p['paymentDate'] ?? $p['confirmedDate'] ?? null) ?: date('Y-m-d');
            $paidAt = date('Y-m-d H:i:s', strtotime($paidAt) ?: time());
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO payments
               (user_id, subscription_id, asaas_payment_id, billing_type, value, net_value, status,
                due_date, paid_at, invoice_url, failure_reason, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
             ON DUPLICATE KEY UPDATE
               status = IF(status IN ('RECEIVED','CONFIRMED','RECEIVED_IN_CASH')
                           AND VALUES(status) IN ('PENDING','OVERDUE'), status, VALUES(status)),
               net_value = COALESCE(VALUES(net_value), net_value),
               due_date = COALESCE(VALUES(due_date), due_date),
               paid_at = COALESCE(paid_at, VALUES(paid_at)),
               invoice_url = COALESCE(VALUES(invoice_url), invoice_url),
               failure_reason = COALESCE(VALUES(failure_reason), failure_reason),
               updated_at = NOW()"
        );
        $stmt->execute([
            $userId, $subscriptionId, $p['id'],
            ($p['billingType'] ?? '') === 'CREDIT_CARD' ? 'CREDIT_CARD' : 'PIX',
            (float)($p['value'] ?? 0), isset($p['netValue']) ? (float)$p['netValue'] : null,
            (string)($p['status'] ?? 'PENDING'), $p['dueDate'] ?? null, $paidAt,
            $p['invoiceUrl'] ?? null, $failure,
        ]);
    }

    public function savePixQr(int $id, ?string $image, string $payload, ?string $expiresAt): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE payments SET pix_qr_image = ?, pix_payload = ?, pix_expires_at = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$image, $payload, $expiresAt, $id]);
    }

    public function countPaid(int $subscriptionId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM payments
             WHERE subscription_id = ? AND status IN ('RECEIVED','CONFIRMED','RECEIVED_IN_CASH')"
        );
        $stmt->execute([$subscriptionId]);
        return (int)$stmt->fetchColumn();
    }

    /** Cobranças em aberto de uma assinatura encerrada (o Asaas as remove junto). */
    public function closeOpen(int $subscriptionId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE payments SET status = 'DELETED', updated_at = NOW()
             WHERE subscription_id = ? AND status IN ('PENDING','OVERDUE')"
        );
        $stmt->execute([$subscriptionId]);
    }

    /** Vencimento da última cobrança paga da assinatura (null se nenhuma). */
    public function lastPaidDue(int $subscriptionId): ?string
    {
        $stmt = $this->pdo->prepare(
            "SELECT MAX(due_date) FROM payments
             WHERE subscription_id = ? AND status IN ('RECEIVED','CONFIRMED','RECEIVED_IN_CASH')"
        );
        $stmt->execute([$subscriptionId]);
        return $stmt->fetchColumn() ?: null;
    }
}
