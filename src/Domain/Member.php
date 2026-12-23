<?php

declare(strict_types=1);

namespace Kanso\Domain;

use DateTimeImmutable;

final class Member
{
    public function __construct(
        public readonly User $user,
        public readonly Role $role,
        public readonly DateTimeImmutable $joinedAt,
        public readonly int $assignedOpenCount = 0
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            User::fromRow($row),
            new Role((int) $row['role_id'], $row['role_slug'], $row['role_name'], $row['role_description'] ?? ''),
            new DateTimeImmutable($row['joined_at']),
            (int) ($row['assigned_open'] ?? 0)
        );
    }
}
