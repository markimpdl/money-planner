<?php
// =============================================================
// Money Planner v2 — Conexão com o banco de dados (PDO Singleton)
// =============================================================

class Database
{
    private static ?PDO $instance = null;

    private static string $host    = 'localhost';
    private static string $dbname  = 'DB_NAME';
    private static string $user    = 'DB_USER';
    private static string $pass    = 'DB_PW';  // ← ajuste conforme o ambiente
    private static string $charset = 'utf8mb4';

    private function __construct() {}
    private function __clone() {}

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                self::$host,
                self::$dbname,
                self::$charset
            );

            try {
                self::$instance = new PDO($dsn, self::$user, self::$pass, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                error_log('DB connection failed: ' . $e->getMessage());
                die('Não foi possível conectar ao banco de dados.');
            }
        }

        return self::$instance;
    }
}

// Atalho global para os models
function db(): PDO
{
    return Database::getConnection();
}
