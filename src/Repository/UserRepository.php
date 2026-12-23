<?php

declare(strict_types=1);

namespace Kanso\Repository;

use Kanso\Core\Database;
use Kanso\Domain\User;
use Kanso\Support\Avatar;

final class UserRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function find(int $id): ?User
    {
        $row = $this->db->first('SELECT * FROM users WHERE id = ?', [$id]);

        return $row ? User::fromRow($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $row = $this->db->first('SELECT * FROM users WHERE email = ?', [mb_strtolower($email)]);

        return $row ? User::fromRow($row) : null;
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        return (bool) $this->db->scalar(
            'SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?',
            [mb_strtolower($email), $exceptId ?? 0]
        );
    }

    public function create(string $name, string $email, string $password): int
    {
        return $this->db->insert(
            'INSERT INTO users (name, email, password_hash, avatar) VALUES (?, ?, ?, ?)',
            [$name, mb_strtolower($email), password_hash($password, PASSWORD_DEFAULT), Avatar::forSeed($email)]
        );
    }

    public function updateAvatar(int $id, string $avatar): void
    {
        $this->db->execute('UPDATE users SET avatar = ? WHERE id = ?', [$avatar, $id]);
    }

    public function updateProfile(int $id, string $name, string $email): void
    {
        $this->db->execute('UPDATE users SET name = ?, email = ? WHERE id = ?', [$name, mb_strtolower($email), $id]);
    }

    public function updatePassword(int $id, string $password): void
    {
        $this->db->execute(
            'UPDATE users SET password_hash = ? WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $id]
        );
    }

    public function rehashIfNeeded(User $user, string $password): void
    {
        if (password_needs_rehash($user->passwordHash, PASSWORD_DEFAULT)) {
            $this->updatePassword($user->id, $password);
        }
    }

    public function touchLogin(int $id): void
    {
        $this->db->execute('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    public function rememberWorkspace(int $id, int $workspaceId): void
    {
        $this->db->execute('UPDATE users SET last_workspace_id = ? WHERE id = ?', [$workspaceId, $id]);
    }

    public function setSuperadmin(int $id, bool $superadmin): void
    {
        $this->db->execute('UPDATE users SET is_superadmin = ? WHERE id = ?', [$superadmin, $id]);
    }

    public function setActive(int $id, bool $active): void
    {
        $this->db->execute('UPDATE users SET is_active = ? WHERE id = ?', [$active, $id]);
    }

    public function countActiveSuperadmins(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM users WHERE is_superadmin = 1 AND is_active = 1');
    }

    public function platformList(string $search = ''): array
    {
        $sql = "SELECT u.*,
                (SELECT COUNT(*) FROM workspace_members wm WHERE wm.user_id = u.id) AS workspace_count,
                (SELECT COUNT(*) FROM issues i WHERE i.creator_id = u.id) AS created_count,
                (SELECT COUNT(*) FROM issues i JOIN statuses s ON s.id = i.status_id
                    WHERE i.assignee_id = u.id AND s.category NOT IN ('completed', 'canceled') AND i.archived_at IS NULL) AS assigned_open
            FROM users u";
        $params = [];

        if ($search !== '') {
            $sql .= ' WHERE u.name LIKE ? OR u.email LIKE ?';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $params = [$like, $like];
        }

        return array_map(static fn (array $row) => [
            'user' => User::fromRow($row),
            'workspaces' => (int) $row['workspace_count'],
            'created' => (int) $row['created_count'],
            'assigned' => (int) $row['assigned_open'],
        ], $this->db->select($sql . ' ORDER BY u.created_at DESC', $params));
    }
}
