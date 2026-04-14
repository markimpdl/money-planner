<?php
// =============================================================
// Money Planner v2 — FinancialIndexService
//
// Stores and retrieves Brazilian financial reference indexes:
//   CDI, SELIC, IPCA
//
// Sync uses Banco Central do Brasil public API (no auth required).
// On failure, last stored value is preserved — system keeps working.
// =============================================================

class FinancialIndexService
{
    private PDO $pdo;

    // BCB open data API — Série temporal (public, no auth required)
    // 432  = SELIC meta anual definida pelo Copom (% a.a.)
    // 4391 = CDI acumulado no mês (% a.m.) — converted to annual
    // 433  = IPCA variação mensal (% a.m.) — last 12 months summed
    private const BCB_SELIC_URL = 'https://api.bcb.gov.br/dados/serie/bcdata.sgs.432/dados/ultimos/1?formato=json';
    private const BCB_CDI_URL   = 'https://api.bcb.gov.br/dados/serie/bcdata.sgs.4391/dados/ultimos/3?formato=json';
    private const BCB_IPCA_URL  = 'https://api.bcb.gov.br/dados/serie/bcdata.sgs.433/dados/ultimos/12?formato=json';

    public function __construct()
    {
        $this->pdo = db();
    }

    // ----------------------------------------------------------
    // Public interface
    // ----------------------------------------------------------

    /**
     * Returns latest stored annual rates as an associative array.
     * Example: ['CDI' => 10.40, 'SELIC' => 10.50, 'IPCA' => 4.83, 'reference_date' => '2026-04-14']
     */
    public function getLatest(): array
    {
        $fallback = [
            'CDI'            => 10.40,
            'SELIC'          => 10.50,
            'IPCA'           => 4.83,
            'reference_date' => null,
        ];

        try {
            $stmt = $this->pdo->query(
                'SELECT index_name, rate_value, reference_date
                 FROM financial_indexes
                 WHERE reference_date = (SELECT MAX(reference_date) FROM financial_indexes)'
            );
            $rows = $stmt->fetchAll();

            if (empty($rows)) {
                return $fallback;
            }

            $result = $fallback;
            foreach ($rows as $row) {
                $result[$row['index_name']] = (float)$row['rate_value'];
                $result['reference_date']   = $result['reference_date'] ?? $row['reference_date'];
            }

            return $result;
        } catch (Throwable $e) {
            error_log('[FinancialIndexService] getLatest failed (migration not run?): ' . $e->getMessage());
            return $fallback;
        }
    }

    /**
     * Returns the annual rate for a specific index.
     * Falls back to a safe default if not found.
     */
    public function getAnnualRate(string $indexName): float
    {
        try {
        $stmt = $this->pdo->prepare(
            'SELECT rate_value FROM financial_indexes
             WHERE index_name = ?
             ORDER BY reference_date DESC LIMIT 1'
        );
        $stmt->execute([$indexName]);
        $row = $stmt->fetch();

        if ($row) {
            return (float)$row['rate_value'];
        }
        } catch (Throwable $e) {
            error_log('[FinancialIndexService] getAnnualRate failed: ' . $e->getMessage());
        }

        // Fallback defaults
        return match ($indexName) {
            'CDI'   => 10.40,
            'SELIC' => 10.50,
            'IPCA'  => 4.83,
            default => 0.0,
        };
    }

    /**
     * Syncs all three indexes from BCB public API.
     * Returns true if at least one index was updated; false if all failed.
     * On failure, existing stored values are preserved — no data is lost.
     */
    public function sync(): bool
    {
        $updated = false;
        $today   = date('Y-m-d');

        // --- SELIC meta anual ---
        try {
            $data = $this->httpGet(self::BCB_SELIC_URL);
            if (!empty($data) && isset($data[0]['valor'])) {
                $selicAnnual = (float)str_replace(',', '.', $data[0]['valor']);
                if ($selicAnnual > 0) {
                    $this->upsert('SELIC', $selicAnnual, 'annual', $today, 'bcb.api/432');
                    $updated = true;
                }
            }
        } catch (Throwable $e) {
            error_log('[FinancialIndexService] SELIC sync failed: ' . $e->getMessage());
        }

        // --- CDI acumulado no mês → annualize ---
        try {
            $data = $this->httpGet(self::BCB_CDI_URL);
            if (!empty($data)) {
                // Use most recent value
                $last = end($data);
                if (isset($last['valor'])) {
                    $cdiMonthly = (float)str_replace(',', '.', $last['valor']);
                    if ($cdiMonthly > 0) {
                        // Convert monthly % to annual %: ((1 + m/100)^12 - 1) * 100
                        $cdiAnnual = (pow(1 + $cdiMonthly / 100, 12) - 1) * 100;
                        $this->upsert('CDI', round($cdiAnnual, 6), 'annual', $today, 'bcb.api/4391');
                        $updated = true;
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('[FinancialIndexService] CDI sync failed: ' . $e->getMessage());
        }

        // --- IPCA últimos 12 meses → sum for annual ---
        try {
            $data = $this->httpGet(self::BCB_IPCA_URL);
            if (!empty($data)) {
                $ipcaSum = 0.0;
                $count   = 0;
                foreach ($data as $entry) {
                    if (isset($entry['valor'])) {
                        $ipcaSum += (float)str_replace(',', '.', $entry['valor']);
                        $count++;
                    }
                }
                if ($count > 0) {
                    // Simplified: sum of monthly rates (not compound, but standard market presentation)
                    $this->upsert('IPCA', round($ipcaSum, 6), 'annual', $today, 'bcb.api/433');
                    $updated = true;
                }
            }
        } catch (Throwable $e) {
            error_log('[FinancialIndexService] IPCA sync failed: ' . $e->getMessage());
        }

        if ($updated) {
            error_log('[FinancialIndexService] Indexes synced successfully on ' . $today);
        } else {
            error_log('[FinancialIndexService] Index sync failed for all indexes — keeping stored values.');
        }

        return $updated;
    }

    // ----------------------------------------------------------
    // Private helpers
    // ----------------------------------------------------------

    private function upsert(
        string $name,
        float  $value,
        string $period,
        string $date,
        string $source
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO financial_indexes (index_name, rate_value, rate_period, reference_date, source)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE rate_value = VALUES(rate_value), source = VALUES(source), updated_at = NOW()'
        );
        $stmt->execute([$name, $value, $period, $date, $source]);
    }

    private function httpGet(string $url): ?array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_USERAGENT      => 'MoneyPlanner/2.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FOLLOWLOCATION => true,
        ]);

        $body     = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($body === false || $httpCode !== 200) {
            error_log("[FinancialIndexService] GET {$url} → HTTP {$httpCode} | {$error}");
            return null;
        }

        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : null;
    }
}
