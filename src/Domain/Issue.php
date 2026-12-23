<?php

declare(strict_types=1);

namespace Kanso\Domain;

use DateTimeImmutable;
use Kanso\Support\Avatar;

final class Issue
{
    private array $labels = [];

    public function __construct(
        public readonly int $id,
        public readonly int $projectId,
        public readonly string $projectName,
        public readonly string $projectIdentifier,
        public readonly string $projectColor,
        public readonly int $number,
        public readonly ?int $parentId,
        public readonly ?string $parentIdentifier,
        public readonly ?string $parentTitle,
        public readonly ?int $creatorId,
        public readonly ?string $creatorName,
        public readonly ?int $assigneeId,
        public readonly ?string $assigneeName,
        public readonly ?string $assigneeAvatar,
        public readonly string $title,
        public readonly ?string $description,
        public readonly Status $status,
        public readonly Priority $priority,
        public readonly ?DateTimeImmutable $dueDate,
        public readonly DateTimeImmutable $createdAt,
        public readonly DateTimeImmutable $updatedAt,
        public readonly ?DateTimeImmutable $completedAt,
        public readonly ?DateTimeImmutable $archivedAt,
        public readonly int $childCount,
        public readonly int $childDoneCount
    ) {
    }

    public static function fromRow(array $row): self
    {
        $date = static fn (?string $value) => $value !== null ? new DateTimeImmutable($value) : null;

        return new self(
            (int) $row['id'],
            (int) $row['project_id'],
            $row['project_name'],
            $row['project_identifier'],
            $row['project_color'],
            (int) $row['number'],
            $row['parent_id'] !== null ? (int) $row['parent_id'] : null,
            $row['parent_identifier'] ?? null,
            $row['parent_title'] ?? null,
            isset($row['creator_id']) ? (int) $row['creator_id'] : null,
            $row['creator_name'] ?? null,
            isset($row['assignee_id']) ? (int) $row['assignee_id'] : null,
            $row['assignee_name'] ?? null,
            $row['assignee_avatar'] ?? null,
            $row['title'],
            $row['description'],
            Status::fromRow($row, 'status_'),
            Priority::fromRow($row, 'priority_'),
            $date($row['due_date']),
            new DateTimeImmutable($row['created_at']),
            new DateTimeImmutable($row['updated_at']),
            $date($row['completed_at']),
            $date($row['archived_at']),
            (int) ($row['child_count'] ?? 0),
            (int) ($row['child_done_count'] ?? 0)
        );
    }

    public function assigneeAvatar(int $size = 18): string
    {
        return Avatar::render($this->assigneeAvatar, $size, (string) $this->assigneeName);
    }

    public function identifier(): string
    {
        return $this->projectIdentifier . '-' . $this->number;
    }

    public function setLabels(array $labels): void
    {
        $this->labels = $labels;
    }

    public function labels(): array
    {
        return $this->labels;
    }

    public function labelIds(): array
    {
        return array_map(static fn (Label $label) => $label->id, $this->labels);
    }

    public function isArchived(): bool
    {
        return $this->archivedAt !== null;
    }

    public function dueState(): ?string
    {
        if ($this->dueDate === null || $this->status->isClosed()) {
            return null;
        }

        $today = new DateTimeImmutable('today');
        $days = (int) $today->diff($this->dueDate)->format('%r%a');

        return match (true) {
            $days < 0 => 'overdue',
            $days === 0 => 'today',
            $days <= 3 => 'soon',
            default => 'later',
        };
    }

    public function isOverdue(): bool
    {
        return $this->dueState() === 'overdue';
    }

    public function progress(): ?int
    {
        if ($this->childCount === 0) {
            return null;
        }

        return (int) round($this->childDoneCount / $this->childCount * 100);
    }
}
