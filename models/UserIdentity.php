<?php
// =============================================================
// OrtoFin — Model: UserIdentity (provedores de login social)
// =============================================================

class UserIdentity
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    public function find(string $provider, string $sub): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM user_identities WHERE provider = ? AND provider_user_id = ? LIMIT 1'
        );
        $stmt->execute([$provider, $sub]);
        return $stmt->fetch() ?: null;
    }

    /** Provedores conectados à conta, por provedor. */
    public function forUser(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT provider, email, created_at FROM user_identities WHERE user_id = ?');
        $stmt->execute([$userId]);
        return array_column($stmt->fetchAll(), null, 'provider');
    }

    public function link(int $userId, string $provider, string $sub, ?string $email): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO user_identities (user_id, provider, provider_user_id, email, created_at)
             VALUES (?, ?, ?, ?, NOW())'
        );
        $stmt->execute([$userId, $provider, $sub, $email]);
    }

    public function unlink(int $userId, string $provider): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM user_identities WHERE user_id = ? AND provider = ?');
        $stmt->execute([$userId, $provider]);
        return $stmt->rowCount() > 0;
    }
}
