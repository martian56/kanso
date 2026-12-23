<?php

declare(strict_types=1);

namespace Kanso\Domain;

use DateTimeImmutable;
use Kanso\Support\Avatar;

final class User
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $passwordHash,
        public readonly string $avatar,
        public readonly bool $isSuperadmin,
        public readonly bool $isActive,
        public readonly ?int $lastWorkspaceId,
        public readonly ?DateTimeImmutable $lastLoginAt,
        public readonly DateTimeImmutable $createdAt
    ) {
    }

    public static function fromRow(array $row, string $prefix = ''): self
    {
        return new self(
            (int) $row[$prefix . 'id'],
            $row[$prefix . 'name'],
            $row[$prefix . 'email'],
            $row[$prefix . 'password_hash'] ?? '',
            $row[$prefix . 'avatar'] ?? Avatar::DEFAULT,
            (bool) ($row[$prefix . 'is_superadmin'] ?? false),
            (bool) ($row[$prefix . 'is_active'] ?? true),
            isset($row[$prefix . 'last_workspace_id']) ? (int) $row[$prefix . 'last_workspace_id'] : null,
            !empty($row[$prefix . 'last_login_at']) ? new DateTimeImmutable($row[$prefix . 'last_login_at']) : null,
            new DateTimeImmutable($row[$prefix . 'created_at'] ?? 'now')
        );
    }

    public function firstName(): string
    {
        return explode(' ', trim($this->name))[0];
    }

    public function avatar(int $size = 22): string
    {
        return Avatar::render($this->avatar, $size, $this->name);
    }
}
