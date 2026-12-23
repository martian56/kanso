<?php

declare(strict_types=1);

namespace Kanso\Repository;

use Kanso\Core\Database;
use Kanso\Domain\Role;

final class RoleRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function all(): array
    {
        return array_map(
            static fn (array $row) => Role::fromRow($row),
            $this->db->select('SELECT * FROM roles ORDER BY id')
        );
    }

    public function find(int $id): ?Role
    {
        $row = $this->db->first('SELECT * FROM roles WHERE id = ?', [$id]);

        return $row ? Role::fromRow($row) : null;
    }

    public function findBySlug(string $slug): ?Role
    {
        $row = $this->db->first('SELECT * FROM roles WHERE slug = ?', [$slug]);

        return $row ? Role::fromRow($row) : null;
    }

    public function permissionSlugs(int $roleId): array
    {
        $rows = $this->db->select(
            'SELECT p.slug FROM permissions p
             JOIN role_permissions rp ON rp.permission_id = p.id
             WHERE rp.role_id = ?',
            [$roleId]
        );

        return array_column($rows, 'slug');
    }

    public function permissions(): array
    {
        return $this->db->select('SELECT * FROM permissions ORDER BY id');
    }

    public function matrix(): array
    {
        $matrix = [];

        foreach ($this->db->select('SELECT role_id, permission_id FROM role_permissions') as $row) {
            $matrix[(int) $row['role_id']][(int) $row['permission_id']] = true;
        }

        return $matrix;
    }

    public function memberCounts(): array
    {
        $counts = [];

        foreach ($this->db->select('SELECT role_id, COUNT(*) AS total FROM workspace_members GROUP BY role_id') as $row) {
            $counts[(int) $row['role_id']] = (int) $row['total'];
        }

        return $counts;
    }

    public function syncPermissions(int $roleId, array $permissionIds): void
    {
        $this->db->transaction(function (Database $db) use ($roleId, $permissionIds): void {
            $db->execute('DELETE FROM role_permissions WHERE role_id = ?', [$roleId]);

            foreach (array_unique($permissionIds) as $permissionId) {
                $db->execute(
                    'INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)',
                    [$roleId, (int) $permissionId]
                );
            }
        });
    }
}
