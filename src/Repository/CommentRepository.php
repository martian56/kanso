<?php

declare(strict_types=1);

namespace Kanso\Repository;

use Kanso\Core\Database;
use Kanso\Domain\Comment;

final class CommentRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function forIssue(int $issueId): array
    {
        $rows = $this->db->select(
            'SELECT c.*, u.name AS author_name, u.email AS author_email, u.avatar AS author_avatar
             FROM comments c JOIN users u ON u.id = c.user_id
             WHERE c.issue_id = ?
             ORDER BY c.created_at',
            [$issueId]
        );

        return array_map(static fn (array $row) => Comment::fromRow($row), $rows);
    }

    public function find(int $issueId, int $id): ?Comment
    {
        $row = $this->db->first(
            'SELECT c.*, u.name AS author_name, u.email AS author_email, u.avatar AS author_avatar
             FROM comments c JOIN users u ON u.id = c.user_id
             WHERE c.issue_id = ? AND c.id = ?',
            [$issueId, $id]
        );

        return $row ? Comment::fromRow($row) : null;
    }

    public function update(int $issueId, int $id, string $body): void
    {
        $this->db->execute('UPDATE comments SET body = ?, edited_at = NOW() WHERE issue_id = ? AND id = ?', [$body, $issueId, $id]);
    }

    public function delete(int $issueId, int $id): void
    {
        $this->db->execute('DELETE FROM comments WHERE issue_id = ? AND id = ?', [$issueId, $id]);
    }

    public function create(int $issueId, int $userId, string $body): int
    {
        return $this->db->insert('INSERT INTO comments (issue_id, user_id, body) VALUES (?, ?, ?)', [$issueId, $userId, $body]);
    }
}
