<?php

declare(strict_types=1);

namespace Kanso\Repository;

use Kanso\Core\Database;
use Kanso\Domain\Member;
use Kanso\Domain\Workspace;

final class WorkspaceRepository
{
    private const MEMBERSHIP = 'SELECT w.*, wm.role_id, r.slug AS role_slug, r.name AS role_name, r.description AS role_description,
            (SELECT COUNT(*) FROM workspace_members m WHERE m.workspace_id = w.id) AS member_count
        FROM workspaces w
        JOIN workspace_members wm ON wm.workspace_id = w.id
        JOIN roles r ON r.id = wm.role_id';

    public function __construct(private readonly Database $db)
    {
    }

    public function forUser(int $userId): array
    {
        return array_map(
            static fn (array $row) => Workspace::fromRow($row),
            $this->db->select(self::MEMBERSHIP . ' WHERE wm.user_id = ? ORDER BY w.name', [$userId])
        );
    }

    public function membership(int $userId, int $workspaceId): ?Workspace
    {
        $row = $this->db->first(self::MEMBERSHIP . ' WHERE wm.user_id = ? AND w.id = ?', [$userId, $workspaceId]);

        return $row ? Workspace::fromRow($row) : null;
    }

    public function find(int $id): ?Workspace
    {
        $row = $this->db->first('SELECT * FROM workspaces WHERE id = ?', [$id]);

        return $row ? Workspace::fromRow($row) : null;
    }

    public function create(string $name, int $creatorId, int $adminRoleId): int
    {
        return $this->db->transaction(function (Database $db) use ($name, $creatorId, $adminRoleId): int {
            $workspaceId = $db->insert(
                'INSERT INTO workspaces (name, slug, created_by) VALUES (?, ?, ?)',
                [$name, $this->uniqueSlug(Workspace::slugify($name)), $creatorId]
            );
            $db->insert('INSERT INTO workspace_members (workspace_id, user_id, role_id) VALUES (?, ?, ?)', [$workspaceId, $creatorId, $adminRoleId]);

            return $workspaceId;
        });
    }

    public function rename(int $id, string $name): void
    {
        $this->db->execute('UPDATE workspaces SET name = ? WHERE id = ?', [$name, $id]);
    }

    public function delete(int $id): void
    {
        $this->db->transaction(function (Database $db) use ($id): void {
            $db->execute('UPDATE issues i JOIN projects p ON p.id = i.project_id SET i.parent_id = NULL WHERE p.workspace_id = ?', [$id]);
            $db->execute('UPDATE users SET last_workspace_id = NULL WHERE last_workspace_id = ?', [$id]);
            $db->execute('DELETE FROM workspaces WHERE id = ?', [$id]);
        });
    }

    public function members(int $workspaceId): array
    {
        $rows = $this->db->select(
            "SELECT u.*, wm.role_id, wm.joined_at, r.slug AS role_slug, r.name AS role_name, r.description AS role_description,
                (SELECT COUNT(*) FROM issues i JOIN projects p ON p.id = i.project_id JOIN statuses s ON s.id = i.status_id
                    WHERE i.assignee_id = u.id AND p.workspace_id = wm.workspace_id AND i.archived_at IS NULL
                    AND s.category NOT IN ('completed', 'canceled')) AS assigned_open
             FROM workspace_members wm
             JOIN users u ON u.id = wm.user_id
             JOIN roles r ON r.id = wm.role_id
             WHERE wm.workspace_id = ?
             ORDER BY r.id, u.name",
            [$workspaceId]
        );

        return array_map(static fn (array $row) => Member::fromRow($row), $rows);
    }

    public function isMember(int $workspaceId, int $userId): bool
    {
        return (bool) $this->db->scalar(
            'SELECT COUNT(*) FROM workspace_members WHERE workspace_id = ? AND user_id = ?',
            [$workspaceId, $userId]
        );
    }

    public function addMember(int $workspaceId, int $userId, int $roleId): void
    {
        $this->db->execute(
            'INSERT INTO workspace_members (workspace_id, user_id, role_id) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE role_id = role_id',
            [$workspaceId, $userId, $roleId]
        );
    }

    public function setMemberRole(int $workspaceId, int $userId, int $roleId): void
    {
        $this->db->execute(
            'UPDATE workspace_members SET role_id = ? WHERE workspace_id = ? AND user_id = ?',
            [$roleId, $workspaceId, $userId]
        );
    }

    public function removeMember(int $workspaceId, int $userId): void
    {
        $this->db->transaction(function (Database $db) use ($workspaceId, $userId): void {
            $db->execute(
                'UPDATE issues i JOIN projects p ON p.id = i.project_id SET i.assignee_id = NULL WHERE p.workspace_id = ? AND i.assignee_id = ?',
                [$workspaceId, $userId]
            );
            $db->execute('DELETE FROM workspace_members WHERE workspace_id = ? AND user_id = ?', [$workspaceId, $userId]);
            $db->execute('UPDATE users SET last_workspace_id = NULL WHERE id = ? AND last_workspace_id = ?', [$userId, $workspaceId]);
        });
    }

    public function countAdmins(int $workspaceId): int
    {
        return (int) $this->db->scalar(
            "SELECT COUNT(*) FROM workspace_members wm JOIN roles r ON r.id = wm.role_id WHERE wm.workspace_id = ? AND r.slug = 'admin'",
            [$workspaceId]
        );
    }

    public function platformList(string $search = ''): array
    {
        $sql = 'SELECT w.*, u.name AS creator_name,
                (SELECT COUNT(*) FROM workspace_members m WHERE m.workspace_id = w.id) AS member_count,
                (SELECT COUNT(*) FROM projects p WHERE p.workspace_id = w.id) AS project_count,
                (SELECT COUNT(*) FROM issues i JOIN projects p ON p.id = i.project_id WHERE p.workspace_id = w.id) AS issue_count
            FROM workspaces w
            LEFT JOIN users u ON u.id = w.created_by';
        $params = [];

        if ($search !== '') {
            $sql .= ' WHERE w.name LIKE ? OR w.slug LIKE ?';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $params = [$like, $like];
        }

        return array_map(static fn (array $row) => [
            'workspace' => Workspace::fromRow($row),
            'creator' => $row['creator_name'],
        ], $this->db->select($sql . ' ORDER BY w.created_at DESC', $params));
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base;
        $suffix = 2;

        while ($this->db->scalar('SELECT COUNT(*) FROM workspaces WHERE slug = ?', [$slug])) {
            $slug = substr($base, 0, 26) . '-' . $suffix++;
        }

        return $slug;
    }
}
