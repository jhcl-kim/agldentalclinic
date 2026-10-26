<?php
define('DB_HOST', IS_LOCAL ? ($_ENV['LOCAL_DB_HOST'] ?? 'localhost') : ($_ENV['DB_HOST'] ?? 'sql312.ezyro.com'));
define('DB_NAME', IS_LOCAL ? ($_ENV['LOCAL_DB_NAME'] ?? 'agl_dental') : ($_ENV['DB_NAME'] ?? 'agl_dental'));
define('DB_USER', IS_LOCAL ? ($_ENV['LOCAL_DB_USER'] ?? 'root') : ($_ENV['DB_USER'] ?? 'ezyro_41504912'));
define('DB_PASS', IS_LOCAL ? ($_ENV['LOCAL_DB_PASS'] ?? '') : ($_ENV['DB_PASS'] ?? 'b286f5dc281bb'));
define('DB_PORT', IS_LOCAL ? ($_ENV['LOCAL_DB_PORT'] ?? '3306') : ($_ENV['DB_PORT'] ?? '3306'));
define('DB_CHARSET', $_ENV['DB_CHARSET'] ?? 'utf8mb4');

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (IS_LOCAL) {
                die('Database connection failed: ' . $e->getMessage());
            }

            die("Database connection failed: " . $e->getMessage());
        }
    }

    return $pdo;
}
