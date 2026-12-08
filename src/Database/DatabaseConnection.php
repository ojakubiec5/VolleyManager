<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use PDOException;
use RuntimeException;

class DatabaseConnection
{
    private static ?PDO $instance = null;

    private function __construct() {}

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $host = getenv('DB_HOST') ?: 'db';
            $port = getenv('DB_PORT') ?: '5432';
            $dbName = getenv('DB_NAME') ?: 'volleyball_db';
            $user = getenv('DB_USER') ?: 'vball_user';
            $password = getenv('DB_PASSWORD') ?: 'secret_password';

            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $dbName);

            try {
                self::$instance = new PDO($dsn, $user, $password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } catch (PDOException $e) {
                throw new RuntimeException('Błąd połączenia z bazą danych PostgreSQL: ' . $e->getMessage());
            }
        }

        return self::$instance;
    }
}