<?php

declare(strict_types=1);

namespace Fulguleaf;

use PDO;
use PDOException;

/**
 * Database connection factory and configuration holder (SQLite default, MariaDB switchable).
 */
class Database
{
    public function __construct(public readonly PDO $pdo)
    {
    }

    /**
     * Load the database configuration file, creating the SQLite default when absent.
     *
     * @return array<string, mixed>
     */
    public static function loadConfig(Config $config): array
    {
        $store = $config->databaseConfig();
        $path = $store->path();
        if (is_file($path)) {
            try {
                $all = $store->readStrict();
            } catch (\RuntimeException) {
                throw new DatabaseException(
                    "The database configuration file ($path) is corrupt or unreadable. "
                    . "Fix it or restore a valid SQLite/MariaDB configuration."
                );
            }
        } else {
            // Missing config file: default SQLite path; connect() reports an actionable
            // error if the database file/schema is not initialised.
            $all = [];
        }
        if ($all === []) {
            return [
                'driver' => 'sqlite',
                'sqlite_path' => $config->defaultSqlitePath(),
            ];
        }
        if (($all['driver'] ?? 'sqlite') === 'sqlite') {
            $all['sqlite_path'] = $all['sqlite_path'] ?? ($config->storageDir() . '/database.sqlite');
        }
        return $all;
    }

    /** @param array<string, mixed> $cfg */
    public static function connect(Config $config, ?array $cfg = null): self
    {
        $cfg ??= self::loadConfig($config);
        $driver = (string) ($cfg['driver'] ?? 'sqlite');
        $configFile = $config->databaseConfigPath();

        if (!in_array($driver, ['sqlite', 'mariadb', 'mysql'], true)) {
            throw new DatabaseException(
                "Unknown database driver '$driver' in the database configuration file ($configFile). "
                . "Use 'sqlite' or 'mariadb' and fix the file to recover."
            );
        }
        try {
            if ($driver === 'mariadb' || $driver === 'mysql') {
                $host = (string) ($cfg['host'] ?? '127.0.0.1');
                $port = (string) ($cfg['port'] ?? '3306');
                $name = (string) ($cfg['database'] ?? 'blogcms');
                $user = (string) ($cfg['user'] ?? '');
                $password = (string) ($cfg['password'] ?? '');
                if ($name === '' || $user === '') {
                    throw new DatabaseException(
                        "Database is not configured: MariaDB requires database name and user. "
                        . "Edit the database configuration file ($configFile) or switch back to SQLite."
                    );
                }
                $dsn = "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
                $pdo = new PDO($dsn, $user, $password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
                try {
                    $pdo->query('SELECT 1 FROM settings LIMIT 1');
                } catch (PDOException) {
                    throw new DatabaseException(
                        "The MariaDB database is not initialised. Apply config/schema.mariadb.sql and "
                        . "config/init.mariadb.sql, or edit the database configuration file ($configFile) to return to SQLite."
                    );
                }
                self::migrate($pdo, 'mariadb');
                return new self($pdo);
            }

            $path = (string) ($cfg['sqlite_path'] ?? $config->defaultSqlitePath());
            if (!is_file($path) || filesize($path) === 0) {
                throw new DatabaseException(
                    "The SQLite database file is missing or empty. Initialise it with config/schema.sql and "
                    . "config/init.sql (see README.md), or edit the database configuration file ($configFile)."
                );
            }
            @chmod($path, 0600);
            $pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA busy_timeout = 5000');
            try {
                $pdo->query('SELECT 1 FROM settings LIMIT 1');
            } catch (PDOException) {
                throw new DatabaseException(
                    "The database schema is not initialised. Apply config/schema.sql and config/init.sql "
                    . "to $path (see README.md) or edit the database configuration file ($configFile)."
                );
            }
            self::migrate($pdo, 'sqlite');
            return new self($pdo);
        } catch (DatabaseException $e) {
            throw $e;
        } catch (PDOException $e) {
            $safe = $e->getMessage();
            if ($driver === 'mariadb' || $driver === 'mysql') {
                $safe = 'MariaDB connection failed.';
            }
            throw new DatabaseException(
                "Cannot connect to the database ($safe). Check the database configuration file ($configFile) "
                . "or switch back to SQLite there."
            );
        }
    }

    /**
     * Idempotently add tables/columns/settings introduced after the original
     * schema so existing Task-1 databases keep working without a re-init.
     */
    private static function migrate(PDO $pdo, string $driver): void
    {
        try {
            if ($driver === 'sqlite') {
                $cols = array_map(
                    static fn (array $r): string => (string) ($r['name'] ?? ''),
                    $pdo->query('PRAGMA table_info(articles)')->fetchAll(PDO::FETCH_ASSOC)
                );
                if (!in_array('in_menu', $cols, true)) {
                    $pdo->exec('ALTER TABLE articles ADD COLUMN in_menu INTEGER NOT NULL DEFAULT 0');
                }
                if (!in_array('published_at', $cols, true)) {
                    $pdo->exec('ALTER TABLE articles ADD COLUMN published_at TEXT NULL');
                }
                $pdo->exec('CREATE TABLE IF NOT EXISTS pages (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    title TEXT NOT NULL,
                    slug TEXT NOT NULL UNIQUE,
                    body_html TEXT NOT NULL DEFAULT \'\',
                    in_menu INTEGER NOT NULL DEFAULT 1,
                    created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
                    updated_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
                )');
                $pdo->exec('CREATE TABLE IF NOT EXISTS downloads (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    title TEXT NOT NULL,
                    description TEXT NOT NULL DEFAULT \'\',
                    filename TEXT NOT NULL,
                    original_name TEXT NOT NULL,
                    mime TEXT NOT NULL DEFAULT \'application/octet-stream\',
                    size INTEGER NOT NULL DEFAULT 0,
                    created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
                )');
                $stmt = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)');
                foreach (Settings::DEFAULTS as $key => $value) {
                    $stmt->execute([$key, $value]);
                }
                return;
            }
            $cols = array_map(
                static fn (array $r): string => (string) ($r['Field'] ?? ''),
                $pdo->query('SHOW COLUMNS FROM articles')->fetchAll(PDO::FETCH_ASSOC)
            );
            if (!in_array('in_menu', $cols, true)) {
                $pdo->exec('ALTER TABLE articles ADD COLUMN in_menu TINYINT(1) NOT NULL DEFAULT 0');
            }
            if (!in_array('published_at', $cols, true)) {
                $pdo->exec('ALTER TABLE articles ADD COLUMN published_at DATETIME NULL');
            }
            $pdo->exec('CREATE TABLE IF NOT EXISTS pages (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(190) NOT NULL UNIQUE,
                body_html MEDIUMTEXT NOT NULL,
                in_menu TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            $pdo->exec('CREATE TABLE IF NOT EXISTS downloads (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                description TEXT NOT NULL,
                filename VARCHAR(255) NOT NULL,
                original_name VARCHAR(255) NOT NULL,
                mime VARCHAR(190) NOT NULL DEFAULT \'application/octet-stream\',
                size BIGINT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            $stmt = $pdo->prepare('INSERT IGNORE INTO settings (`key`, `value`) VALUES (?, ?)');
            foreach (Settings::DEFAULTS as $key => $value) {
                $stmt->execute([$key, $value]);
            }
        } catch (PDOException $e) {
            throw new DatabaseException(
                'The database schema could not be upgraded automatically: ' . $e->getMessage()
                . '. Re-initialise with config/schema.sql and config/init.sql if needed.'
            );
        }
    }

    /** @return list<array<string, mixed>> */
    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function execute(string $sql, array $params = []): int
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            $msg = $e->getMessage();
            if (stripos($msg, 'database is locked') !== false || stripos($msg, 'database table is locked') !== false) {
                throw new ServiceUnavailableException('The database is busy; please retry in a moment.');
            }
            if (stripos($msg, 'UNIQUE constraint failed') !== false || stripos($msg, 'Duplicate entry') !== false) {
                throw new ValidationException('A record with that unique value already exists.');
            }
            throw $e;
        }
    }

    public function lastInsertId(): int
    {
        return (int) $this->pdo->lastInsertId();
    }

    public function transaction(callable $fn): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $fn();
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
