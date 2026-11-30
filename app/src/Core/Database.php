<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

use PDO;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(?int $connectTimeout = null): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = Env::get('DB_HOST', 'db');
        $port = Env::get('DB_PORT', '3306');
        $database = Env::get('DB_DATABASE', 'openhausakte');
        $username = Env::get('DB_USERNAME', 'openhausakte');
        $password = Env::get('DB_PASSWORD', 'change_me');

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database);

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if ($connectTimeout !== null) {
            $options[PDO::ATTR_TIMEOUT] = $connectTimeout;
        }
        self::$connection = new PDO($dsn, $username, $password, $options);

        return self::$connection;
    }
}
