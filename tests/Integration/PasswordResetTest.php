<?php
use PHPUnit\Framework\TestCase;

require_once ROOT_PATH . '/models/User.php';
require_once ROOT_PATH . '/models/UserIdentity.php';

/**
 * Quem redefine a senha pelo e-mail passa a ser o único dono da conta:
 * logins sociais vinculados e sessões "lembrar-me" de antes caem. Fecha a
 * brecha de alguém criar a conta antes da vítima com um login social de
 * e-mail não verificado e continuar entrando depois do reset.
 */
final class PasswordResetTest extends TestCase
{
    private PDO $pdo;
    private int $uid;

    protected function setUp(): void
    {
        try {
            $this->pdo = db();
            $this->pdo->query('SELECT 1 FROM user_identities LIMIT 1');
        } catch (Throwable $e) {
            self::markTestSkipped('Banco local indisponível: ' . $e->getMessage());
        }
        $this->pdo->prepare(
            "INSERT INTO users (name, email, password_hash, preferred_language, preferred_display_currency, active, created_at, updated_at)
             VALUES ('Reset PHPUnit', ?, 'x', 'pt', 'AED', 1, NOW(), NOW())"
        )->execute(['phpunit+reset' . bin2hex(random_bytes(4)) . '@local.test']);
        $this->uid = (int)$this->pdo->lastInsertId();
    }

    protected function tearDown(): void
    {
        if (isset($this->uid)) {
            $this->pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$this->uid]);
        }
    }

    private function rows(string $table): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE user_id = ?");
        $stmt->execute([$this->uid]);
        return (int)$stmt->fetchColumn();
    }

    public function testResetRevokesSocialLoginsAndRememberedSessions(): void
    {
        $users = new User();
        (new UserIdentity())->link($this->uid, 'microsoft', 'sub-' . uniqid(), 'vitima@example.com');
        $users->createRememberToken($this->uid, bin2hex(random_bytes(6)), hash('sha256', 'x'));
        $users->createPasswordReset($this->uid, $token = bin2hex(random_bytes(16)));
        $reset = $users->findValidPasswordReset($token);

        $users->completePasswordReset((int)$reset['user_id'], (int)$reset['id'], password_hash('nova-senha-123', PASSWORD_BCRYPT));

        self::assertSame(0, $this->rows('user_identities'), 'logins sociais desvinculados');
        self::assertSame(0, $this->rows('remember_tokens'), 'sessões lembradas encerradas');
        self::assertNull($users->findValidPasswordReset($token), 'o link de reset não vale de novo');
        $hash = $this->pdo->query("SELECT password_hash FROM users WHERE id = {$this->uid}")->fetchColumn();
        self::assertTrue(password_verify('nova-senha-123', (string)$hash));
    }
}
