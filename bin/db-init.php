<?php

declare(strict_types=1);

/**
 * Initialise the Blog CMS database from config/schema*.sql and config/init*.sql.
 *
 * Usage:
 *   php bin/db-init.php [sqlite|mariadb] [--force]
 *
 * Re-running on an existing database is refused unless --force is given
 * (SQLite: the existing file is then replaced). SQLite initialisation runs in
 * a transaction; on failure the partially built database file is removed and
 * the error is reported with a non-zero exit.
 */

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

use Fulguleaf\Config;
use Fulguleaf\Database;
use Fulguleaf\DatabaseException;

$driver = 'sqlite';
$force = false;
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--force') {
        $force = true;
    } elseif (in_array($arg, ['sqlite', 'mariadb'], true)) {
        $driver = $arg;
    } else {
        fwrite(STDERR, "Unknown argument: $arg\nUsage: php bin/db-init.php [sqlite|mariadb] [--force]\n");
        exit(2);
    }
}

$config = new Config($root);
$store = $config->databaseConfig();
try {
    $cfg = Database::loadConfig($config);
} catch (DatabaseException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
$cfg['driver'] = $driver;

$sqlDir = $root . '/config';
$schemaFile = $driver === 'mariadb' ? $sqlDir . '/schema.mariadb.sql' : $sqlDir . '/schema.sql';
$initFile = $driver === 'mariadb' ? $sqlDir . '/init.mariadb.sql' : $sqlDir . '/init.sql';

if ($driver === 'sqlite') {
    $path = (string) ($cfg['sqlite_path'] ?? $config->defaultSqlitePath());
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }
    $existed = is_file($path) && filesize($path) > 0;
    if ($existed && !$force) {
        fwrite(STDERR, "Database already exists at $path; refusing to overwrite. Pass --force to reinitialise.\n");
        exit(3);
    }
    if (is_file($path)) {
        unlink($path);
    }
    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    try {
        $pdo->beginTransaction();
        $pdo->exec((string) file_get_contents($schemaFile));
        $pdo->exec((string) file_get_contents($initFile));
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pdo = null;
        @unlink($path);
        fwrite(STDERR, "SQLite initialisation failed and was rolled back: " . $e->getMessage() . "\n");
        exit(1);
    }
    @chmod($path, 0600);
    $store->write($cfg);
    echo "SQLite database initialised at $path\n";
    exit(0);
}

$host = (string) ($cfg['host'] ?? '127.0.0.1');
$port = (string) ($cfg['port'] ?? '3306');
$name = (string) ($cfg['database'] ?? '');
$user = (string) ($cfg['user'] ?? '');
$password = (string) ($cfg['password'] ?? '');
if ($name === '' || $user === '') {
    fwrite(STDERR, "MariaDB database and user are required in storage/database.php\n");
    exit(1);
}
$dsn = "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
$pdo = new PDO($dsn, $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$existing = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'")->fetchColumn();
if ((int) $existing > 0 && !$force) {
    fwrite(STDERR, "MariaDB database already initialised; refusing to overwrite. Pass --force to continue (schema DDL is not transactional).\n");
    exit(3);
}
try {
    $pdo->exec((string) file_get_contents($schemaFile));
    $pdo->exec((string) file_get_contents($initFile));
} catch (Throwable $e) {
    fwrite(STDERR, "MariaDB initialisation failed part-way (DDL is not transactional on MariaDB; inspect/recreate the schema): " . $e->getMessage() . "\n");
    exit(1);
}
echo "MariaDB database initialised on $host/$name\n";
