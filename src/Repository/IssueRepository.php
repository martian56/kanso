<?php

declare(strict_types=1);

namespace Kanso\Repository;

use Kanso\Core\Database;
use Kanso\Domain\Issue;
use Kanso\Support\IssueFilter;

final class IssueRepository
{
    private const SELECT = "SELECT i.*,
            p.name AS project_name, p.identifier AS project_identifier, p.color AS project_color,
            s.id AS status_id, s.name AS status_name, s.category AS status_category, s.color AS status_color, s.position AS status_position,
            pr.id AS priority_id, pr.name AS priority_name, pr.position AS priority_position,
            CONCAT(pp.identifier, '-', parent.number) AS parent_identifier, parent.title AS parent_title,
            assignee.name AS assignee_name, assignee.avatar AS assignee_avatar, creator.name AS creator_name,
            (SELECT COUNT(*) FROM issues c WHERE c.parent_id = i.id AND c.archived_at IS NULL) AS child_count,
            (SELECT COUNT(*) FROM issues c JOIN statuses cs ON cs.id = c.status_id
                WHERE c.parent_id = i.id AND c.archived_at IS NULL AND cs.category = 'completed') AS child_done_count
        FROM issues i
        JOIN projects p ON p.id = i.project_id
        JOIN statuses s ON s.id = i.status_id
        JOIN priorities pr ON pr.id = i.priority_id
        LEFT JOIN issues parent ON parent.id = i.parent_id
        LEFT JOIN projects pp ON pp.id = parent.project_id
        LEFT JOIN users assignee ON assignee.id = i.assignee_id
        LEFT JOIN users creator ON creator.id = i.creator_id";

    public function __construct(private readonly Database $db, private readonly LabelRepository $labels)
    {
    }

    public function search(int $workspaceId, IssueFilter $filter, int $limit = 1000): array
    {
        [$where, $params] = $filter->conditions();
        array_unshift($where, 'i.workspace_id = ?');
        array_unshift($params, $workspaceId);

        $sql = self::SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $filter->orderBy() . ' LIMIT ' . max(1, $limit);

        return $this->hydrate($this->db->select($sql, $params));
    }

    public function findByIdentifier(int $workspaceId, string $identifier): ?Issue
    {
        if (!preg_match('/^([A-Za-z0-9]{1,5})-(\d+)$/', $identifier, $match)) {
            return null;
        }

        $rows = $this->db->select(
            self::SELECT . ' WHERE i.workspace_id = ? AND p.identifier = ? AND i.number = ?',
            [$workspaceId, strtoupper($match[1]), (int) $match[2]]
        );

        if ($rows === []) {
            $rows = $this->db->select(
                self::SELECT . ' WHERE i.workspace_id = ? AND i.project_id = (SELECT a.project_id FROM project_aliases a WHERE a.workspace_id = ? AND a.identifier = ?) AND i.number = ?',
                [$workspaceId, $workspaceId, strtoupper($match[1]), (int) $match[2]]
            );
        }

        return $this->hydrate($rows)[0] ?? null;
    }

    public function find(int $workspaceId, int $id): ?Issue
    {
        return $this->hydrate($this->db->select(self::SELECT . ' WHERE i.workspace_id = ? AND i.id = ?', [$workspaceId, $id]))[0] ?? null;
    }

    public function children(int $workspaceId, int $parentId): array
    {
        return $this->hydrate($this->db->select(
            self::SELECT . ' WHERE i.workspace_id = ? AND i.parent_id = ? AND i.archived_at IS NULL ORDER BY s.position, pr.position',
            [$workspaceId, $parentId]
        ));
    }

    public function parentCandidates(int $workspaceId, int $exceptId = 0): array
    {
        return $this->db->select(
            "SELECT i.id, CONCAT(p.identifier, '-', i.number) AS identifier, i.title
             FROM issues i JOIN projects p ON p.id = i.project_id
             WHERE i.workspace_id = ? AND i.id <> ? AND i.parent_id IS NULL AND i.archived_at IS NULL
             ORDER BY i.updated_at DESC LIMIT 200",
            [$workspaceId, $exceptId]
        );
    }

    public function dueBetween(int $workspaceId, ?string $from, string $to, int $limit = 20): array
    {
        $sql = self::SELECT . " WHERE i.workspace_id = ? AND i.archived_at IS NULL AND s.category NOT IN ('completed', 'canceled')
            AND i.due_date IS NOT NULL AND i.due_date <= ?";
        $params = [$workspaceId, $to];

        if ($from !== null) {
            $sql .= ' AND i.due_date >= ?';
            $params[] = $from;
        }

        return $this->hydrate($this->db->select($sql . ' ORDER BY i.due_date ASC, pr.position ASC LIMIT ' . $limit, $params));
    }

    public function countDueSoon(int $workspaceId, int $days = 3): int
    {
        return (int) $this->db->scalar(
            "SELECT COUNT(*) FROM issues i
             JOIN projects p ON p.id = i.project_id
             JOIN statuses s ON s.id = i.status_id
             WHERE i.workspace_id = ? AND i.archived_at IS NULL AND s.category NOT IN ('completed', 'canceled')
               AND i.due_date IS NOT NULL AND i.due_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)",
            [$workspaceId, $days]
        );
    }

    public function quickSearch(int $workspaceId, string $term, int $limit = 8): array
    {
        $filter = new IssueFilter();
        $filter->search = $term;
        $filter->order = 'updated';

        return $this->search($workspaceId, $filter, $limit);
    }

    public function insert(array $data): int
    {
        return $this->db->insert(
            'INSERT INTO issues (workspace_id, project_id, number, parent_id, creator_id, assignee_id, title, description, status_id, priority_id, due_date, completed_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['workspace_id'],
                $data['project_id'],
                $data['number'],
                $data['parent_id'],
                $data['creator_id'],
                $data['assignee_id'],
                $data['title'],
                $data['description'],
                $data['status_id'],
                $data['priority_id'],
                $data['due_date'],
                $data['completed_at'],
            ]
        );
    }

    public function update(int $workspaceId, int $id, array $fields): void
    {
        if ($fields === []) {
            return;
        }

        $allowed = ['project_id', 'number', 'parent_id', 'assignee_id', 'title', 'description', 'status_id', 'priority_id', 'due_date', 'completed_at', 'archived_at'];
        $fields = array_intersect_key($fields, array_flip($allowed));
        $assignments = implode(', ', array_map(static fn (string $column) => "{$column} = ?", array_keys($fields)));

        $this->db->execute("UPDATE issues SET {$assignments} WHERE id = ? AND workspace_id = ?", [...array_values($fields), $id, $workspaceId]);
    }

    public function touch(int $workspaceId, int $id): void
    {
        $this->db->execute('UPDATE issues SET updated_at = NOW() WHERE id = ? AND workspace_id = ?', [$id, $workspaceId]);
    }

    public function delete(int $workspaceId, int $id): void
    {
        $this->db->execute('DELETE FROM issues WHERE id = ? AND workspace_id = ?', [$id, $workspaceId]);
    }

    private function hydrate(array $rows): array
    {
        $issues = array_map(static fn (array $row) => Issue::fromRow($row), $rows);
        $labels = $this->labels->forIssues(array_map(static fn (Issue $issue) => $issue->id, $issues));

        foreach ($issues as $issue) {
            $issue->setLabels($labels[$issue->id] ?? []);
        }

        return $issues;
    }
}
