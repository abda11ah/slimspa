<?php

declare(strict_types=1);

namespace Fulguleaf;

use SessionHandlerInterface;
use SessionIdInterface;
use SessionUpdateTimestampHandlerInterface;

class DbSessionHandler implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface
{
    public function __construct(private readonly Database $db, private readonly int $gcMaxLifetime)
    {
    }

    public function create_sid(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function validateId(string $id): bool
    {
        try {
            $row = $this->db->fetchOne('SELECT last_activity FROM sessions WHERE id = ?', [$id]);
            if ($row === null) {
                return false;
            }
            if ((int) $row['last_activity'] < time() - $this->gcMaxLifetime) {
                $this->db->execute('DELETE FROM sessions WHERE id = ?', [$id]);
                return false;
            }
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        try {
            $now = time();
            $updated = $this->db->execute(
                'UPDATE sessions SET last_activity = ? WHERE id = ?',
                [$now, $id]
            );
            if ($updated === 0) {
                return $this->write($id, $data);
            }
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        try {
            $row = $this->db->fetchOne('SELECT data, last_activity FROM sessions WHERE id = ?', [$id]);
            if ($row === null) {
                return '';
            }
            if ((int) $row['last_activity'] < time() - $this->gcMaxLifetime) {
                // Lazy retention: expire old rows on read.
                $this->db->execute('DELETE FROM sessions WHERE id = ?', [$id]);
                return '';
            }
            return (string) $row['data'];
        } catch (\Throwable) {
            return '';
        }
    }

    public function write(string $id, string $data): bool
    {
        $now = time();
        $updated = $this->db->execute(
            'UPDATE sessions SET data = ?, last_activity = ? WHERE id = ?',
            [$data, $now, $id]
        );
        if ($updated === 0) {
            $this->db->execute(
                'INSERT INTO sessions (id, data, last_activity) VALUES (?, ?, ?)',
                [$id, $data, $now]
            );
        }
        // Bounded retention: sweep expired session rows as sessions are written.
        $this->db->execute('DELETE FROM sessions WHERE last_activity < ?', [$now - $this->gcMaxLifetime]);
        return true;
    }

    public function destroy(string $id): bool
    {
        $this->db->execute('DELETE FROM sessions WHERE id = ?', [$id]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        $cutoff = time() - max($max_lifetime, $this->gcMaxLifetime);
        return $this->db->execute('DELETE FROM sessions WHERE last_activity < ?', [$cutoff]);
    }
}
