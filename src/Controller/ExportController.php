<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Domain\Issue;
use Kanso\Domain\Label;
use Kanso\Domain\Project;
use Kanso\Http\Response;
use Kanso\Support\IssueFilter;

final class ExportController extends Controller
{
    public function csv(): Response
    {
        [$issues, $project] = $this->filteredIssues();

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['ID', 'Title', 'Project', 'Status', 'Priority', 'Labels', 'Due date', 'Parent', 'Created', 'Updated', 'Completed'], ',', '"', '');

        foreach ($issues as $issue) {
            fputcsv($handle, [
                $issue->identifier(),
                $this->safeCell($issue->title),
                $issue->projectName,
                $issue->status->name,
                $issue->priority->name,
                implode(', ', array_map(static fn (Label $label) => $label->name, $issue->labels())),
                $issue->dueDate?->format('Y-m-d') ?? '',
                $issue->parentIdentifier ?? '',
                $issue->createdAt->format('Y-m-d H:i'),
                $issue->updatedAt->format('Y-m-d H:i'),
                $issue->completedAt?->format('Y-m-d H:i') ?? '',
            ], ',', '"', '');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        $name = 'kanso-' . strtolower($project?->identifier ?? 'issues') . '-' . date('Y-m-d') . '.csv';

        return Response::download($csv, $name, 'text/csv; charset=UTF-8');
    }

    public function printable(): Response
    {
        [$issues, $project, $filter] = $this->filteredIssues();
        $user = $this->user();

        return $this->view('issues/print', [
            'title' => 'Issue summary',
            'issues' => $issues,
            'project' => $project,
            'filter' => $filter,
            'summary' => $this->app->insights()->summary($this->workspaceId(), $filter),
            'byStatus' => $this->app->insights()->byStatus($this->workspaceId(), $filter),
            'user' => $user,
        ], 'layouts/print');
    }

    private function filteredIssues(): array
    {
        $filter = IssueFilter::fromRequest($this->request);
        $project = null;

        if ($this->request->query('project')) {
            $project = $this->app->projects()->findByIdentifier($this->workspaceId(), (string) $this->request->query('project'));
            $filter->projectId = $project?->id;
        }

        return [$this->app->issues()->search($this->workspaceId(), $filter, 5000), $project, $filter];
    }

    private function safeCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
