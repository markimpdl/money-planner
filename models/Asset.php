<?php
// =============================================================
// Money Planner v2 — Model: Asset (Patrimônio)
// Tipos: imovel | automovel | outro
// =============================================================

class Asset
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    // ----------------------------------------------------------
    // Tipos de patrimônio
    // ----------------------------------------------------------

    public static function types(): array
    {
        return [
            'imovel'    => 'asset.type.imovel',
            'automovel' => 'asset.type.automovel',
            'outro'     => 'asset.type.outro',
        ];
    }

    // ----------------------------------------------------------
    // Consultas
    // ----------------------------------------------------------

    public function all(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM assets WHERE user_id = ? ORDER BY name'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function active(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM assets WHERE user_id = ? AND active = 1 ORDER BY name'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM assets WHERE id = ? AND user_id = ? LIMIT 1'
        );
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    public function totalByCurrency(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT currency, SUM(value) AS total
             FROM assets WHERE user_id = ? AND active = 1 GROUP BY currency'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Busca patrimônio do usuário pelo nome (e valor, se informado). Máx. 10 resultados. */
    public function search(int $userId, ?string $text, ?float $value): array
    {
        $sql    = 'SELECT * FROM assets WHERE user_id = ?';
        $params = [$userId];

        if ($text !== null && $text !== '') {
            $sql     .= ' AND name LIKE ?';
            $params[] = '%' . addcslashes($text, '%_\\') . '%';
        }
        if ($value !== null) {
            $sql     .= ' AND value = ?';
            $params[] = $value;
        }

        $stmt = $this->pdo->prepare($sql . ' ORDER BY name LIMIT 10');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------
    // Escrita
    // ----------------------------------------------------------

    public function create(int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO assets
                (user_id, name, asset_type, value, currency, description,
                 active, source, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, 1, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $userId,
            $data['name'],
            $data['asset_type'],
            $data['value'],
            $data['currency'],
            $data['description'] ?: null,
            $data['source'] ?? 'manual',
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, int $userId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE assets
             SET name        = ?,
                 asset_type  = ?,
                 value       = ?,
                 currency    = ?,
                 description = ?,
                 updated_at  = NOW()
             WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([
            $data['name'],
            $data['asset_type'],
            $data['value'],
            $data['currency'],
            $data['description'] ?: null,
            $id,
            $userId,
        ]);
    }

    public function deactivate(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE assets SET active = 0, updated_at = NOW()
             WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$id, $userId]);
    }

    public function reactivate(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE assets SET active = 1, updated_at = NOW()
             WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$id, $userId]);
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM assets WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$id, $userId]);
    }
}
