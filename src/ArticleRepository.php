<?php

declare(strict_types=1);

namespace Fulguleaf;

class ArticleRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM articles WHERE id = ?', [$id]);
    }

    /** @return array<string, mixed>|null */
    public function findBySlug(string $slug): ?array
    {
        return $this->db->fetchOne('SELECT * FROM articles WHERE slug = ?', [$slug]);
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        if ($exceptId === null) {
            return $this->db->fetchOne('SELECT id FROM articles WHERE slug = ?', [$slug]) !== null;
        }
        return $this->db->fetchOne('SELECT id FROM articles WHERE slug = ? AND id <> ?', [$slug, $exceptId]) !== null;
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->db->fetchAll(
            'SELECT a.*, c.name AS category_name, c.slug AS category_slug FROM articles a '
            . 'LEFT JOIN categories c ON c.id = a.category_id ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC'
        );
    }

    /** @return list<array<string, mixed>> */
    public function inMenu(): array
    {
        return $this->db->fetchAll(
            'SELECT a.*, c.name AS category_name, c.slug AS category_slug FROM articles a '
            . 'LEFT JOIN categories c ON c.id = a.category_id WHERE a.in_menu = 1 '
            . 'ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC'
        );
    }

    /** @return list<array<string, mixed>> */
    public function byCategory(?int $categoryId): array
    {
        if ($categoryId === null) {
            return $this->all();
        }
        return $this->db->fetchAll(
            'SELECT a.*, c.name AS category_name, c.slug AS category_slug FROM articles a '
            . 'JOIN categories c ON c.id = a.category_id WHERE a.category_id = ? '
            . 'ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC',
            [$categoryId]
        );
    }

    /** @return list<array<string, mixed>> */
    public function byCategoryPaginated(int $categoryId, int $limit, int $offset): array
    {
        return $this->db->fetchAll(
            'SELECT a.*, c.name AS category_name, c.slug AS category_slug FROM articles a '
            . 'JOIN categories c ON c.id = a.category_id WHERE a.category_id = ? '
            . 'ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC LIMIT ? OFFSET ?',
            [$categoryId, $limit, $offset]
        );
    }

    public function countByCategory(int $categoryId): int
    {
        return (int) ($this->db->fetchOne('SELECT COUNT(*) AS c FROM articles WHERE category_id = ?', [$categoryId])['c'] ?? 0);
    }

    /** @return list<array<string, mixed>> */
    public function latest(int $limit = 10, int $offset = 0): array
    {
        return $this->db->fetchAll(
            'SELECT a.*, c.name AS category_name, c.slug AS category_slug FROM articles a '
            . 'LEFT JOIN categories c ON c.id = a.category_id ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        );
    }

    /** @return list<array<string, mixed>> */
    public function paginated(?string $q, int $limit, int $offset): array
    {
        $q = trim((string) $q);
        if ($q === '') {
            return $this->latest($limit, $offset);
        }
        $like = '%' . $q . '%';
        return $this->db->fetchAll(
            'SELECT a.*, c.name AS category_name, c.slug AS category_slug FROM articles a '
            . 'LEFT JOIN categories c ON c.id = a.category_id '
            . 'WHERE a.title LIKE ? OR a.slug LIKE ? OR a.body_html LIKE ? OR c.name LIKE ? '
            . 'ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC LIMIT ? OFFSET ?',
            [$like, $like, $like, $like, $limit, $offset]
        );
    }

    public function count(?string $q = null): int
    {
        $q = trim((string) $q);
        if ($q === '') {
            return (int) ($this->db->fetchOne('SELECT COUNT(*) AS c FROM articles')['c'] ?? 0);
        }
        $like = '%' . $q . '%';
        return (int) ($this->db->fetchOne(
            'SELECT COUNT(*) AS c FROM articles a LEFT JOIN categories c ON c.id = a.category_id '
            . 'WHERE a.title LIKE ? OR a.slug LIKE ? OR a.body_html LIKE ? OR c.name LIKE ?',
            [$like, $like, $like, $like]
        )['c'] ?? 0);
    }

    public function create(int $categoryId, string $title, string $slug, string $bodyHtml, bool $inMenu = false, ?string $publishedAt = null): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $publishedAt = self::normalizeDatetime($publishedAt);
        $this->db->execute(
            'INSERT INTO articles (category_id, title, slug, body_html, in_menu, published_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$categoryId, $title, $slug, $bodyHtml, $inMenu ? 1 : 0, $publishedAt ?? $now, $now, $now]
        );
        return $this->db->lastInsertId();
    }

    public function update(int $id, int $categoryId, string $title, string $slug, string $bodyHtml, bool $inMenu = false, ?string $publishedAt = null): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $existing = $this->find($id);
        $publishedAt = self::normalizeDatetime($publishedAt)
            ?? (isset($existing['published_at']) && $existing['published_at'] !== null && $existing['published_at'] !== ''
                ? (string) $existing['published_at'] : $now);
        $this->db->execute(
            'UPDATE articles SET category_id = ?, title = ?, slug = ?, body_html = ?, in_menu = ?, published_at = ?, updated_at = ? WHERE id = ?',
            [$categoryId, $title, $slug, $bodyHtml, $inMenu ? 1 : 0, $publishedAt, $now, $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->transaction(function () use ($id): void {
            $this->db->execute('DELETE FROM comments WHERE article_id = ?', [$id]);
            $this->db->execute('DELETE FROM articles WHERE id = ?', [$id]);
        });
    }

    /** Convert an HTML datetime-local or stored datetime into Y-m-d H:i:s (UTC). */
    public static function normalizeDatetime(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        try {
            $dt = new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
            return $dt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }
}
