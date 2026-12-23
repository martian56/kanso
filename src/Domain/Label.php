<?php

declare(strict_types=1);

namespace Kanso\Domain;

use DateTimeImmutable;

final class Label
{
    public const COLORS = ['#5e6ad2', '#4ea7fc', '#26b5ce', '#4cb782', '#f2c94c', '#f2994a', '#eb5757', '#bb87fc', '#95a2b3'];

    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $color,
        public readonly ?DateTimeImmutable $createdAt = null,
        public readonly int $issueCount = 0,
        public readonly ?DateTimeImmutable $lastAppliedAt = null
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            $row['name'],
            $row['color'],
            isset($row['created_at']) ? new DateTimeImmutable($row['created_at']) : null,
            (int) ($row['issue_count'] ?? 0),
            !empty($row['last_applied_at']) ? new DateTimeImmutable($row['last_applied_at']) : null
        );
    }
}
