<?php

declare(strict_types=1);

namespace Kanso\Domain;

use DateTimeImmutable;

final class Activity
{
    public const CREATED = 'created';
    public const STATUS = 'status';
    public const PRIORITY = 'priority';
    public const TITLE = 'title';
    public const DESCRIPTION = 'description';
    public const DUE_DATE = 'due_date';
    public const PROJECT = 'project';
    public const LABELS = 'labels';
    public const PARENT = 'parent';
    public const ASSIGNEE = 'assignee';
    public const ARCHIVED = 'archived';
    public const RESTORED = 'restored';

    public function __construct(
        public readonly int $id,
        public readonly int $issueId,
        public readonly string $actorName,
        public readonly string $actorAvatar,
        public readonly string $action,
        public readonly ?string $oldValue,
        public readonly ?string $newValue,
        public readonly DateTimeImmutable $createdAt,
        public readonly ?string $issueIdentifier = null,
        public readonly ?string $issueTitle = null
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['issue_id'],
            $row['actor_name'],
            $row['actor_avatar'] ?? 'enso',
            $row['action'],
            $row['old_value'],
            $row['new_value'],
            new DateTimeImmutable($row['created_at']),
            $row['issue_identifier'] ?? null,
            $row['issue_title'] ?? null
        );
    }

    public function summary(): string
    {
        return match ($this->action) {
            self::CREATED => 'created the issue',
            self::STATUS => "changed status from {$this->oldValue} to {$this->newValue}",
            self::PRIORITY => "set priority to {$this->newValue}",
            self::TITLE => 'renamed the issue',
            self::DESCRIPTION => 'updated the description',
            self::DUE_DATE => $this->newValue === null ? 'removed the due date' : "set the due date to {$this->newValue}",
            self::PROJECT => "moved the issue from {$this->oldValue} to {$this->newValue}",
            self::LABELS => $this->newValue === null || $this->newValue === '' ? 'removed all labels' : "set labels to {$this->newValue}",
            self::PARENT => $this->newValue === null ? 'removed the parent issue' : "set the parent issue to {$this->newValue}",
            self::ASSIGNEE => $this->newValue === null ? 'removed the assignee' : "assigned the issue to {$this->newValue}",
            self::ARCHIVED => 'archived the issue',
            self::RESTORED => 'restored the issue',
            default => 'updated the issue',
        };
    }

    public function icon(): string
    {
        return match ($this->action) {
            self::CREATED => 'plus',
            self::STATUS => 'status-progress',
            self::PRIORITY => 'priority-high',
            self::LABELS => 'tag',
            self::ASSIGNEE => 'user',
            self::DUE_DATE => 'calendar',
            self::PROJECT => 'box',
            self::ARCHIVED, self::RESTORED => 'archive',
            default => 'pencil',
        };
    }
}
