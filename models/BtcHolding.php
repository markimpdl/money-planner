<?php
// =============================================================
// Money Planner v2 — Model: BtcHolding (multi-crypto)
// Supports BTC, ETH, USDT, BNB, SOL, XRP, ADA, DOGE.
// crypto_symbol column added via migration 006.
// Existing rows default to 'BTC' — no data loss.
// =============================================================

class BtcHolding
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    // ----------------------------------------------------------
    // Configuration — single source of truth for supported cryptos
    // ----------------------------------------------------------

    /**
     * Returns the list of supported cryptocurrencies.
     * Add new symbols here to extend support in the future.
     *
     * @return array<string, array{name: string, decimals: int, coingecko_id: string}>
     */
    public static function supportedCryptos(): array
    {
        return [
            'BTC'  => ['name' => 'Bitcoin',      'decimals' => 8, 'coingecko_id' => 'bitcoin'],
            'ETH'  => ['name' => 'Ethereum',     'decimals' => 8, 'coingecko_id' => 'ethereum'],
            'USDT' => ['name' => 'Tether',       'decimals' => 6, 'coingecko_id' => 'tether'],
            'BNB'  => ['name' => 'Binance Coin', 'decimals' => 6, 'coingecko_id' => 'binancecoin'],
            'SOL'  => ['name' => 'Solana',       'decimals' => 6, 'coingecko_id' => 'solana'],
            'XRP'  => ['name' => 'XRP',          'decimals' => 6, 'coingecko_id' => 'ripple'],
            'ADA'  => ['name' => 'Cardano',      'decimals' => 6, 'coingecko_id' => 'cardano'],
            'DOGE' => ['name' => 'Dogecoin',     'decimals' => 4, 'coingecko_id' => 'dogecoin'],
        ];
    }

    // ----------------------------------------------------------
    // Consultas
    // ----------------------------------------------------------

    /** Todos os holdings do usuário. */
    public function all(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM btc_holdings WHERE user_id = ? ORDER BY purchase_date DESC, id DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Busca holding por ID validando que pertence ao usuário. */
    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM btc_holdings WHERE id = ? AND user_id = ? LIMIT 1'
        );
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Retorna a quantidade total de cada crypto do usuário.
     * Exemplo: ['BTC' => 0.05, 'ETH' => 1.2, 'SOL' => 20.0]
     * Symbols com quantidade zero não são incluídos.
     */
    public function totalBySymbol(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT crypto_symbol, COALESCE(SUM(amount_btc), 0) AS total
             FROM btc_holdings
             WHERE user_id = ?
             GROUP BY crypto_symbol
             HAVING total > 0'
        );
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll();

        $result = [];
        foreach ($rows as $row) {
            $result[$row['crypto_symbol']] = (float)$row['total'];
        }
        return $result;
    }

    /**
     * Soma total de BTC do usuário (mantido para backward compat com ProjectionService).
     * @deprecated Prefer totalBySymbol() for multi-crypto scenarios.
     */
    public function totalBtc(int $userId): float
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(amount_btc), 0) AS total
             FROM btc_holdings
             WHERE user_id = ? AND crypto_symbol = 'BTC'"
        );
        $stmt->execute([$userId]);
        return (float)($stmt->fetch()['total'] ?? 0);
    }

    // ----------------------------------------------------------
    // Escrita
    // ----------------------------------------------------------

    public function create(int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO btc_holdings
                (user_id, crypto_symbol, amount_btc, purchase_price_usd, purchase_date, notes, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $userId,
            $data['crypto_symbol'],
            $data['amount_btc'],
            $data['purchase_price_usd'],
            $data['purchase_date'],
            $data['notes'] ?: null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, int $userId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE btc_holdings
             SET crypto_symbol      = ?,
                 amount_btc         = ?,
                 purchase_price_usd = ?,
                 purchase_date      = ?,
                 notes              = ?,
                 updated_at         = NOW()
             WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([
            $data['crypto_symbol'],
            $data['amount_btc'],
            $data['purchase_price_usd'],
            $data['purchase_date'],
            $data['notes'] ?: null,
            $id,
            $userId,
        ]);
    }

    /** Exclui um holding. */
    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM btc_holdings WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$id, $userId]);
    }
}
