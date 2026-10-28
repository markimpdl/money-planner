<?php
// =============================================================
// OrtoFin — Model: ServiceEvent (sinais de saúde de serviços externos)
// Gravação nunca derruba o fluxo que a chamou.
// =============================================================

class ServiceEvent
{
    public static function record(string $service, bool $ok, ?string $detail = null): void
    {
        try {
            db()->prepare('INSERT INTO service_events (service, ok, detail, created_at) VALUES (?, ?, ?, NOW())')
                ->execute([$service, $ok ? 1 : 0, $detail !== null ? mb_substr($detail, 0, 255) : null]);
        } catch (Throwable $e) {
            error_log('[ServiceEvent] ' . $e->getMessage());
        }
    }

    /** Último evento e falhas de hoje de um serviço. */
    public function summary(string $service): array
    {
        $pdo  = db();
        $last = $pdo->prepare('SELECT ok, detail, created_at FROM service_events WHERE service = ? ORDER BY id DESC LIMIT 1');
        $last->execute([$service]);
        $fails = $pdo->prepare('SELECT COUNT(*) FROM service_events WHERE service = ? AND ok = 0 AND created_at >= CURDATE()');
        $fails->execute([$service]);
        return ['last' => $last->fetch() ?: null, 'failures_today' => (int)$fails->fetchColumn()];
    }
}
