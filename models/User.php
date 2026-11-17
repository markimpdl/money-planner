<?php
// =============================================================
// Money Planner v2 — Model: User
// =============================================================

class User
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    // ----------------------------------------------------------
    // Consultas
    // ----------------------------------------------------------

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.name, u.email, u.phone, u.profile_photo,
                    u.plan_id, u.plan_status, u.plan_started_at, u.plan_expires_at, u.country, u.is_admin,
                    p.name AS plan_name, p.price AS plan_price,
                    p.currency AS plan_currency, p.billing_cycle AS plan_billing_cycle,
                    u.preferred_language, u.preferred_display_currency,
                    u.theme_preference, u.active, u.created_at,
                    u.analytics_consent_at
             FROM users u
             LEFT JOIN plans p ON p.id = u.plan_id
             WHERE u.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, email, phone, password_hash, preferred_language,
                    preferred_display_currency, theme_preference, profile_photo,
                    plan_id, active, analytics_consent_at
             FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function isEmailTaken(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId) {
            $stmt = $this->pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
            $stmt->execute([$email, $excludeId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
        }
        return (bool)$stmt->fetch();
    }

    // ----------------------------------------------------------
    // Criação
    // ----------------------------------------------------------

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (name, email, phone, password_hash, preferred_language, active, consent_accepted_at, analytics_consent_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, 1, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $data['name'],
            $data['email'],
            $data['phone'] ?? null,
            $data['password_hash'],
            $data['preferred_language'] ?? DEFAULT_LANGUAGE,
            $data['consent_accepted_at'] ?? null,
            $data['analytics_consent_at'] ?? null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /** Conta criada pelo login social: sem senha até a pessoa definir uma. */
    public function createSocial(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (name, email, password_hash, preferred_language, preferred_display_currency,
                                signup_provider, active, consent_accepted_at, analytics_consent_at,
                                last_login_at, created_at, updated_at)
             VALUES (?, ?, NULL, ?, ?, ?, 1, ?, ?, NOW(), NOW(), NOW())'
        );
        $stmt->execute([
            $data['name'],
            $data['email'],
            $data['preferred_language'] ?? DEFAULT_LANGUAGE,
            $data['preferred_display_currency'] ?? 'BRL',
            $data['signup_provider'],
            $data['consent_accepted_at'],
            $data['analytics_consent_at'] ?? null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function hasPassword(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT password_hash IS NOT NULL FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return (bool)$stmt->fetchColumn();
    }

    // ----------------------------------------------------------
    // Atualização
    // ----------------------------------------------------------

    public function updatePassword(int $id, string $passwordHash): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?'
        );
        return $stmt->execute([$passwordHash, $id]);
    }

    public function updateProfile(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET name = ?, phone = ?, updated_at = NOW() WHERE id = ?'
        );
        return $stmt->execute([$data['name'], $data['phone'] ?: null, $id]);
    }

    public function updatePhoto(int $id, string $filename): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET profile_photo = ?, updated_at = NOW() WHERE id = ?'
        );
        return $stmt->execute([$filename, $id]);
    }

    public function updateLanguage(int $id, string $lang): bool
    {
        $lang = in_array($lang, ['pt', 'en']) ? $lang : DEFAULT_LANGUAGE;
        $stmt = $this->pdo->prepare(
            'UPDATE users SET preferred_language = ?, updated_at = NOW() WHERE id = ?'
        );
        return $stmt->execute([$lang, $id]);
    }

    public function updateDisplayCurrency(int $id, string $currency): bool
    {
        $allowed  = ['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'];
        $currency = in_array($currency, $allowed, true) ? $currency : 'AED';
        $stmt     = $this->pdo->prepare(
            'UPDATE users SET preferred_display_currency = ?, updated_at = NOW() WHERE id = ?'
        );
        return $stmt->execute([$currency, $id]);
    }

    public function updateTheme(int $id, string $theme): bool
    {
        $theme = in_array($theme, ['system', 'light', 'dark'], true) ? $theme : 'system';
        $stmt  = $this->pdo->prepare(
            'UPDATE users SET theme_preference = ?, updated_at = NOW() WHERE id = ?'
        );
        return $stmt->execute([$theme, $id]);
    }

    /**
     * Plano vigente. $expiresAt null = sem vencimento (Grátis ou concedido pelo admin).
     * plan_started_at só muda quando o plano muda.
     */
    public function setPlan(int $id, int $planId, string $status, ?string $expiresAt): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET plan_started_at = IF(plan_id = ?, COALESCE(plan_started_at, NOW()), NOW()),
                 plan_id = ?, plan_status = ?, plan_expires_at = ?, updated_at = NOW()
             WHERE id = ?'
        );
        return $stmt->execute([$planId, $planId, $status, $expiresAt, $id]);
    }

    public function setPlanStatus(int $id, string $status): bool
    {
        $stmt = $this->pdo->prepare('UPDATE users SET plan_status = ?, updated_at = NOW() WHERE id = ?');
        return $stmt->execute([$status, $id]);
    }

    public function updateCountry(int $id, string $country): bool
    {
        $stmt = $this->pdo->prepare('UPDATE users SET country = ?, updated_at = NOW() WHERE id = ?');
        return $stmt->execute([strtoupper(substr($country, 0, 2)), $id]);
    }

    /**
     * Premium pago que venceu sem renovação volta para o Grátis.
     * Premium sem vencimento (concedido pelo admin) não é afetado.
     */
    public function expirePlanIfDue(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE users SET plan_id = 1, plan_status = 'expired', plan_started_at = NOW(), updated_at = NOW()
             WHERE id = ? AND plan_id <> 1 AND plan_expires_at IS NOT NULL AND plan_expires_at < NOW()"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function setAnalyticsConsent(int $id, bool $consent): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET analytics_consent_at = ?, updated_at = NOW() WHERE id = ?'
        );
        return $stmt->execute([$consent ? date('Y-m-d H:i:s') : null, $id]);
    }

    // ----------------------------------------------------------
    // Remember-me tokens (split-token strategy)
    // ----------------------------------------------------------

    /**
     * Inserts a new remember-me token. Raw token is never stored — only its SHA-256 hash.
     *
     * @param string $selector   Public lookup key (hex, 32 chars)
     * @param string $tokenHash  hash('sha256', $rawToken)
     * @param int    $days       Cookie/token lifetime in days
     */
    public function createRememberToken(int $userId, string $selector, string $tokenHash, int $days = 30): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at, created_at)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY), NOW())'
        );
        return $stmt->execute([$userId, $selector, $tokenHash, $days]);
    }

    /** Finds a token record by selector (does not verify the token itself). */
    public function findRememberToken(string $selector): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, selector, token_hash, expires_at
             FROM remember_tokens
             WHERE selector = ?
             LIMIT 1'
        );
        $stmt->execute([$selector]);
        return $stmt->fetch() ?: null;
    }

    /** Deletes a single token by selector (used on logout or token rotation). */
    public function deleteRememberToken(string $selector): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM remember_tokens WHERE selector = ?');
        return $stmt->execute([$selector]);
    }

    /** Deletes all tokens for a user (e.g. on password change). */
    public function deleteAllRememberTokens(int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM remember_tokens WHERE user_id = ?');
        return $stmt->execute([$userId]);
    }

    // ----------------------------------------------------------
    // Recuperação de senha
    // ----------------------------------------------------------

    /**
     * Cria um novo token de reset, invalidando os anteriores do usuário.
     */
    public function createPasswordReset(int $userId, string $token): bool
    {
        // Remove tokens anteriores do mesmo usuário
        $this->pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$userId]);

        $stmt = $this->pdo->prepare(
            'INSERT INTO password_resets (user_id, token, expires_at, used, created_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR), 0, NOW())'
        );
        return $stmt->execute([$userId, $token]);
    }

    /**
     * Busca um token válido (não usado e não expirado).
     */
    public function findValidPasswordReset(string $token): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT pr.id, pr.user_id, pr.expires_at, u.email, u.name
             FROM password_resets pr
             JOIN users u ON u.id = pr.user_id
             WHERE pr.token = ? AND pr.used = 0 AND pr.expires_at > NOW()
             LIMIT 1'
        );
        $stmt->execute([$token]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Redefinição pelo e-mail: quem tem a caixa de entrada vira o único dono
     * da conta. Logins sociais vinculados e sessões "lembrar-me" anteriores
     * caem (impede que alguém que criou a conta antes da vítima com um login
     * social continue entrando depois do reset).
     */
    public function completePasswordReset(int $userId, int $resetId, string $passwordHash): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?')->execute([$passwordHash, $userId]);
            $this->pdo->prepare('UPDATE password_resets SET used = 1 WHERE id = ? AND user_id = ?')->execute([$resetId, $userId]);
            $this->pdo->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$userId]);
            $this->pdo->prepare('DELETE FROM user_identities WHERE user_id = ?')->execute([$userId]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ----------------------------------------------------------
    // Onboarding
    // ----------------------------------------------------------

    public function isOnboardingPending(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT onboarding_completed FROM users WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row && !(bool)$row['onboarding_completed'];
    }

    public function completeOnboarding(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET onboarding_completed = 1, updated_at = NOW() WHERE id = ?'
        );
        return $stmt->execute([$id]);
    }
}
