<?php

declare(strict_types=1);

namespace Kanso\Domain;

use DateTimeImmutable;

final class Workspace
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $slug,
        public readonly ?int $createdBy,
        public readonly DateTimeImmutable $createdAt,
        public readonly ?Role $role = null,
        public readonly int $memberCount = 0,
        public readonly int $projectCount = 0,
        public readonly int $issueCount = 0
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            $row['name'],
            $row['slug'],
            $row['created_by'] !== null ? (int) $row['created_by'] : null,
            new DateTimeImmutable($row['created_at']),
            isset($row['role_id']) ? new Role((int) $row['role_id'], $row['role_slug'], $row['role_name'], $row['role_description'] ?? '') : null,
            (int) ($row['member_count'] ?? 0),
            (int) ($row['project_count'] ?? 0),
            (int) ($row['issue_count'] ?? 0)
        );
    }

    public static function slugify(string $name): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: $name;
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($ascii)), '-');

        return substr($slug !== '' ? $slug : 'workspace', 0, 30);
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim($this->name), 0, 1)) ?: 'K';
    }

    public function hue(): int
    {
        return crc32($this->slug) % 360;
    }
}
