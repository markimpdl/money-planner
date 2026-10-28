<?php
// =============================================================
// OrtoFin — Model: LlmUsage (chamadas ao OpenRouter)
// Base das métricas do painel e do limite diário de mensagens do Orto.
// =============================================================

class LlmUsage
{
    public static function record(?int $userId, string $kind, ?string $model, bool $usedFallback, bool $ok, int $latencyMs): void
    {
        try {
            db()->prepare(
                'INSERT INTO llm_usage_log (user_id, kind, model, used_fallback, ok, latency_ms, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())'
            )->execute([$userId, $kind, $model, $usedFallback ? 1 : 0, $ok ? 1 : 0, max(0, $latencyMs)]);
        } catch (Throwable $e) {
            error_log('[LlmUsage] ' . $e->getMessage());
        }
    }

    /** Uma linha por mensagem enviada ao Orto (base do limite diário). */
    public static function recordMessage(int $userId): void
    {
        self::record($userId, 'message', null, false, true, 0);
    }

    /** Mensagens do usuário hoje. */
    public function messagesToday(int $userId): int
    {
        $stmt = db()->prepare(
            "SELECT COUNT(*) FROM llm_usage_log WHERE user_id = ? AND kind = 'message' AND created_at >= CURDATE()"
        );
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    /** Métricas das últimas 24 h: chamadas, % erro, % fallback, mediana de latência. */
    public function last24h(): array
    {
        $rows = db()->query(
            "SELECT ok, used_fallback, latency_ms, created_at FROM llm_usage_log
             WHERE created_at >= NOW() - INTERVAL 1 DAY AND kind IN ('chat','extract') ORDER BY latency_ms"
        )->fetchAll();
        $n = count($rows);
        $okRows = array_values(array_filter($rows, fn($r) => (int)$r['ok'] === 1));
        return [
            'calls'      => $n,
            'error_pct'  => $n ? 100 * ($n - count($okRows)) / $n : 0.0,
            'fallback_pct' => $n ? 100 * count(array_filter($rows, fn($r) => (int)$r['used_fallback'] === 1)) / $n : 0.0,
            'p50_ms'     => $okRows ? (int)$okRows[intdiv(count($okRows), 2)]['latency_ms'] : null,
            'last_at'    => $n ? max(array_column($rows, 'created_at')) : null,
        ];
    }

    /** Mensagens de hoje, de todos os usuários. */
    public function messagesTodayAll(): int
    {
        return (int)db()->query(
            "SELECT COUNT(*) FROM llm_usage_log WHERE kind = 'message' AND created_at >= CURDATE()"
        )->fetchColumn();
    }
}
