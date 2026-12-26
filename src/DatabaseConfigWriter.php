<?php

declare(strict_types=1);

namespace Fulguleaf;

/**
 * Database configuration persistence (outside the database and web root).
 */
class DatabaseConfigWriter
{
    public function __construct(private readonly Config $config)
    {
    }

    /** @param array<string, mixed> $input */
    public function save(array $input): void
    {
        $store = $this->config->databaseConfig();
        $old = $store->read();
        $driver = ($input['driver'] ?? 'sqlite') === 'mariadb' ? 'mariadb' : 'sqlite';
        if ($driver === 'sqlite') {
            $new = [
                'driver' => 'sqlite',
                'sqlite_path' => (string) ($input['sqlite_path'] ?? ($old['sqlite_path'] ?? ($this->config->defaultSqlitePath()))),
            ];
        } else {
            $new = [
                'driver' => 'mariadb',
                'host' => trim((string) ($input['host'] ?? '127.0.0.1')),
                'port' => (int) ($input['port'] ?? 3306),
                'database' => trim((string) ($input['database'] ?? '')),
                'user' => trim((string) ($input['user'] ?? '')),
                // Empty password leaves the stored secret unchanged.
                'password' => ($input['password'] ?? '') !== '' ? (string) $input['password'] : (string) ($old['password'] ?? ''),
            ];
        }
        $store->write($new);
    }

}
