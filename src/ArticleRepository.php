<?php

declare(strict_types=1);

namespace BlogCms;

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
            . 'LEFT JOIN categories c ON c.id = a.category_id ORDER BY a.created_at DESC, a.id DESC'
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
            . 'ORDER BY a.created_at DESC, a.id DESC',
            [$categoryId]
        );
    }

    /** @return list<array<string, mixed>> */
    public function latest(int $limit = 10): array
    {
        return $this->db->fetchAll(
            'SELECT a.*, c.name AS category_name, c.slug AS category_slug FROM articles a '
            . 'LEFT JOIN categories c ON c.id = a.category_id ORDER BY a.created_at DESC, a.id DESC LIMIT ?',
            [$limit]
        );
    }

    public function create(int $categoryId, string $title, string $slug, string $bodyHtml): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO articles (category_id, title, slug, body_html, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$categoryId, $title, $slug, $bodyHtml, $now, $now]
        );
        return $this->db->lastInsertId();
    }

    public function update(int $id, int $categoryId, string $title, string $slug, string $bodyHtml): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'UPDATE articles SET category_id = ?, title = ?, slug = ?, body_html = ?, updated_at = ? WHERE id = ?',
            [$categoryId, $title, $slug, $bodyHtml, $now, $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->transaction(function () use ($id): void {
            $this->db->execute('DELETE FROM comments WHERE article_id = ?', [$id]);
            $this->db->execute('DELETE FROM articles WHERE id = ?', [$id]);
        });
    }
}
