<?php
declare(strict_types=1);

/**
 * Подключение к базе данных MySQL (XAMPP, Windows) через PDO.
 */
class Connection
{
    private string $host = '127.0.0.1';
    private int $port = 3306;
    private string $dbName = 'korochki_edu';
    private string $user = 'root';
    private string $password = '';
    private ?PDO $pdo = null;

    public function getPdo(): PDO
    {
        if ($this->pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $this->host,
                $this->port,
                $this->dbName
            );
            try {
                $this->pdo = new PDO($dsn, $this->user, $this->password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } catch (PDOException $e) {
                http_response_code(500);
                exit('Ошибка подключения к базе данных korochki_edu. Проверьте, запущен ли MySQL в XAMPP.');
            }
        }
        return $this->pdo;
    }
}

/**
 * Служебный класс для работы с сессией, правами доступа и безопасного вывода HTML.
 */
class AuthGuard
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function esc(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function account(): ?array
    {
        self::start();
        return $_SESSION['account'] ?? null;
    }

    public static function requireListener(): array
    {
        $acc = self::account();
        if ($acc === null) {
            header('Location: enter.php');
            exit;
        }
        return $acc;
    }

    public static function requireAdmin(): array
    {
        $acc = self::account();
        if ($acc === null || ($acc['account_role'] ?? '') !== 'admin') {
            header('Location: enter.php');
            exit;
        }
        return $acc;
    }
}
