<?php

declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;

class Database
{
    private ?PDO $connection = null;

    private string $dns;

    private EnvLoader $env;

    public function __construct(?EnvLoader $env = null)
    {
        $this->env = $env ?? new EnvLoader;
        $this->env->load();

        $driverValue = $this->env->get('DB_CONNECTION', 'mysql');
        $hostValue = $this->env->get('DB_HOST', '127.0.0.1');
        $portValue = $this->env->get('DB_PORT', '3306');
        $databaseValue = $this->env->get('DB_DATABASE', '');
        $usernameValue = $this->env->get('DB_USERNAME');
        $passwordValue = $this->env->get('DB_PASSWORD');

        $driver = is_string($driverValue) ? $driverValue : 'mysql';
        $host = is_string($hostValue) ? $hostValue : '127.0.0.1';
        $port = is_numeric($portValue) ? (int) $portValue : 3306;
        $database = is_string($databaseValue) ? $databaseValue : '';
        $username = is_string($usernameValue) ? $usernameValue : null;
        $password = is_string($passwordValue) ? $passwordValue : null;

        if ($driver === 'mysql') {
            $this->dns = sprintf(
                '%s:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                (string) $driver,
                (string) $host,
                (int) $port,
                (string) $database
            );
        } else {
            $this->dns = "$driver:../$database";
        }

        try {
            $this->connection = new PDO(
                $this->dns,
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            throw new PDOException(
                'Database connection failed: '.$e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    public function connection(): ?PDO
    {
        return $this->connection;
    }
}
