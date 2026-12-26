<?php

declare(strict_types=1);

namespace Fulguleaf;

class DownloadRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM downloads WHERE id = ?', [$id]);
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->db->fetchAll('SELECT * FROM downloads ORDER BY created_at DESC, id DESC');
    }

    /** @return list<array<string, mixed>> */
    public function paginated(?string $q, int $limit, int $offset): array
    {
        $q = trim((string) $q);
        if ($q === '') {
            return $this->db->fetchAll(
                'SELECT * FROM downloads ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?',
                [$limit, $offset]
            );
        }
        $like = '%' . $q . '%';
        return $this->db->fetchAll(
            'SELECT * FROM downloads WHERE title LIKE ? OR description LIKE ? OR original_name LIKE ? ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?',
            [$like, $like, $like, $limit, $offset]
        );
    }

    public function count(?string $q = null): int
    {
        $q = trim((string) $q);
        if ($q === '') {
            return (int) ($this->db->fetchOne('SELECT COUNT(*) AS c FROM downloads')['c'] ?? 0);
        }
        $like = '%' . $q . '%';
        return (int) ($this->db->fetchOne(
            'SELECT COUNT(*) AS c FROM downloads WHERE title LIKE ? OR description LIKE ? OR original_name LIKE ?',
            [$like, $like, $like]
        )['c'] ?? 0);
    }

    public function create(string $title, string $description, string $filename, string $originalName, string $mime, int $size): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO downloads (title, description, filename, original_name, mime, size, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$title, $description, $filename, $originalName, $mime, $size, $now]
        );
        return $this->db->lastInsertId();
    }

    public function update(int $id, string $title, string $description): void
    {
        $this->db->execute('UPDATE downloads SET title = ?, description = ? WHERE id = ?', [$title, $description, $id]);
    }

    public function setFile(int $id, string $filename, string $originalName, string $mime, int $size): void
    {
        $this->db->execute(
            'UPDATE downloads SET filename = ?, original_name = ?, mime = ?, size = ? WHERE id = ?',
            [$filename, $originalName, $mime, $size, $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM downloads WHERE id = ?', [$id]);
    }
}
