<?php

declare(strict_types=1);

namespace Kanso\Service;

use DateTimeImmutable;
use Kanso\Core\Database;
use Kanso\Domain\Activity;
use Kanso\Domain\Issue;
use Kanso\Domain\Label;
use Kanso\Domain\User;
use Kanso\Domain\Workspace;
use Kanso\Repository\ActivityRepository;
use Kanso\Repository\IssueRepository;
use Kanso\Repository\LabelRepository;
use Kanso\Repository\PriorityRepository;
use Kanso\Repository\ProjectRepository;
use Kanso\Repository\StatusRepository;
use Kanso\Repository\UserRepository;
use Kanso\Repository\WorkspaceRepository;
use Kanso\Support\ValidationException;

final class IssueService
{
    public const TITLE_MAX = 200;
    public const DESCRIPTION_MAX = 10000;

    public function __construct(
        private readonly Database $db,
        private readonly IssueRepository $issues,
        private readonly ProjectRepository $projects,
        private readonly LabelRepository $labels,
        private readonly StatusRepository $statuses,
        private readonly PriorityRepository $priorities,
        private readonly ActivityRepository $activities,
        private readonly WorkspaceRepository $workspaces,
        private readonly UserRepository $users
    ) {
    }

    public function create(User $actor, Workspace $workspace, array $input): Issue
    {
        $title = $this->validTitle($input['title'] ?? '');
        $description = $this->validDescription($input['description'] ?? '');
        $project = $this->projects->find($workspace->id, (int) ($input['project_id'] ?? 0))
            ?? throw ValidationException::withMessage('project_id', 'Choose a project for the issue.');
        $status = isset($input['status_id']) && $input['status_id'] !== ''
            ? ($this->statuses->find((int) $input['status_id']) ?? throw ValidationException::withMessage('status_id', 'Choose a valid status.'))
            : $this->statuses->defaultForNewIssue();
        $priority = $this->priorities->find((int) ($input['priority_id'] ?? 0))
            ?? throw ValidationException::withMessage('priority_id', 'Choose a valid priority.');
        $dueDate = $this->validDate($input['due_date'] ?? '');
        $parentId = $this->validParent($workspace, (int) ($input['parent_id'] ?? 0), 0);
        $assigneeId = $this->validAssignee($workspace, $input['assignee_id'] ?? null);
        $labelIds = $this->ownedLabelIds($workspace, (array) ($input['label_ids'] ?? []));

        $issueId = $this->db->transaction(function () use ($actor, $workspace, $project, $parentId, $assigneeId, $title, $description, $status, $priority, $dueDate, $labelIds): int {
            $issueId = $this->issues->insert([
                'workspace_id' => $workspace->id,
                'project_id' => $project->id,
                'number' => $this->projects->reserveNumber($project->id),
                'parent_id' => $parentId,
                'creator_id' => $actor->id,
                'assignee_id' => $assigneeId,
                'title' => $title,
                'description' => $description,
                'status_id' => $status->id,
                'priority_id' => $priority->id,
                'due_date' => $dueDate,
                'completed_at' => $status->isCompleted() ? date('Y-m-d H:i:s') : null,
            ]);

            $this->labels->sync($workspace->id, $issueId, $labelIds);
            $this->activities->log($issueId, $actor->id, Activity::CREATED);

            return $issueId;
        });

        return $this->issues->find($workspace->id, $issueId);
    }

    public function update(User $actor, Workspace $workspace, Issue $issue, array $input): Issue
    {
        $changes = [];
        $log = [];

        if (array_key_exists('title', $input)) {
            $title = $this->validTitle($input['title']);

            if ($title !== $issue->title) {
                $changes['title'] = $title;
                $log[] = [Activity::TITLE, $issue->title, $title];
            }
        }

        if (array_key_exists('description', $input)) {
            $description = $this->validDescription($input['description']);

            if ($description !== $issue->description) {
                $changes['description'] = $description;
                $log[] = [Activity::DESCRIPTION, null, null];
            }
        }

        if (array_key_exists('status_id', $input)) {
            $status = $this->statuses->find((int) $input['status_id'])
                ?? throw ValidationException::withMessage('status_id', 'Choose a valid status.');

            if ($status->id !== $issue->status->id) {
                $changes['status_id'] = $status->id;
                $changes['completed_at'] = $status->isCompleted() ? date('Y-m-d H:i:s') : null;
                $log[] = [Activity::STATUS, $issue->status->name, $status->name];
            }
        }

        if (array_key_exists('priority_id', $input)) {
            $priority = $this->priorities->find((int) $input['priority_id'])
                ?? throw ValidationException::withMessage('priority_id', 'Choose a valid priority.');

            if ($priority->id !== $issue->priority->id) {
                $changes['priority_id'] = $priority->id;
                $log[] = [Activity::PRIORITY, $issue->priority->name, $priority->name];
            }
        }

        if (array_key_exists('assignee_id', $input)) {
            $assigneeId = $this->validAssignee($workspace, $input['assignee_id']);

            if ($assigneeId !== $issue->assigneeId) {
                $changes['assignee_id'] = $assigneeId;
                $log[] = [Activity::ASSIGNEE, $issue->assigneeName, $assigneeId !== null ? $this->users->find($assigneeId)?->name : null];
            }
        }

        if (array_key_exists('due_date', $input)) {
            $dueDate = $this->validDate($input['due_date']);

            if ($dueDate !== $issue->dueDate?->format('Y-m-d')) {
                $changes['due_date'] = $dueDate;
                $log[] = [Activity::DUE_DATE, $issue->dueDate?->format('M j, Y'), $dueDate !== null ? (new DateTimeImmutable($dueDate))->format('M j, Y') : null];
            }
        }

        if (array_key_exists('parent_id', $input)) {
            $parentId = $this->validParent($workspace, (int) $input['parent_id'], $issue->id);

            if ($parentId !== $issue->parentId) {
                $changes['parent_id'] = $parentId;
                $parent = $parentId !== null ? $this->issues->find($workspace->id, $parentId) : null;
                $log[] = [Activity::PARENT, $issue->parentIdentifier, $parent?->identifier()];
            }
        }

        $targetProject = null;

        if (array_key_exists('project_id', $input) && (int) $input['project_id'] !== $issue->projectId) {
            $targetProject = $this->projects->find($workspace->id, (int) $input['project_id'])
                ?? throw ValidationException::withMessage('project_id', 'Choose a valid project.');
        }

        $labelChange = null;

        if (array_key_exists('label_ids', $input)) {
            $labels = $this->labels->filterOwned($workspace->id, (array) $input['label_ids']);
            $labelIds = array_map(static fn (Label $label) => $label->id, $labels);
            $current = $issue->labelIds();
            sort($labelIds);
            sort($current);

            if ($labelIds !== $current) {
                $labelChange = $labelIds;
                $log[] = [Activity::LABELS, null, implode(', ', array_map(static fn (Label $label) => $label->name, $labels))];
            }
        }

        if ($changes === [] && $targetProject === null && $labelChange === null) {
            return $issue;
        }

        $this->db->transaction(function () use ($actor, $workspace, $issue, $changes, $targetProject, $labelChange, $log): void {
            if ($targetProject !== null) {
                $changes['project_id'] = $targetProject->id;
                $changes['number'] = $this->projects->reserveNumber($targetProject->id);
                $log[] = [Activity::PROJECT, $issue->identifier(), $targetProject->identifier . '-' . $changes['number']];
            }

            $this->issues->update($workspace->id, $issue->id, $changes);

            if ($labelChange !== null) {
                $this->labels->sync($workspace->id, $issue->id, $labelChange);
                $this->issues->touch($workspace->id, $issue->id);
            }

            foreach ($log as [$action, $old, $new]) {
                $this->activities->log($issue->id, $actor->id, $action, $old, $new);
            }
        });

        return $this->issues->find($workspace->id, $issue->id);
    }

    public function archive(User $actor, Workspace $workspace, Issue $issue): void
    {
        $this->db->transaction(function () use ($actor, $workspace, $issue): void {
            $this->issues->update($workspace->id, $issue->id, ['archived_at' => date('Y-m-d H:i:s')]);
            $this->activities->log($issue->id, $actor->id, Activity::ARCHIVED);
        });
    }

    public function restore(User $actor, Workspace $workspace, Issue $issue): void
    {
        $this->db->transaction(function () use ($actor, $workspace, $issue): void {
            $this->issues->update($workspace->id, $issue->id, ['archived_at' => null]);
            $this->activities->log($issue->id, $actor->id, Activity::RESTORED);
        });
    }

    public function delete(Workspace $workspace, Issue $issue): void
    {
        $this->issues->delete($workspace->id, $issue->id);
    }

    private function validTitle(mixed $value): string
    {
        $title = trim((string) $value);

        if ($title === '') {
            throw ValidationException::withMessage('title', 'Give the issue a title.');
        }

        if (mb_strlen($title) > self::TITLE_MAX) {
            throw ValidationException::withMessage('title', 'The title must be ' . self::TITLE_MAX . ' characters or fewer.');
        }

        return $title;
    }

    private function validDescription(mixed $value): ?string
    {
        $description = trim(str_replace("\r\n", "\n", (string) $value));

        if (mb_strlen($description) > self::DESCRIPTION_MAX) {
            throw ValidationException::withMessage('description', 'The description is too long.');
        }

        return $description === '' ? null : $description;
    }

    private function validDate(mixed $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if (!$date || $date->format('Y-m-d') !== $value || $date->format('Y') < 2000 || $date->format('Y') > 2100) {
            throw ValidationException::withMessage('due_date', 'Enter a valid due date.');
        }

        return $value;
    }

    private function validAssignee(Workspace $workspace, mixed $value): ?int
    {
        $assigneeId = (int) $value;

        if ($assigneeId <= 0) {
            return null;
        }

        if (!$this->workspaces->isMember($workspace->id, $assigneeId)) {
            throw ValidationException::withMessage('assignee_id', 'Issues can only be assigned to members of this workspace.');
        }

        return $assigneeId;
    }

    private function ownedLabelIds(Workspace $workspace, array $ids): array
    {
        return array_map(static fn (Label $label) => $label->id, $this->labels->filterOwned($workspace->id, $ids));
    }

    private function validParent(Workspace $workspace, int $parentId, int $issueId): ?int
    {
        if ($parentId <= 0) {
            return null;
        }

        if ($parentId === $issueId) {
            throw ValidationException::withMessage('parent_id', 'An issue cannot be its own parent.');
        }

        $parent = $this->issues->find($workspace->id, $parentId)
            ?? throw ValidationException::withMessage('parent_id', 'The parent issue does not exist.');

        if ($parent->parentId !== null) {
            throw ValidationException::withMessage('parent_id', 'Sub-issues cannot have their own sub-issues.');
        }

        if ($issueId > 0 && $this->issues->children($workspace->id, $issueId) !== []) {
            throw ValidationException::withMessage('parent_id', 'This issue already has sub-issues, so it cannot become one.');
        }

        return $parent->id;
    }
}
