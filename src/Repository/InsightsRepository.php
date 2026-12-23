<?php

declare(strict_types=1);

namespace Kanso\Repository;

use DateTimeImmutable;
use Kanso\Core\Database;
use Kanso\Support\IssueFilter;

final class InsightsRepository
{
    private const FROM = ' FROM issues i
        JOIN projects p ON p.id = i.project_id
        JOIN statuses s ON s.id = i.status_id
        JOIN priorities pr ON pr.id = i.priority_id';

    public function __construct(private readonly Database $db)
    {
    }

    public function summary(int $workspaceId, IssueFilter $filter): array
    {
        [$where, $params] = $this->scoped($workspaceId, $filter);

        $row = $this->db->first(
            "SELECT COUNT(*) AS total,
                SUM(s.category IN ('backlog', 'unstarted', 'started')) AS open,
                SUM(s.category = 'started') AS in_progress,
                SUM(s.category = 'completed') AS completed,
                SUM(s.category = 'canceled') AS canceled,
                SUM(i.due_date < CURDATE() AND s.category NOT IN ('completed', 'canceled')) AS overdue,
                AVG(CASE WHEN s.category = 'completed' THEN TIMESTAMPDIFF(HOUR, i.created_at, i.completed_at) END) AS avg_cycle_hours"
            . self::FROM . ' WHERE ' . $where,
            $params
        ) ?? [];

        $total = (int) ($row['total'] ?? 0);
        $completed = (int) ($row['completed'] ?? 0);
        $canceled = (int) ($row['canceled'] ?? 0);
        $scope = $total - $canceled;

        return [
            'total' => $total,
            'open' => (int) ($row['open'] ?? 0),
            'in_progress' => (int) ($row['in_progress'] ?? 0),
            'completed' => $completed,
            'canceled' => $canceled,
            'overdue' => (int) ($row['overdue'] ?? 0),
            'completion_rate' => $scope > 0 ? (int) round($completed / $scope * 100) : 0,
            'avg_cycle_days' => $row['avg_cycle_hours'] !== null ? round((float) $row['avg_cycle_hours'] / 24, 1) : null,
        ];
    }

    public function byStatus(int $workspaceId, IssueFilter $filter): array
    {
        [$where, $params] = $this->scoped($workspaceId, $filter);

        return $this->db->select(
            'SELECT s.id, s.name, s.color, s.category, COUNT(i.id) AS total
             FROM statuses s
             LEFT JOIN (SELECT i.id, i.status_id' . self::FROM . ' WHERE ' . $where . ') i ON i.status_id = s.id
             GROUP BY s.id, s.name, s.color, s.category, s.position
             ORDER BY s.position',
            $params
        );
    }

    public function byPriority(int $workspaceId, IssueFilter $filter): array
    {
        [$where, $params] = $this->scoped($workspaceId, $filter);

        return $this->db->select(
            'SELECT pr.id, pr.name, COUNT(i.id) AS total
             FROM priorities pr
             LEFT JOIN (SELECT i.id, i.priority_id' . self::FROM . ' WHERE ' . $where . ') i ON i.priority_id = pr.id
             GROUP BY pr.id, pr.name, pr.position
             ORDER BY pr.position',
            $params
        );
    }

    public function byProject(int $workspaceId, IssueFilter $filter): array
    {
        [$where, $params] = $this->scoped($workspaceId, $filter);

        return $this->db->select(
            "SELECT p.id, p.name, p.identifier, p.color,
                COUNT(i.id) AS total,
                SUM(s.category = 'completed') AS completed,
                SUM(s.category IN ('backlog', 'unstarted', 'started')) AS open"
            . self::FROM . ' WHERE ' . $where . '
             GROUP BY p.id, p.name, p.identifier, p.color
             ORDER BY total DESC, p.name',
            $params
        );
    }

    public function byLabel(int $workspaceId, IssueFilter $filter): array
    {
        [$where, $params] = $this->scoped($workspaceId, $filter);

        return $this->db->select(
            'SELECT l.id, l.name, l.color, COUNT(i.id) AS total'
            . self::FROM . '
             JOIN issue_labels il ON il.issue_id = i.id
             JOIN labels l ON l.id = il.label_id
             WHERE ' . $where . '
             GROUP BY l.id, l.name, l.color
             ORDER BY total DESC, l.name',
            $params
        );
    }

    public function monthly(int $workspaceId, IssueFilter $filter, int $months = 12): array
    {
        [$where, $params] = $this->scoped($workspaceId, $filter);

        $end = new DateTimeImmutable($filter->createdTo ?? 'first day of this month');
        $end = $end->modify('first day of this month');
        $start = $filter->createdFrom !== null
            ? (new DateTimeImmutable($filter->createdFrom))->modify('first day of this month')
            : $end->modify('-' . ($months - 1) . ' months');

        $buckets = [];

        for ($month = $start; $month <= $end; $month = $month->modify('+1 month')) {
            $buckets[$month->format('Y-m')] = ['label' => $month->format('M Y'), 'created' => 0, 'completed' => 0];
        }

        $created = $this->db->select(
            "SELECT DATE_FORMAT(i.created_at, '%Y-%m') AS month, COUNT(*) AS total" . self::FROM
            . ' WHERE ' . $where . ' GROUP BY month',
            $params
        );

        $completed = $this->db->select(
            "SELECT DATE_FORMAT(i.completed_at, '%Y-%m') AS month, COUNT(*) AS total" . self::FROM
            . ' WHERE ' . $where . " AND s.category = 'completed' AND i.completed_at IS NOT NULL GROUP BY month",
            $params
        );

        foreach ($created as $row) {
            if (isset($buckets[$row['month']])) {
                $buckets[$row['month']]['created'] = (int) $row['total'];
            }
        }

        foreach ($completed as $row) {
            if (isset($buckets[$row['month']])) {
                $buckets[$row['month']]['completed'] = (int) $row['total'];
            }
        }

        return array_values($buckets);
    }

    public function statusCounts(int $workspaceId, ?int $projectId = null): array
    {
        $sql = 'SELECT s.id, s.name, s.color, s.category, COUNT(i.id) AS total
            FROM statuses s
            LEFT JOIN issues i ON i.status_id = s.id AND i.archived_at IS NULL
                AND i.project_id IN (SELECT id FROM projects WHERE workspace_id = ?)';
        $params = [$workspaceId];

        if ($projectId !== null) {
            $sql .= ' AND i.project_id = ?';
            $params[] = $projectId;
        }

        return $this->db->select($sql . ' GROUP BY s.id, s.name, s.color, s.category, s.position ORDER BY s.position', $params);
    }

    public function weeklyCompleted(int $workspaceId): array
    {
        $rows = $this->db->select(
            "SELECT DATE(i.completed_at) AS day, COUNT(*) AS total
             FROM issues i JOIN projects p ON p.id = i.project_id JOIN statuses s ON s.id = i.status_id
             WHERE p.workspace_id = ? AND s.category = 'completed' AND i.completed_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY day",
            [$workspaceId]
        );

        $totals = array_column($rows, 'total', 'day');
        $days = [];

        for ($offset = 6; $offset >= 0; $offset--) {
            $day = new DateTimeImmutable("-{$offset} days");
            $days[] = ['label' => $day->format('D'), 'total' => (int) ($totals[$day->format('Y-m-d')] ?? 0)];
        }

        return $days;
    }

    public function platform(): array
    {
        $totals = $this->db->first(
            'SELECT
                (SELECT COUNT(*) FROM users) AS users,
                (SELECT COUNT(*) FROM workspaces) AS workspaces,
                (SELECT COUNT(*) FROM users WHERE is_active = 1) AS active_users,
                (SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS new_users,
                (SELECT COUNT(*) FROM users WHERE last_login_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS weekly_active,
                (SELECT COUNT(*) FROM projects) AS projects,
                (SELECT COUNT(*) FROM issues) AS issues,
                (SELECT COUNT(*) FROM issues i JOIN statuses s ON s.id = i.status_id WHERE s.category = \'completed\') AS completed,
                (SELECT COUNT(*) FROM comments) AS comments'
        ) ?? [];

        return array_map('intval', $totals);
    }

    public function platformMonthly(int $months = 6): array
    {
        $end = new DateTimeImmutable('first day of this month');
        $start = $end->modify('-' . ($months - 1) . ' months');
        $buckets = [];

        for ($month = $start; $month <= $end; $month = $month->modify('+1 month')) {
            $buckets[$month->format('Y-m')] = ['label' => $month->format('M Y'), 'users' => 0, 'issues' => 0];
        }

        $since = $start->format('Y-m-d');

        foreach ($this->db->select("SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total FROM users WHERE created_at >= ? GROUP BY month", [$since]) as $row) {
            if (isset($buckets[$row['month']])) {
                $buckets[$row['month']]['users'] = (int) $row['total'];
            }
        }

        foreach ($this->db->select("SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total FROM issues WHERE created_at >= ? GROUP BY month", [$since]) as $row) {
            if (isset($buckets[$row['month']])) {
                $buckets[$row['month']]['issues'] = (int) $row['total'];
            }
        }

        return array_values($buckets);
    }

    private function scoped(int $workspaceId, IssueFilter $filter): array
    {
        [$where, $params] = $filter->conditions();
        array_unshift($where, 'i.workspace_id = ?');
        array_unshift($params, $workspaceId);

        return [implode(' AND ', $where), $params];
    }
}
