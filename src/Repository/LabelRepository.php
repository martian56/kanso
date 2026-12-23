<?php

declare(strict_types=1);

namespace Kanso\Repository;

use Kanso\Core\Database;
use Kanso\Domain\Label;

final class LabelRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function forWorkspace(int $workspaceId): array
    {
        $rows = $this->db->select(
            'SELECT l.*,
                (SELECT COUNT(*) FROM issue_labels il JOIN issues i ON i.id = il.issue_id
                    WHERE il.label_id = l.id AND i.archived_at IS NULL) AS issue_count,
                (SELECT MAX(il.created_at) FROM issue_labels il WHERE il.label_id = l.id) AS last_applied_at
             FROM labels l
             WHERE l.workspace_id = ?
             ORDER BY l.name',
            [$workspaceId]
        );

        return array_map(static fn (array $row) => Label::fromRow($row), $rows);
    }

    public function find(int $workspaceId, int $id): ?Label
    {
        $row = $this->db->first('SELECT * FROM labels WHERE id = ? AND workspace_id = ?', [$id, $workspaceId]);

        return $row ? Label::fromRow($row) : null;
    }

    public function filterOwned(int $workspaceId, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return [];
        }

        $rows = $this->db->select(
            'SELECT * FROM labels WHERE workspace_id = ? AND id IN (' . Database::placeholders(count($ids)) . ') ORDER BY name',
            [$workspaceId, ...$ids]
        );

        return array_map(static fn (array $row) => Label::fromRow($row), $rows);
    }

    public function nameTaken(int $workspaceId, string $name, int $exceptId = 0): bool
    {
        return (bool) $this->db->scalar(
            'SELECT COUNT(*) FROM labels WHERE workspace_id = ? AND name = ? AND id <> ?',
            [$workspaceId, $name, $exceptId]
        );
    }

    public function create(int $workspaceId, string $name, string $color): int
    {
        return $this->db->insert('INSERT INTO labels (workspace_id, name, color) VALUES (?, ?, ?)', [$workspaceId, $name, $color]);
    }

    public function update(int $workspaceId, int $id, string $name, string $color): void
    {
        $this->db->execute('UPDATE labels SET name = ?, color = ? WHERE id = ? AND workspace_id = ?', [$name, $color, $id, $workspaceId]);
    }

    public function delete(int $workspaceId, int $id): void
    {
        $this->db->execute('DELETE FROM labels WHERE id = ? AND workspace_id = ?', [$id, $workspaceId]);
    }

    public function forIssues(array $issueIds): array
    {
        if ($issueIds === []) {
            return [];
        }

        $rows = $this->db->select(
            'SELECT il.issue_id, l.* FROM issue_labels il
             JOIN labels l ON l.id = il.label_id
             WHERE il.issue_id IN (' . Database::placeholders(count($issueIds)) . ')
             ORDER BY l.name',
            $issueIds
        );

        $grouped = [];

        foreach ($rows as $row) {
            $grouped[(int) $row['issue_id']][] = Label::fromRow($row);
        }

        return $grouped;
    }

    public function sync(int $workspaceId, int $issueId, array $labelIds): void
    {
        $existing = array_map('intval', array_column(
            $this->db->select('SELECT label_id FROM issue_labels WHERE issue_id = ?', [$issueId]),
            'label_id'
        ));

        $toRemove = array_diff($existing, $labelIds);
        $toAdd = array_diff($labelIds, $existing);

        if ($toRemove !== []) {
            $this->db->execute(
                'DELETE FROM issue_labels WHERE issue_id = ? AND label_id IN (' . Database::placeholders(count($toRemove)) . ')',
                [$issueId, ...array_values($toRemove)]
            );
        }

        foreach ($toAdd as $labelId) {
            $this->db->execute('INSERT INTO issue_labels (workspace_id, issue_id, label_id) VALUES (?, ?, ?)', [$workspaceId, $issueId, $labelId]);
        }
    }
}
