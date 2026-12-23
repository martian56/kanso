<?php

declare(strict_types=1);

namespace Kanso\Domain;

final class Role
{
    public const ADMIN = 'admin';
    public const MEMBER = 'member';
    public const VIEWER = 'viewer';

    public const PROTECTED_ADMIN_PERMISSIONS = ['members.manage', 'workspace.manage'];

    public function __construct(
        public readonly int $id,
        public readonly string $slug,
        public readonly string $name,
        public readonly string $description
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self((int) $row['id'], $row['slug'], $row['name'], $row['description']);
    }

    public function isAdmin(): bool
    {
        return $this->slug === self::ADMIN;
    }
}
