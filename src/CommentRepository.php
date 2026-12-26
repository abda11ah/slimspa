<?php

declare(strict_types=1);

namespace Fulguleaf;

class CommentRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array<string, mixed>> */
    public function forArticle(int $articleId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM comments WHERE article_id = ? ORDER BY created_at ASC, id ASC',
            [$articleId]
        );
    }

    public function create(int $articleId, string $authorName, ?string $email, string $body): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO comments (article_id, author_name, author_email, body, created_at) VALUES (?, ?, ?, ?, ?)',
            [$articleId, $authorName, $email, $body, $now]
        );
        return $this->db->lastInsertId();
    }
}
