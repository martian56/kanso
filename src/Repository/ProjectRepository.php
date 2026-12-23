<?php

declare(strict_types=1);

namespace Kanso\Repository;

use Kanso\Core\Database;
use Kanso\Domain\Project;

final class ProjectRepository
{
    private const SELECT = "SELECT p.*,
            (SELECT COUNT(*) FROM issues i WHERE i.project_id = p.id AND i.archived_at IS NULL) AS issue_count,
            (SELECT COUNT(*) FROM issues i JOIN statuses s ON s.id = i.status_id
                WHERE i.project_id = p.id AND i.archived_at IS NULL AND s.category = 'completed') AS completed_count,
            (SELECT COUNT(*) FROM issues i JOIN statuses s ON s.id = i.status_id
                WHERE i.project_id = p.id AND i.archived_at IS NULL AND s.category NOT IN ('completed', 'canceled')) AS open_count
        FROM projects p";

    public function __construct(private readonly Database $db)
    {
    }

    public function forWorkspace(int $workspaceId): array
    {
        $rows = $this->db->select(self::SELECT . ' WHERE p.workspace_id = ? ORDER BY p.name', [$workspaceId]);

        return array_map(static fn (array $row) => Project::fromRow($row), $rows);
    }

    public function findByIdentifier(int $workspaceId, string $identifier): ?Project
    {
        $row = $this->db->first(self::SELECT . ' WHERE p.workspace_id = ? AND p.identifier = ?', [$workspaceId, strtoupper($identifier)]);

        return $row ? Project::fromRow($row) : null;
    }

    public function find(int $workspaceId, int $id): ?Project
    {
        $row = $this->db->first(self::SELECT . ' WHERE p.workspace_id = ? AND p.id = ?', [$workspaceId, $id]);

        return $row ? Project::fromRow($row) : null;
    }

    public function identifierTaken(int $workspaceId, string $identifier, int $exceptId = 0): bool
    {
        return (bool) $this->db->scalar(
            'SELECT COUNT(*) FROM projects WHERE workspace_id = ? AND identifier = ? AND id <> ?',
            [$workspaceId, strtoupper($identifier), $exceptId]
        );
    }

    public function nameTaken(int $workspaceId, string $name, int $exceptId = 0): bool
    {
        return (bool) $this->db->scalar(
            'SELECT COUNT(*) FROM projects WHERE workspace_id = ? AND name = ? AND id <> ?',
            [$workspaceId, $name, $exceptId]
        );
    }

    public function create(int $workspaceId, string $name, string $identifier, string $color, ?string $description): int
    {
        return $this->db->insert(
            'INSERT INTO projects (workspace_id, name, identifier, color, description) VALUES (?, ?, ?, ?, ?)',
            [$workspaceId, $name, strtoupper($identifier), $color, $description]
        );
    }

    public function update(int $workspaceId, int $id, string $name, string $identifier, string $color, ?string $description): void
    {
        $this->db->execute(
            'UPDATE projects SET name = ?, identifier = ?, color = ?, description = ? WHERE id = ? AND workspace_id = ?',
            [$name, strtoupper($identifier), $color, $description, $id, $workspaceId]
        );
    }

    public function delete(int $workspaceId, int $id): void
    {
        $this->db->transaction(function (Database $db) use ($workspaceId, $id): void {
            $db->execute('UPDATE issues SET parent_id = NULL WHERE project_id = ?', [$id]);
            $db->execute('DELETE FROM projects WHERE id = ? AND workspace_id = ?', [$id, $workspaceId]);
        });
    }

    public function reserveNumber(int $projectId): int
    {
        $number = (int) $this->db->scalar('SELECT next_number FROM projects WHERE id = ? FOR UPDATE', [$projectId]);
        $this->db->execute('UPDATE projects SET next_number = next_number + 1 WHERE id = ?', [$projectId]);

        return $number;
    }
}
