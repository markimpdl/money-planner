<?php
// =============================================================
// Money Planner v2 — ExchangeRateService
// Schema v2: exchange_rates com pares (base_currency, target_currency, rate, rate_date)
// Interface pública mantém compatibilidade: retorna array com
//   [usd_to_aed, brl_to_aed, inr_to_aed, eur_to_aed, gbp_to_aed,
//    btc_to_usd, btc_to_aed, rate_date]
// =============================================================

class ExchangeRateService
{
    private PDO $pdo;

    private const EXCHANGE_URL = 'https://open.er-api.com/v6/latest/USD';

    // All supported cryptos — matches BtcHolding::supportedCryptos() coingecko_id values
    private const CRYPTO_URL = 'https://api.coingecko.com/api/v3/simple/price'
                             . '?ids=bitcoin,ethereum,tether,binancecoin,solana,ripple,cardano,dogecoin'
                             . '&vs_currencies=usd,aed';

    // Maps CoinGecko response key → exchange_rates base_currency symbol
    private const CRYPTO_ID_MAP = [
        'bitcoin'     => 'BTC',
        'ethereum'    => 'ETH',
        'tether'      => 'USDT',
        'binancecoin' => 'BNB',
        'solana'      => 'SOL',
        'ripple'      => 'XRP',
        'cardano'     => 'ADA',
        'dogecoin'    => 'DOGE',
    ];

    // Fallbacks quando a API falha e não há registro no banco
    private const FALLBACK = [
        'usd_to_aed'  => 3.6725,
        'brl_to_aed'  => 0.6700,
        'inr_to_aed'  => 0.0440,
        'eur_to_aed'  => 3.9700,
        'gbp_to_aed'  => 4.6500,
        'btc_to_usd'  => 0.0,
        'btc_to_aed'  => 0.0,
        'eth_to_usd'  => 0.0,
        'eth_to_aed'  => 0.0,
        'usdt_to_usd' => 1.0,
        'usdt_to_aed' => 3.6725,
        'bnb_to_usd'  => 0.0,
        'bnb_to_aed'  => 0.0,
        'sol_to_usd'  => 0.0,
        'sol_to_aed'  => 0.0,
        'xrp_to_usd'  => 0.0,
        'xrp_to_aed'  => 0.0,
        'ada_to_usd'  => 0.0,
        'ada_to_aed'  => 0.0,
        'doge_to_usd' => 0.0,
        'doge_to_aed' => 0.0,
    ];

    public function __construct()
    {
        $this->pdo = db();
    }

    // ----------------------------------------------------------
    // Interface pública
    // ----------------------------------------------------------

    /**
     * Retorna a cotação do dia; se não existir, busca da API.
     * Retorna array: [usd_to_aed, brl_to_aed, btc_to_usd, btc_to_aed, rate_date]
     */
    public function getOrFetch(): array
    {
        $latest = $this->getLatest();

        if ($latest && $latest['rate_date'] === date('Y-m-d')) {
            return $latest;
        }

        $fetched = $this->fetchAndSave();
        return $fetched ?? $latest ?? $this->fallback();
    }

    /**
     * Força nova consulta à API e salva no banco.
     */
    public function fetchAndSave(): ?array
    {
        $exchangeData = $this->httpGet(self::EXCHANGE_URL);
        $cryptoData   = $this->httpGet(self::CRYPTO_URL);

        if (!$exchangeData || !$cryptoData) {
            error_log('[ExchangeRateService] Falha ao buscar cotações da API.');
            return null;
        }

        $rates    = $exchangeData['rates'] ?? [];
        $today    = date('Y-m-d');

        // ── Fiat pairs ──────────────────────────────────────────────
        $usdToAed = (float)($rates['AED'] ?? self::FALLBACK['usd_to_aed']);
        $usdToBrl = (float)($rates['BRL'] ?? 1);
        $usdToInr = (float)($rates['INR'] ?? 1);
        $usdToEur = (float)($rates['EUR'] ?? 1);
        $usdToGbp = (float)($rates['GBP'] ?? 1);
        $brlToAed = $usdToBrl > 0 ? round($usdToAed / $usdToBrl, 6) : self::FALLBACK['brl_to_aed'];
        $inrToAed = $usdToInr > 0 ? round($usdToAed / $usdToInr, 6) : self::FALLBACK['inr_to_aed'];
        $eurToAed = $usdToEur > 0 ? round($usdToAed / $usdToEur, 6) : self::FALLBACK['eur_to_aed'];
        $gbpToAed = $usdToGbp > 0 ? round($usdToAed / $usdToGbp, 6) : self::FALLBACK['gbp_to_aed'];

        $pairs = [
            ['USD', 'AED', $usdToAed],
            ['BRL', 'AED', $brlToAed],
            ['INR', 'AED', $inrToAed],
            ['EUR', 'AED', $eurToAed],
            ['GBP', 'AED', $gbpToAed],
        ];

        // ── Crypto pairs (one request covers all supported symbols) ──
        foreach (self::CRYPTO_ID_MAP as $coingeckoId => $symbol) {
            $data     = $cryptoData[$coingeckoId] ?? [];
            $fallback = self::FALLBACK[strtolower($symbol) . '_to_usd'];
            $toUsd    = (float)($data['usd'] ?? $fallback);
            $toAed    = (float)($data['aed'] ?? ($toUsd * $usdToAed));

            $pairs[] = [$symbol, 'USD', $toUsd];
            $pairs[] = [$symbol, 'AED', $toAed];
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO exchange_rates (base_currency, target_currency, rate, rate_date, created_at)
             VALUES (?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE rate = VALUES(rate)'
        );

        foreach ($pairs as [$base, $target, $rate]) {
            $stmt->execute([$base, $target, $rate, $today]);
        }

        return $this->getLatest();
    }

    /**
     * Retorna o registro mais recente do banco sem chamar a API.
     */
    public function getLatest(): ?array
    {
        $stmt = $this->pdo->query(
            'SELECT base_currency, target_currency, rate, rate_date
             FROM exchange_rates
             WHERE rate_date = (SELECT MAX(rate_date) FROM exchange_rates)'
        );
        $rows = $stmt->fetchAll();

        if (empty($rows)) {
            return null;
        }

        return $this->buildRateArray($rows);
    }

    /**
     * Histórico dos últimos N dias — retorna array de [rate_date, usd_to_aed, ...]
     */
    public function history(int $days = 30): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT base_currency, target_currency, rate, rate_date
             FROM exchange_rates
             WHERE rate_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
             ORDER BY rate_date DESC, base_currency'
        );
        $stmt->execute([$days]);
        $rows = $stmt->fetchAll();

        // Agrupa por data
        $byDate = [];
        foreach ($rows as $row) {
            $byDate[$row['rate_date']][] = $row;
        }

        $result = [];
        foreach ($byDate as $date => $dateRows) {
            $result[] = $this->buildRateArray($dateRows);
        }

        return $result;
    }

    // ----------------------------------------------------------
    // Conversão
    // ----------------------------------------------------------

    /**
     * Returns the USD price of any supported crypto symbol.
     * Uses the rate array returned by getOrFetch() / getLatest().
     */
    public function getCryptoUsd(string $symbol, array $rate): float
    {
        return (float)($rate[strtolower($symbol) . '_to_usd'] ?? 0.0);
    }

    /**
     * Returns the AED price of any supported crypto symbol.
     */
    public function getCryptoAed(string $symbol, array $rate): float
    {
        return (float)($rate[strtolower($symbol) . '_to_aed'] ?? 0.0);
    }

    /**
     * Converte valor de qualquer moeda suportada para AED.
     */
    public function toAed(float $amount, string $currency, array $rate): float
    {
        // Sem cotação salva, usa a de reserva (como fromAed): nunca zera o valor.
        return match ($currency) {
            'AED'   => $amount,
            'USD'   => $amount * (float)($rate['usd_to_aed'] ?? self::FALLBACK['usd_to_aed']),
            'BRL'   => $amount * (float)($rate['brl_to_aed'] ?? self::FALLBACK['brl_to_aed']),
            'INR'   => $amount * (float)($rate['inr_to_aed'] ?? self::FALLBACK['inr_to_aed']),
            'EUR'   => $amount * (float)($rate['eur_to_aed'] ?? self::FALLBACK['eur_to_aed']),
            'GBP'   => $amount * (float)($rate['gbp_to_aed'] ?? self::FALLBACK['gbp_to_aed']),
            default => $amount,
        };
    }

    /**
     * Converte valor de AED para qualquer moeda suportada (display only).
     */
    public function fromAed(float $amount, string $currency, array $rate): float
    {
        $divisor = match ($currency) {
            'USD'   => (float)($rate['usd_to_aed'] ?? self::FALLBACK['usd_to_aed']),
            'BRL'   => (float)($rate['brl_to_aed'] ?? self::FALLBACK['brl_to_aed']),
            'EUR'   => (float)($rate['eur_to_aed'] ?? self::FALLBACK['eur_to_aed']),
            'GBP'   => (float)($rate['gbp_to_aed'] ?? self::FALLBACK['gbp_to_aed']),
            'INR'   => (float)($rate['inr_to_aed'] ?? self::FALLBACK['inr_to_aed']),
            default => 1.0,
        };
        return $divisor > 0 ? $amount / $divisor : $amount;
    }

    // ----------------------------------------------------------
    // Helpers privados
    // ----------------------------------------------------------

    /**
     * Transforma array de linhas (base/target/rate/date) no formato consolidado.
     */
    private function buildRateArray(array $rows): array
    {
        $result = ['rate_date' => null] + self::FALLBACK;

        foreach ($rows as $row) {
            $key = strtolower($row['base_currency']) . '_to_' . strtolower($row['target_currency']);
            $result[$key] = (float)$row['rate'];
            $result['rate_date'] = $result['rate_date'] ?? $row['rate_date'];
        }

        // Garante que rate_date está preenchido
        if (!$result['rate_date']) {
            $result['rate_date'] = date('Y-m-d');
        }

        return $result;
    }

    private function httpGet(string $url): ?array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_USERAGENT      => 'MoneyPlanner/2.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FOLLOWLOCATION => true,
        ]);

        $body     = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);

        if ($body === false || $httpCode !== 200) {
            error_log("[ExchangeRateService] GET {$url} → HTTP {$httpCode} | {$error}");
            return null;
        }

        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function fallback(): array
    {
        return array_merge(self::FALLBACK, ['rate_date' => date('Y-m-d')]);
    }
}
