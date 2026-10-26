<?php
// =============================================================
// Money Planner v2 — Model: Income
// Schema v2: sem coluna active — excluir para remover
// =============================================================

class Income
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    // ----------------------------------------------------------
    // Consultas
    // ----------------------------------------------------------

    /**
     * Todas as receitas do usuário com nome da pessoa. Quando $year e $month são
     * informados, retorna apenas registros que incidem naquele mês — unique com
     * start_date dentro do mês, ou recurring cujo período cobre o mês.
     */
    public function all(int $userId, ?int $year = null, ?int $month = null): array
    {
        [$clause, $extra] = $this->monthClause($year, $month);
        $stmt = $this->pdo->prepare(
            'SELECT i.*, p.name AS person_name
             FROM incomes i
             LEFT JOIN people p ON p.id = i.person_id
             WHERE i.user_id = ?' . $clause . '
             ORDER BY i.start_date DESC, i.description'
        );
        $stmt->execute(array_merge([$userId], $extra));
        return $stmt->fetchAll();
    }

    /** Receitas manuais (não auto-geradas) do usuário. Mesmo filtro mês/ano de all(). */
    public function manual(int $userId, ?int $year = null, ?int $month = null): array
    {
        [$clause, $extra] = $this->monthClause($year, $month);
        $stmt = $this->pdo->prepare(
            'SELECT i.*, p.name AS person_name
             FROM incomes i
             LEFT JOIN people p ON p.id = i.person_id
             WHERE i.user_id = ? AND i.auto_generated = 0' . $clause . '
             ORDER BY i.start_date DESC, i.description'
        );
        $stmt->execute(array_merge([$userId], $extra));
        return $stmt->fetchAll();
    }

    /** Data (YYYY-MM-DD) da receita mais antiga do usuário, ou null se não houver. */
    public function firstStartDate(int $userId): ?string
    {
        $stmt = $this->pdo->prepare(
            'SELECT MIN(start_date) AS first_date
             FROM incomes
             WHERE user_id = ?'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row && $row['first_date'] ? $row['first_date'] : null;
    }

    /**
     * Cláusula SQL para filtrar lançamentos que incidem em um mês/ano.
     * Sem mês/ano retorna ['', []] (sem filtro). Com mês/ano retorna a cláusula
     * AND (...) e os bindings na ordem correta: monthStart, monthEnd, monthEnd, monthStart.
     */
    private function monthClause(?int $year, ?int $month): array
    {
        if ($year === null || $month === null) {
            return ['', []];
        }
        $ref        = new DateTime(sprintf('%04d-%02d-01', $year, $month));
        $monthStart = $ref->format('Y-m-01');
        $monthEnd   = $ref->format('Y-m-t');
        $clause = ' AND (
            (i.entry_type = \'unique\'    AND i.start_date BETWEEN ? AND ?)
         OR (i.entry_type = \'recurring\' AND i.start_date <= ? AND (i.end_date IS NULL OR i.end_date >= ?))
        )';
        return [$clause, [$monthStart, $monthEnd, $monthEnd, $monthStart]];
    }

    /** Busca receita por ID validando que pertence ao usuário. */
    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.*, p.name AS person_name
             FROM incomes i
             LEFT JOIN people p ON p.id = i.person_id
             WHERE i.id = ? AND i.user_id = ?
             LIMIT 1'
        );
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    /** Receitas ativas para cálculo de projeções. */
    public function forProjection(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.*, p.name AS person_name
             FROM incomes i
             LEFT JOIN people p ON p.id = i.person_id
             WHERE i.user_id = ?
             ORDER BY i.start_date'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Lançamentos cadastrados hoje (created_at) — lateral do Orto
     * ("registrado hoje"). Usa o relógio do banco, o mesmo do NOW() que
     * grava created_at. Mais recentes primeiro.
     */
    public function createdToday(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.*, p.name AS person_name
             FROM incomes i
             LEFT JOIN people p ON p.id = i.person_id
             WHERE i.user_id = ? AND i.created_at >= CURDATE() AND i.created_at < CURDATE() + INTERVAL 1 DAY
             ORDER BY i.created_at DESC, i.id DESC
             LIMIT 50'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Busca lançamentos manuais do usuário que batem com a descrição do
     * Consultor IA ("a despesa do mercado de 20 reais"). Filtros nulos são
     * ignorados; a data casa com lançamento único naquele dia ou com
     * recorrência vigente nele. Máx. 10 resultados.
     */
    public function search(int $userId, ?string $text, ?float $amount, ?string $date): array
    {
        $sql    = 'SELECT * FROM incomes WHERE user_id = ? AND auto_generated = 0';
        $params = [$userId];

        if ($text !== null && $text !== '') {
            $sql     .= ' AND description LIKE ?';
            $params[] = '%' . addcslashes($text, '%_\\') . '%';
        }
        if ($amount !== null) {
            $sql     .= ' AND amount = ?';
            $params[] = $amount;
        }
        if ($date !== null) {
            $sql     .= " AND (start_date = ? OR (entry_type = 'recurring' AND start_date <= ? AND (end_date IS NULL OR end_date >= ?)))";
            array_push($params, $date, $date, $date);
        }

        $stmt = $this->pdo->prepare($sql . ' ORDER BY start_date DESC, id DESC LIMIT 10');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------
    // Escrita
    // ----------------------------------------------------------

    public function create(int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO incomes
                (user_id, person_id, description, amount, currency, entry_type,
                 start_date, end_date, auto_generated, source, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $userId,
            $data['person_id'] ?: null,
            $data['description'],
            $data['amount'],
            $data['currency'],
            $data['entry_type'],
            $data['start_date'],
            $data['end_date'] ?: null,
            $data['source'] ?? 'manual',
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, int $userId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE incomes
             SET person_id   = ?,
                 description = ?,
                 amount      = ?,
                 currency    = ?,
                 entry_type  = ?,
                 start_date  = ?,
                 end_date    = ?,
                 updated_at  = NOW()
             WHERE id = ? AND user_id = ? AND auto_generated = 0'
        );
        return $stmt->execute([
            $data['person_id'] ?: null,
            $data['description'],
            $data['amount'],
            $data['currency'],
            $data['entry_type'],
            $data['start_date'],
            $data['end_date'] ?: null,
            $id,
            $userId,
        ]);
    }

    /** Exclui receita do usuário. Inclui auto_generated — chamador é responsável por confirmar com o usuário. */
    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM incomes WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$id, $userId]);
    }

    /** Vincula movimentação de reserva após criação (usado em transações de reserva). */
    public function updateReserveMovementId(int $id, int $movementId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE incomes SET reserve_movement_id = ? WHERE id = ?'
        );
        return $stmt->execute([$movementId, $id]);
    }
}
