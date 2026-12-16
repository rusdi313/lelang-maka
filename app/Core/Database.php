<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $config = require __DIR__ . '/../../config/app.php';
        $db = $config['db'];

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $db['host'],
            $db['port'],
            $db['name'],
            $db['charset']
        );

        try {
            self::$instance = new PDO($dsn, $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            // Ensure MySQL session timezone matches PHP (Asia/Jakarta, +07:00)
            self::$instance->exec("SET time_zone = '+07:00'");
        } catch (PDOException $e) {
            $logPath = dirname(__DIR__, 2) . '/storage/db_error.log';
            @file_put_contents(
                $logPath,
                '[' . date('Y-m-d H:i:s') . '] DB connection error (' . $db['host'] . ' / ' . $db['name'] . '): ' . $e->getMessage() . "\n",
                FILE_APPEND
            );
            http_response_code(500);
            exit('Database connection error. Check .env or config/app.php.');
        }

        return self::$instance;
    }
}
