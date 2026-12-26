<?php

declare(strict_types=1);

namespace Fulguleaf;

class PageRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM pages WHERE id = ?', [$id]);
    }

    /** @return array<string, mixed>|null */
    public function findBySlug(string $slug): ?array
    {
        return $this->db->fetchOne('SELECT * FROM pages WHERE slug = ?', [$slug]);
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        if ($exceptId === null) {
            return $this->db->fetchOne('SELECT id FROM pages WHERE slug = ?', [$slug]) !== null;
        }
        return $this->db->fetchOne('SELECT id FROM pages WHERE slug = ? AND id <> ?', [$slug, $exceptId]) !== null;
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->db->fetchAll('SELECT * FROM pages ORDER BY title');
    }

    /** @return list<array<string, mixed>> */
    public function inMenu(): array
    {
        return $this->db->fetchAll('SELECT * FROM pages WHERE in_menu = 1 ORDER BY title');
    }

    /** @return list<array<string, mixed>> */
    public function paginated(?string $q, int $limit, int $offset): array
    {
        $q = trim((string) $q);
        if ($q === '') {
            return $this->db->fetchAll(
                'SELECT * FROM pages ORDER BY title LIMIT ? OFFSET ?',
                [$limit, $offset]
            );
        }
        $like = '%' . $q . '%';
        return $this->db->fetchAll(
            'SELECT * FROM pages WHERE title LIKE ? OR slug LIKE ? OR body_html LIKE ? ORDER BY title LIMIT ? OFFSET ?',
            [$like, $like, $like, $limit, $offset]
        );
    }

    public function count(?string $q = null): int
    {
        $q = trim((string) $q);
        if ($q === '') {
            return (int) ($this->db->fetchOne('SELECT COUNT(*) AS c FROM pages')['c'] ?? 0);
        }
        $like = '%' . $q . '%';
        return (int) ($this->db->fetchOne(
            'SELECT COUNT(*) AS c FROM pages WHERE title LIKE ? OR slug LIKE ? OR body_html LIKE ?',
            [$like, $like, $like]
        )['c'] ?? 0);
    }

    /** @return list<array<string, mixed>> */
    public function search(string $q, int $limit = 5): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }
        $like = '%' . $q . '%';
        return $this->db->fetchAll(
            'SELECT * FROM pages WHERE title LIKE ? OR slug LIKE ? OR body_html LIKE ? ORDER BY title LIMIT ?',
            [$like, $like, $like, $limit]
        );
    }

    public function create(string $title, string $slug, string $bodyHtml, bool $inMenu): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO pages (title, slug, body_html, in_menu, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$title, $slug, $bodyHtml, $inMenu ? 1 : 0, $now, $now]
        );
        return $this->db->lastInsertId();
    }

    public function update(int $id, string $title, string $slug, string $bodyHtml, bool $inMenu): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'UPDATE pages SET title = ?, slug = ?, body_html = ?, in_menu = ?, updated_at = ? WHERE id = ?',
            [$title, $slug, $bodyHtml, $inMenu ? 1 : 0, $now, $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM pages WHERE id = ?', [$id]);
    }
}
