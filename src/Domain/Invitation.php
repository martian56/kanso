<?php

declare(strict_types=1);

namespace Kanso\Domain;

use DateTimeImmutable;

final class Invitation
{
    public function __construct(
        public readonly int $id,
        public readonly int $workspaceId,
        public readonly string $workspaceName,
        public readonly string $email,
        public readonly Role $role,
        public readonly ?string $invitedByName,
        public readonly DateTimeImmutable $expiresAt,
        public readonly DateTimeImmutable $createdAt
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['workspace_id'],
            $row['workspace_name'],
            $row['email'],
            new Role((int) $row['role_id'], $row['role_slug'], $row['role_name'], $row['role_description'] ?? ''),
            $row['inviter_name'] ?? null,
            new DateTimeImmutable($row['expires_at']),
            new DateTimeImmutable($row['created_at'])
        );
    }

    public function isExpired(): bool
    {
        return $this->expiresAt < new DateTimeImmutable();
    }
}
