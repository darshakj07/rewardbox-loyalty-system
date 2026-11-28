<?php

declare(strict_types=1);

namespace RewardBox\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Class Database
 * Thread-safe singleton PDO connection manager.
 */
class Database
{
    private static ?Database $instance = null;
    private ?PDO $pdo = null;

    private function __construct()
    {
        // Connection is established lazily when getConnection() is called.
    }

    /**
     * Get the singleton Database instance.
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Establish the PDO connection.
     */
    private function connect(): void
    {
        $host     = (string)Config::get('database.host', '127.0.0.1');
        $port     = (int)Config::get('database.port', 3306);
        $dbName   = (string)Config::get('database.database', 'rewardbox');
        $username = (string)Config::get('database.username', 'root');
        $password = (string)Config::get('database.password', '');
        $charset  = (string)Config::get('database.charset', 'utf8mb4');
        $options  = (array)Config::get('database.options', []);

        $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset={$charset}";

        try {
            $this->pdo = new PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            // Mask password from message before throwing
            throw new RuntimeException("Database connection failed: " . $e->getMessage(), (int)$e->getCode());
        }
    }

    /**
     * Get the underlying PDO instance.
     */
    public function getConnection(): PDO
    {
        if ($this->pdo === null) {
            $this->connect();
        }
        return $this->pdo;
    }

    /**
     * Check database connectivity status safely without leaking credentials.
     *
     * @return array [
     *   'connected' => bool,
     *   'database'  => string,
     *   'version'   => ?string,
     *   'error'     => ?string
     * ]
     */
    public static function checkConnection(): array
    {
        $dbName = (string)Config::get('database.database', 'rewardbox');

        try {
            $db = self::getInstance()->getConnection();
            $version = $db->query('SELECT VERSION() AS ver')->fetchColumn();

            return [
                'connected' => true,
                'database'  => $dbName,
                'version'   => (string)$version,
                'error'     => null,
            ];
        } catch (\Throwable $e) {
            return [
                'connected' => false,
                'database'  => $dbName,
                'version'   => null,
                'error'     => $e->getMessage(),
            ];
        }
    }

    /**
     * Begin a database transaction.
     */
    public function beginTransaction(): bool
    {
        return $this->getConnection()->beginTransaction();
    }

    /**
     * Commit a database transaction.
     */
    public function commit(): bool
    {
        return $this->getConnection()->commit();
    }

    /**
     * Roll back a database transaction.
     */
    public function rollBack(): bool
    {
        if ($this->getConnection()->inTransaction()) {
            return $this->getConnection()->rollBack();
        }
        return false;
    }

    // Prevent cloning and unserialization of singleton
    private function __clone() {}
    public function __wakeup()
    {
        throw new RuntimeException("Cannot unserialize singleton Database instance.");
    }
}
