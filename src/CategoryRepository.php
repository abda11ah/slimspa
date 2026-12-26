<?php

declare(strict_types=1);

namespace Fulguleaf;

class CategoryRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM categories WHERE id = ?', [$id]);
    }

    /** @return array<string, mixed>|null */
    public function findBySlug(string $slug): ?array
    {
        return $this->db->fetchOne('SELECT * FROM categories WHERE slug = ?', [$slug]);
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        if ($exceptId === null) {
            return $this->db->fetchOne('SELECT id FROM categories WHERE slug = ?', [$slug]) !== null;
        }
        return $this->db->fetchOne('SELECT id FROM categories WHERE slug = ? AND id <> ?', [$slug, $exceptId]) !== null;
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->db->fetchAll(
            'SELECT c.*, (SELECT COUNT(*) FROM categories ch WHERE ch.parent_id = c.id) AS child_count, '
            . '(SELECT COUNT(*) FROM articles a WHERE a.category_id = c.id) AS article_count '
            . 'FROM categories c ORDER BY c.name COLLATE NOCASE'
        );
    }

    /** @return list<array<string, mixed>> */
    public function children(?int $parentId): array
    {
        if ($parentId === null) {
            return $this->db->fetchAll('SELECT * FROM categories WHERE parent_id IS NULL ORDER BY name COLLATE NOCASE');
        }
        return $this->db->fetchAll('SELECT * FROM categories WHERE parent_id = ? ORDER BY name COLLATE NOCASE', [$parentId]);
    }

    /** @return list<array<string, mixed>> */
    public function tree(): array
    {
        $all = $this->all();
        $byParent = [];
        foreach ($all as $row) {
            $byParent[(int) ($row['parent_id'] ?? 0)][] = $row;
        }
        $build = function (int $parent) use (&$build, $byParent): array {
            $out = [];
            foreach ($byParent[$parent] ?? [] as $row) {
                $row['children'] = $build((int) $row['id']);
                $out[] = $row;
            }
            return $out;
        };
        return $build(0);
    }

    /** @return list<array<string, mixed>> */
    public function paginated(?string $q, int $limit, int $offset): array
    {
        $q = trim((string) $q);
        if ($q === '') {
            return $this->db->fetchAll(
                'SELECT c.*, p.name AS parent_name, '
                . '(SELECT COUNT(*) FROM categories ch WHERE ch.parent_id = c.id) AS child_count, '
                . '(SELECT COUNT(*) FROM articles a WHERE a.category_id = c.id) AS article_count '
                . 'FROM categories c LEFT JOIN categories p ON p.id = c.parent_id '
                . 'ORDER BY c.name COLLATE NOCASE LIMIT ? OFFSET ?',
                [$limit, $offset]
            );
        }
        $like = '%' . $q . '%';
        return $this->db->fetchAll(
            'SELECT c.*, p.name AS parent_name, '
            . '(SELECT COUNT(*) FROM categories ch WHERE ch.parent_id = c.id) AS child_count, '
            . '(SELECT COUNT(*) FROM articles a WHERE a.category_id = c.id) AS article_count '
            . 'FROM categories c LEFT JOIN categories p ON p.id = c.parent_id '
            . 'WHERE c.name LIKE ? OR c.slug LIKE ? '
            . 'ORDER BY c.name COLLATE NOCASE LIMIT ? OFFSET ?',
            [$like, $like, $limit, $offset]
        );
    }

    public function count(?string $q = null): int
    {
        $q = trim((string) $q);
        if ($q === '') {
            return (int) ($this->db->fetchOne('SELECT COUNT(*) AS c FROM categories')['c'] ?? 0);
        }
        $like = '%' . $q . '%';
        return (int) ($this->db->fetchOne(
            'SELECT COUNT(*) AS c FROM categories WHERE name LIKE ? OR slug LIKE ?',
            [$like, $like]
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
            'SELECT * FROM categories WHERE name LIKE ? OR slug LIKE ? ORDER BY name COLLATE NOCASE LIMIT ?',
            [$like, $like, $limit]
        );
    }

    public function hasChildren(int $id): bool
    {
        return $this->db->fetchOne('SELECT id FROM categories WHERE parent_id = ? LIMIT 1', [$id]) !== null;
    }

    public function hasArticles(int $id): bool
    {
        return $this->db->fetchOne('SELECT id FROM articles WHERE category_id = ? LIMIT 1', [$id]) !== null;
    }

    public function create(string $name, string $slug, ?int $parentId): int
    {
        return $this->db->transaction(function () use ($name, $slug, $parentId): int {
            if ($parentId !== null && $this->find($parentId) === null) {
                throw new ValidationException('Parent category does not exist.');
            }
            $now = gmdate('Y-m-d H:i:s');
            $this->db->execute(
                'INSERT INTO categories (parent_id, name, slug, created_at, updated_at) VALUES (?, ?, ?, ?, ?)',
                [$parentId, $name, $slug, $now, $now]
            );
            $id = $this->db->lastInsertId();
            $this->db->execute('INSERT INTO category_closure (ancestor_id, descendant_id, depth) VALUES (?, ?, 0)', [$id, $id]);
            if ($parentId !== null) {
                $ancestors = $this->db->fetchAll(
                    'SELECT ancestor_id, depth FROM category_closure WHERE descendant_id = ?',
                    [$parentId]
                );
                foreach ($ancestors as $a) {
                    $this->db->execute(
                        'INSERT INTO category_closure (ancestor_id, descendant_id, depth) VALUES (?, ?, ?)',
                        [(int) $a['ancestor_id'], $id, (int) $a['depth'] + 1]
                    );
                }
            }
            return $id;
        });
    }

    public function update(int $id, string $name, string $slug, ?int $parentId): void
    {
        $current = $this->find($id);
        if ($current === null) {
            throw new NotFoundException('Category not found.');
        }
        $this->db->transaction(function () use ($id, $name, $slug, $parentId, $current): void {
            if ($parentId !== $id && $parentId !== null) {
                if ($this->find($parentId) === null) {
                    throw new ValidationException('Parent category does not exist.');
                }
                if ($this->isDescendant($parentId, $id)) {
                    throw new ValidationException('Cannot move a category under itself or its own descendant.');
                }
            } elseif ($parentId === $id) {
                throw new ValidationException('Cannot move a category under itself or its own descendant.');
            }
            $now = gmdate('Y-m-d H:i:s');
            $this->db->execute(
                'UPDATE categories SET name = ?, slug = ?, updated_at = ? WHERE id = ?',
                [$name, $slug, $now, $id]
            );
            if ((int) ($current['parent_id'] ?? 0) !== (int) ($parentId ?? 0)) {
                $this->reparent($id, $parentId);
                $this->db->execute('UPDATE categories SET parent_id = ? WHERE id = ?', [$parentId, $id]);
            }
        });
    }

    /** True when $candidate is a descendant of (or equal to) $ancestor. */
    public function isDescendant(int $candidate, int $ancestor): bool
    {
        return $this->db->fetchOne(
            'SELECT 1 FROM category_closure WHERE ancestor_id = ? AND descendant_id = ?',
            [$ancestor, $candidate]
        ) !== null;
    }

    private function reparent(int $id, ?int $newParentId): void
    {
        // Subtree ids (id plus descendants).
        $subtree = $this->db->fetchAll(
            'SELECT descendant_id, depth FROM category_closure WHERE ancestor_id = ?',
            [$id]
        );
        if ($subtree === []) {
            $subtree = [['descendant_id' => $id, 'depth' => 0]];
        }
        $subtreeIds = array_map(static fn (array $r): int => (int) $r['descendant_id'], $subtree);
        $placeholders = implode(',', array_fill(0, count($subtreeIds), '?'));
        // Delete every closure link that reaches a subtree node from outside the subtree.
        $this->db->execute(
            "DELETE FROM category_closure WHERE descendant_id IN ($placeholders) AND ancestor_id NOT IN ($placeholders)",
            array_merge($subtreeIds, $subtreeIds)
        );
        if ($newParentId === null) {
            return;
        }
        $newAncestors = $this->db->fetchAll(
            'SELECT ancestor_id, depth FROM category_closure WHERE descendant_id = ?',
            [$newParentId]
        );
        // depths within subtree relative to $id
        $depthInSubtree = [];
        foreach ($subtree as $s) {
            $depthInSubtree[(int) $s['descendant_id']] = (int) $s['depth'];
        }
        foreach ($newAncestors as $a) {
            foreach ($subtreeIds as $desc) {
                $this->db->execute(
                    'INSERT INTO category_closure (ancestor_id, descendant_id, depth) VALUES (?, ?, ?)',
                    [(int) $a['ancestor_id'], $desc, (int) $a['depth'] + 1 + ($depthInSubtree[$desc] ?? 0)]
                );
            }
        }
    }

    public function delete(int $id): void
    {
        $cat = $this->find($id);
        if ($cat === null) {
            throw new NotFoundException('Category not found.');
        }
        if ($this->hasChildren($id)) {
            throw new ValidationException('Cannot delete a category that still has child categories.');
        }
        if ($this->hasArticles($id)) {
            throw new ValidationException('Cannot delete a category that still has articles.');
        }
        $this->db->transaction(function () use ($id): void {
            $this->db->execute('DELETE FROM category_closure WHERE descendant_id = ? OR ancestor_id = ?', [$id, $id]);
            $this->db->execute('DELETE FROM categories WHERE id = ?', [$id]);
        });
    }

    /** @return list<array<string, mixed>> root first, then children, self last */
    public function breadcrumbs(int $id): array
    {
        return $this->db->fetchAll(
            'SELECT c.*, cl.depth FROM categories c '
            . 'JOIN category_closure cl ON cl.ancestor_id = c.id '
            . 'WHERE cl.descendant_id = ? ORDER BY cl.depth DESC',
            [$id]
        );
    }
}
