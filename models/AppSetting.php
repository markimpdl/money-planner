<?php
// =============================================================
// OrtoFin — Model: AppSetting (configurações do painel administrativo)
// Chave ausente = vale o valor do .env / padrão do código.
// =============================================================

class AppSetting
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    /** Todas as configurações como [chave => valor]. */
    public function all(): array
    {
        $rows = $this->pdo->query('SELECT setting_key, setting_value FROM app_settings')->fetchAll();
        return array_column($rows, 'setting_value', 'setting_key');
    }

    public function set(string $key, string $value, ?int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO app_settings (setting_key, setting_value, updated_by, updated_at)
             VALUES (?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value),
                                     updated_by = VALUES(updated_by), updated_at = NOW()'
        );
        $stmt->execute([$key, $value, $userId]);
    }

    public function lastUpdate(string $prefix): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.updated_at, u.name FROM app_settings s LEFT JOIN users u ON u.id = s.updated_by
             WHERE s.setting_key LIKE ? ORDER BY s.updated_at DESC LIMIT 1'
        );
        $stmt->execute([$prefix . '%']);
        return $stmt->fetch() ?: null;
    }
}
