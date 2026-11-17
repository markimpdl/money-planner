<?php
// =============================================================
// OrtoFin — Login social (OAuth 2.0 / OpenID Connect)
// Google, Microsoft e Apple pelo fluxo authorization code.
//
// Segurança:
//   - state e nonce aleatórios guardados na sessão (anti-CSRF / replay);
//   - PKCE S256 em Google e Microsoft;
//   - o id_token vem direto do endpoint de token do provedor, por TLS,
//     então as claims são lidas sem verificar a assinatura (OIDC Core
//     3.1.3.7); iss, aud, exp e nonce são conferidos sempre.
// A Apple devolve por POST (response_mode=form_post); o callback
// converte em GET para o cookie de sessão (SameSite=Lax) acompanhar.
// =============================================================

class OAuthException extends RuntimeException {}

class OAuthService
{
    private const SESSION_KEY = 'oauth_flow';
    private const FLOW_TTL    = 600;

    public const PROVIDERS = [
        'google' => [
            'authorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token'     => 'https://oauth2.googleapis.com/token',
            'scope'     => 'openid email profile',
            'issuers'   => ['https://accounts.google.com', 'accounts.google.com'],
            'pkce'      => true,
        ],
        'microsoft' => [
            'authorize' => 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize',
            'token'     => 'https://login.microsoftonline.com/common/oauth2/v2.0/token',
            'scope'     => 'openid email profile',
            'issuers'   => [], // multi-tenant: https://login.microsoftonline.com/{tid}/v2.0
            'pkce'      => true,
        ],
        'apple' => [
            'authorize' => 'https://appleid.apple.com/auth/authorize',
            'token'     => 'https://appleid.apple.com/auth/token',
            'scope'     => 'name email',
            'issuers'   => ['https://appleid.apple.com'],
            'pkce'      => false,
        ],
    ];

    public static function redirectUri(): string
    {
        return APP_URL . '/oauth_callback';
    }

    public static function clientId(string $provider): string
    {
        return match ($provider) {
            'google'    => OAUTH_GOOGLE_CLIENT_ID,
            'microsoft' => OAUTH_MICROSOFT_CLIENT_ID,
            'apple'     => OAUTH_APPLE_CLIENT_ID,
            default     => '',
        };
    }

    public static function isEnabled(string $provider): bool
    {
        return isset(self::PROVIDERS[$provider]) && self::clientId($provider) !== '';
    }

    /** URL de autorização do provedor; guarda state/nonce/verifier na sessão. */
    public function authorizationUrl(string $provider, string $intent): string
    {
        if (!self::isEnabled($provider)) {
            throw new OAuthException('provider_disabled');
        }
        $cfg   = self::PROVIDERS[$provider];
        $state = bin2hex(random_bytes(16));
        $nonce = bin2hex(random_bytes(16));
        $flow  = ['provider' => $provider, 'intent' => $intent, 'state' => $state, 'nonce' => $nonce, 'at' => time()];

        $params = [
            'client_id'     => self::clientId($provider),
            'redirect_uri'  => self::redirectUri(),
            'response_type' => 'code',
            'scope'         => $cfg['scope'],
            'state'         => $state,
            'nonce'         => $nonce,
        ];
        if ($cfg['pkce']) {
            $flow['verifier']                = self::b64url(random_bytes(32));
            $params['code_challenge']        = self::b64url(hash('sha256', $flow['verifier'], true));
            $params['code_challenge_method'] = 'S256';
        }
        if ($provider === 'apple') {
            $params['response_mode'] = 'form_post';
        }
        if ($provider === 'google') {
            $params['prompt'] = 'select_account';
        }

        $_SESSION[self::SESSION_KEY] = $flow;
        return $cfg['authorize'] . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Troca o code pelo id_token e devolve a identidade:
     * ['provider','intent','sub','email','email_verified','name']
     */
    public function complete(string $state, string $code, ?string $appleUserJson = null): array
    {
        $flow = $_SESSION[self::SESSION_KEY] ?? null;
        unset($_SESSION[self::SESSION_KEY]);

        if (!$flow || !hash_equals($flow['state'], $state) || time() - $flow['at'] > self::FLOW_TTL) {
            throw new OAuthException('invalid_state');
        }
        if ($code === '') {
            throw new OAuthException('no_code');
        }

        $provider = $flow['provider'];
        $cfg      = self::PROVIDERS[$provider];
        $form     = [
            'grant_type'    => 'authorization_code',
            'code'          => $code,
            'redirect_uri'  => self::redirectUri(),
            'client_id'     => self::clientId($provider),
            'client_secret' => $this->clientSecret($provider),
        ];
        if (!empty($flow['verifier'])) {
            $form['code_verifier'] = $flow['verifier'];
        }

        $tokens = $this->post($cfg['token'], $form);
        $claims = self::decodeJwtPayload((string)($tokens['id_token'] ?? ''));
        $this->checkClaims($provider, $claims, $flow['nonce']);

        $email = isset($claims['email']) ? strtolower(trim((string)$claims['email'])) : null;
        if ($provider === 'microsoft' && !$email && !empty($claims['preferred_username'])
            && filter_var($claims['preferred_username'], FILTER_VALIDATE_EMAIL)) {
            $email = strtolower((string)$claims['preferred_username']);
        }

        $name = trim((string)($claims['name'] ?? ''));
        if ($provider === 'apple' && $name === '' && $appleUserJson) {
            // A Apple só manda o nome na primeira autorização, fora do token.
            $u    = json_decode($appleUserJson, true);
            $name = trim(($u['name']['firstName'] ?? '') . ' ' . ($u['name']['lastName'] ?? ''));
        }

        return [
            'provider'       => $provider,
            'intent'         => $flow['intent'],
            'sub'            => (string)$claims['sub'],
            'email'          => $email,
            // Microsoft não garante e-mail verificado: nunca vincula conta existente por e-mail.
            'email_verified' => $provider !== 'microsoft'
                && in_array($claims['email_verified'] ?? false, [true, 'true'], true),
            'name'           => mb_substr($name, 0, 100),
        ];
    }

    private function checkClaims(string $provider, array $c, string $nonce): void
    {
        $cfg = self::PROVIDERS[$provider];
        $iss = (string)($c['iss'] ?? '');
        $issOk = $provider === 'microsoft'
            ? (bool)preg_match('#^https://login\.microsoftonline\.com/[0-9a-f-]{36}/v2\.0$#', $iss)
            : in_array($iss, $cfg['issuers'], true);
        $aud = $c['aud'] ?? null;
        $audOk = is_array($aud) ? in_array(self::clientId($provider), $aud, true) : $aud === self::clientId($provider);

        if (!$issOk || !$audOk || empty($c['sub']) || (int)($c['exp'] ?? 0) < time() - 60
            || !isset($c['nonce']) || !hash_equals($nonce, (string)$c['nonce'])) {
            throw new OAuthException('invalid_token');
        }
    }

    private function clientSecret(string $provider): string
    {
        return match ($provider) {
            'google'    => OAUTH_GOOGLE_CLIENT_SECRET,
            'microsoft' => OAUTH_MICROSOFT_CLIENT_SECRET,
            'apple'     => $this->appleClientSecret(),
            default     => throw new OAuthException('unknown_provider'),
        };
    }

    /** Apple: client_secret é um JWT ES256 assinado com a chave .p8 da conta de desenvolvedor. */
    private function appleClientSecret(): string
    {
        $pem = is_readable(OAUTH_APPLE_PRIVATE_KEY_PATH) ? file_get_contents(OAUTH_APPLE_PRIVATE_KEY_PATH) : false;
        $key = $pem ? openssl_pkey_get_private($pem) : false;
        if (!$key) {
            throw new OAuthException('apple_key_missing');
        }
        $header  = self::b64url(json_encode(['alg' => 'ES256', 'kid' => OAUTH_APPLE_KEY_ID]));
        $payload = self::b64url(json_encode([
            'iss' => OAUTH_APPLE_TEAM_ID,
            'iat' => time(),
            'exp' => time() + 300,
            'aud' => 'https://appleid.apple.com',
            'sub' => OAUTH_APPLE_CLIENT_ID,
        ]));
        if (!openssl_sign($header . '.' . $payload, $der, $key, OPENSSL_ALGO_SHA256)) {
            throw new OAuthException('apple_sign_failed');
        }
        return $header . '.' . $payload . '.' . self::b64url(self::derToRaw($der));
    }

    /** Assinatura ECDSA DER → r||s (64 bytes), formato exigido pelo JWS. */
    private static function derToRaw(string $der): string
    {
        $pos = 3;                                   // 0x30 len 0x02
        $rLen = ord($der[$pos]);
        $r = substr($der, $pos + 1, $rLen);
        $pos += 1 + $rLen + 1;                      // pula 0x02
        $sLen = ord($der[$pos]);
        $s = substr($der, $pos + 1, $sLen);
        $pad = fn(string $v) => str_pad(ltrim($v, "\x00"), 32, "\x00", STR_PAD_LEFT);
        return $pad($r) . $pad($s);
    }

    protected function post(string $url, array $form): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($form),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded'],
        ]);
        $raw  = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if ($code !== 200 || !is_array($data)) {
            throw new OAuthException('token_exchange_failed: HTTP ' . $code . ' ' . ($data['error'] ?? ''));
        }
        return $data;
    }

    public static function decodeJwtPayload(string $jwt): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new OAuthException('invalid_token');
        }
        $b64  = strtr($parts[1], '-_', '+/');
        $b64 .= str_repeat('=', (4 - strlen($b64) % 4) % 4);
        $json = json_decode((string)base64_decode($b64, true), true);
        if (!is_array($json)) {
            throw new OAuthException('invalid_token');
        }
        return $json;
    }

    private static function b64url(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }
}
