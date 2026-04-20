<?php
// =============================================================
// Money Planner v2 — Conexão com o banco de dados (PDO Singleton)
// Credenciais lidas do .env (DB_HOST, DB_NAME, DB_USER, DB_PASSWORD).
// =============================================================

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $host    = $_ENV['DB_HOST']     ?? getenv('DB_HOST')     ?: 'localhost';
            $dbname  = $_ENV['DB_NAME']     ?? getenv('DB_NAME')     ?: '';
            $user    = $_ENV['DB_USER']     ?? getenv('DB_USER')     ?: '';
            $pass    = $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: '';
            $charset = $_ENV['DB_CHARSET']  ?? getenv('DB_CHARSET')  ?: 'utf8mb4';

            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                $host,
                $dbname,
                $charset
            );

            try {
                self::$instance = new PDO($dsn, $user, $pass, [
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

    private function __construct() {}
    private function __clone() {}
}

function db(): PDO
{
    return Database::getConnection();
}
