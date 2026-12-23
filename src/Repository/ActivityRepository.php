<?php

declare(strict_types=1);

namespace Kanso\Repository;

use Kanso\Core\Database;
use Kanso\Domain\Activity;

final class ActivityRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function log(int $issueId, int $userId, string $action, ?string $oldValue = null, ?string $newValue = null): void
    {
        $this->db->insert(
            'INSERT INTO activities (issue_id, user_id, action, old_value, new_value) VALUES (?, ?, ?, ?, ?)',
            [$issueId, $userId, $action, $oldValue !== null ? mb_substr($oldValue, 0, 255) : null, $newValue !== null ? mb_substr($newValue, 0, 255) : null]
        );
    }

    public function forIssue(int $issueId): array
    {
        $rows = $this->db->select(
            'SELECT a.*, u.name AS actor_name, u.avatar AS actor_avatar FROM activities a
             JOIN users u ON u.id = a.user_id
             WHERE a.issue_id = ?
             ORDER BY a.created_at, a.id',
            [$issueId]
        );

        return array_map(static fn (array $row) => Activity::fromRow($row), $rows);
    }

    public function recentForWorkspace(int $workspaceId, int $limit = 12): array
    {
        $rows = $this->db->select(
            "SELECT a.*, u.name AS actor_name, u.avatar AS actor_avatar, CONCAT(p.identifier, '-', i.number) AS issue_identifier, i.title AS issue_title
             FROM activities a
             JOIN users u ON u.id = a.user_id
             JOIN issues i ON i.id = a.issue_id
             JOIN projects p ON p.id = i.project_id
             WHERE p.workspace_id = ?
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT " . max(1, $limit),
            [$workspaceId]
        );

        return array_map(static fn (array $row) => Activity::fromRow($row), $rows);
    }
}
