<?php

declare(strict_types=1);

namespace Kanso\Support;

use DateTimeImmutable;
use Kanso\Core\Database;
use Kanso\Http\Request;

final class IssueFilter
{
    public const SCOPES = ['active' => 'Active', 'backlog' => 'Backlog', 'all' => 'All issues', 'archived' => 'Archived'];
    public const ORDERS = ['priority' => 'Priority', 'updated' => 'Last updated', 'created' => 'Created', 'due' => 'Due date', 'title' => 'Title'];
    public const GROUPS = ['status' => 'Status', 'priority' => 'Priority', 'assignee' => 'Assignee', 'project' => 'Project', 'none' => 'No grouping'];
    public const DUE_OPTIONS = ['overdue' => 'Overdue', 'today' => 'Due today', 'week' => 'Due this week', 'none' => 'No due date'];

    public string $scope = 'all';
    public string $order = 'priority';
    public string $group = 'status';
    public string $view = 'list';
    public ?int $projectId = null;
    public array $statusIds = [];
    public array $priorityIds = [];
    public array $labelIds = [];
    public ?string $assignee = null;
    public string $due = '';
    public ?string $createdFrom = null;
    public ?string $createdTo = null;
    public string $search = '';

    public static function fromRequest(Request $request, array $preferences = []): self
    {
        $filter = new self();
        $filter->scope = self::pick($request->query('scope'), self::SCOPES, 'all');
        $filter->order = self::pick($request->query('order') ?? ($preferences['order'] ?? null), self::ORDERS, 'priority');
        $filter->group = self::pick($request->query('group') ?? ($preferences['group'] ?? null), self::GROUPS, 'status');
        $filter->view = in_array($request->query('view') ?? ($preferences['view'] ?? null), ['list', 'board'], true)
            ? ($request->query('view') ?? $preferences['view'])
            : 'list';
        $filter->statusIds = self::ids($request->queryArray('status'));
        $filter->priorityIds = array_values(array_filter(
            array_map('intval', $request->queryArray('priority')),
            static fn (int $id) => $id >= 0 && $id <= 4
        ));
        $filter->labelIds = self::ids($request->queryArray('label'));
        $assignee = (string) $request->query('assignee', '');
        $filter->assignee = $assignee === 'none' || ctype_digit($assignee) ? $assignee : null;
        $filter->due = array_key_exists((string) $request->query('due'), self::DUE_OPTIONS) ? (string) $request->query('due') : '';
        $filter->createdFrom = self::date($request->query('from'));
        $filter->createdTo = self::date($request->query('to'));
        $filter->search = mb_substr((string) $request->query('q', ''), 0, 100);

        return $filter;
    }

    public function conditions(): array
    {
        $where = [];
        $params = [];

        $where[] = $this->scope === 'archived' ? 'i.archived_at IS NOT NULL' : 'i.archived_at IS NULL';

        if ($this->scope === 'active') {
            $where[] = "s.category IN ('unstarted', 'started')";
        } elseif ($this->scope === 'backlog') {
            $where[] = "s.category = 'backlog'";
        }

        if ($this->projectId !== null) {
            $where[] = 'i.project_id = ?';
            $params[] = $this->projectId;
        }

        if ($this->statusIds !== []) {
            $where[] = 'i.status_id IN (' . Database::placeholders(count($this->statusIds)) . ')';
            array_push($params, ...$this->statusIds);
        }

        if ($this->priorityIds !== []) {
            $where[] = 'i.priority_id IN (' . Database::placeholders(count($this->priorityIds)) . ')';
            array_push($params, ...$this->priorityIds);
        }

        if ($this->assignee === 'none') {
            $where[] = 'i.assignee_id IS NULL';
        } elseif ($this->assignee !== null) {
            $where[] = 'i.assignee_id = ?';
            $params[] = (int) $this->assignee;
        }

        if ($this->labelIds !== []) {
            $where[] = 'EXISTS (SELECT 1 FROM issue_labels il WHERE il.issue_id = i.id AND il.label_id IN ('
                . Database::placeholders(count($this->labelIds)) . '))';
            array_push($params, ...$this->labelIds);
        }

        $openOnly = "s.category NOT IN ('completed', 'canceled')";

        match ($this->due) {
            'overdue' => $where[] = "i.due_date < CURDATE() AND {$openOnly}",
            'today' => $where[] = 'i.due_date = CURDATE()',
            'week' => $where[] = 'i.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)',
            'none' => $where[] = 'i.due_date IS NULL',
            default => null,
        };

        if ($this->createdFrom !== null) {
            $where[] = 'i.created_at >= ?';
            $params[] = $this->createdFrom . ' 00:00:00';
        }

        if ($this->createdTo !== null) {
            $where[] = 'i.created_at <= ?';
            $params[] = $this->createdTo . ' 23:59:59';
        }

        if ($this->search !== '') {
            if (preg_match('/^([A-Za-z0-9]{1,5})-(\d+)$/', $this->search, $match)) {
                $where[] = '((p.identifier = ? OR p.id IN (SELECT a.project_id FROM project_aliases a WHERE a.workspace_id = p.workspace_id AND a.identifier = ?)) AND i.number = ?)';
                $params[] = strtoupper($match[1]);
                $params[] = strtoupper($match[1]);
                $params[] = (int) $match[2];
            } else {
                $where[] = '(i.title LIKE ? OR i.description LIKE ?)';
                $like = '%' . addcslashes($this->search, '%_\\') . '%';
                $params[] = $like;
                $params[] = $like;
            }
        }

        return [$where, $params];
    }

    public function orderBy(): string
    {
        return match ($this->order) {
            'updated' => 'i.updated_at DESC',
            'created' => 'i.created_at DESC',
            'due' => 'i.due_date IS NULL, i.due_date ASC, pr.position ASC',
            'title' => 'i.title ASC',
            default => 'pr.position ASC, i.updated_at DESC',
        };
    }

    public function activeFilterCount(): int
    {
        return count($this->statusIds) + count($this->priorityIds) + count($this->labelIds) + ($this->assignee !== null ? 1 : 0)
            + ($this->due !== '' ? 1 : 0) + ($this->createdFrom !== null ? 1 : 0)
            + ($this->createdTo !== null ? 1 : 0) + ($this->search !== '' ? 1 : 0);
    }

    public function toQuery(array $overrides = []): array
    {
        $query = [
            'scope' => $this->scope === 'all' ? null : $this->scope,
            'view' => $this->view === 'list' ? null : $this->view,
            'order' => $this->order === 'priority' ? null : $this->order,
            'group' => $this->group === 'status' ? null : $this->group,
            'status' => $this->statusIds ? implode(',', $this->statusIds) : null,
            'priority' => $this->priorityIds ? implode(',', $this->priorityIds) : null,
            'label' => $this->labelIds ? implode(',', $this->labelIds) : null,
            'assignee' => $this->assignee,
            'due' => $this->due ?: null,
            'from' => $this->createdFrom,
            'to' => $this->createdTo,
            'q' => $this->search ?: null,
        ];

        return array_filter(array_replace($query, $overrides), static fn ($value) => $value !== null && $value !== '');
    }

    public function toggled(string $key, int $id): array
    {
        $current = match ($key) {
            'status' => $this->statusIds,
            'priority' => $this->priorityIds,
            default => $this->labelIds,
        };

        $next = in_array($id, $current, true)
            ? array_values(array_diff($current, [$id]))
            : [...$current, $id];

        return $this->toQuery([$key => $next ? implode(',', $next) : null]);
    }

    public function withoutFilters(): array
    {
        return array_intersect_key($this->toQuery(), array_flip(['scope', 'view', 'order', 'group']));
    }

    private static function pick(?string $value, array $allowed, string $default): string
    {
        return $value !== null && array_key_exists($value, $allowed) ? $value : $default;
    }

    private static function ids(array $values): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $values), static fn (int $id) => $id > 0)));
    }

    private static function date(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }
}
