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
            'SELECT id, name, email, phone, preferred_language, active, created_at
             FROM users WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, email, phone, password_hash, preferred_language, active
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
            'INSERT INTO users (name, email, phone, password_hash, preferred_language, active, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, 1, NOW(), NOW())'
        );
        $stmt->execute([
            $data['name'],
            $data['email'],
            $data['phone'] ?? null,
            $data['password_hash'],
            $data['preferred_language'] ?? DEFAULT_LANGUAGE,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    // ----------------------------------------------------------
    // Atualização
    // ----------------------------------------------------------

    public function isOnboardingPending(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT onboarding_completed FROM users WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row !== false && !(bool)$row['onboarding_completed'];
    }

    public function markOnboardingCompleted(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET onboarding_completed = 1, updated_at = NOW() WHERE id = ?'
        );
        return $stmt->execute([$id]);
    }

    // ----------------------------------------------------------
    // Remember-me tokens (split-token strategy)
    // ----------------------------------------------------------

    public function createRememberToken(int $userId, string $selector, string $tokenHash, int $days = 30): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at, created_at)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY), NOW())'
        );
        return $stmt->execute([$userId, $selector, $tokenHash, $days]);
    }

    public function findRememberToken(string $selector): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, selector, token_hash, expires_at
             FROM remember_tokens WHERE selector = ? LIMIT 1'
        );
        $stmt->execute([$selector]);
        return $stmt->fetch() ?: null;
    }

    public function deleteRememberToken(string $selector): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM remember_tokens WHERE selector = ?');
        return $stmt->execute([$selector]);
    }

    public function updatePassword(int $id, string $passwordHash): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?'
        );
        return $stmt->execute([$passwordHash, $id]);
    }

    public function updateLanguage(int $id, string $lang): bool
    {
        $lang = in_array($lang, ['pt', 'en']) ? $lang : DEFAULT_LANGUAGE;
        $stmt = $this->pdo->prepare(
            'UPDATE users SET preferred_language = ?, updated_at = NOW() WHERE id = ?'
        );
        return $stmt->execute([$lang, $id]);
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

    public function markResetTokenUsed(int $id): bool
    {
        $stmt = $this->pdo->prepare('UPDATE password_resets SET used = 1 WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
