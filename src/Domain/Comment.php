<?php

declare(strict_types=1);

namespace Kanso\Domain;

use DateTimeImmutable;
use Kanso\Support\Avatar;

final class Comment
{
    public function __construct(
        public readonly int $id,
        public readonly int $issueId,
        public readonly int $userId,
        public readonly string $authorName,
        public readonly string $authorEmail,
        public readonly string $authorAvatar,
        public readonly string $body,
        public readonly DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $editedAt = null
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['issue_id'],
            (int) $row['user_id'],
            $row['author_name'],
            $row['author_email'],
            $row['author_avatar'] ?? 'enso',
            $row['body'],
            new DateTimeImmutable($row['created_at']),
            !empty($row['edited_at']) ? new DateTimeImmutable($row['edited_at']) : null
        );
    }

    public function authorAvatar(int $size = 20): string
    {
        return Avatar::render($this->authorAvatar, $size, $this->authorName);
    }
}
