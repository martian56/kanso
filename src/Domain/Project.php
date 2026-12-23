<?php

declare(strict_types=1);

namespace Kanso\Domain;

use DateTimeImmutable;

final class Project
{
    public const COLORS = ['#5e6ad2', '#4ea7fc', '#26b5ce', '#4cb782', '#f2c94c', '#f2994a', '#eb5757', '#bb87fc', '#95a2b3'];

    public function __construct(
        public readonly int $id,
        public readonly int $workspaceId,
        public readonly string $name,
        public readonly string $identifier,
        public readonly string $color,
        public readonly ?string $description,
        public readonly DateTimeImmutable $createdAt,
        public readonly int $issueCount = 0,
        public readonly int $completedCount = 0,
        public readonly int $openCount = 0
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['workspace_id'],
            $row['name'],
            $row['identifier'],
            $row['color'],
            $row['description'],
            new DateTimeImmutable($row['created_at']),
            (int) ($row['issue_count'] ?? 0),
            (int) ($row['completed_count'] ?? 0),
            (int) ($row['open_count'] ?? 0)
        );
    }

    public static function suggestIdentifier(string $name): string
    {
        $ascii = strtoupper((string) preg_replace('/[^A-Za-z0-9 ]/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: $name));
        $words = array_values(array_filter(explode(' ', $ascii)));

        if ($words === []) {
            return 'PRJ';
        }

        if (count($words) === 1) {
            return substr($words[0], 0, 3);
        }

        return substr(implode('', array_map(static fn (string $word) => $word[0], $words)), 0, 5);
    }

    public function progress(): int
    {
        return $this->issueCount === 0 ? 0 : (int) round($this->completedCount / $this->issueCount * 100);
    }
}
