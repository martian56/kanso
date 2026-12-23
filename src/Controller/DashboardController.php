<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Http\HttpException;
use Kanso\Http\Response;
use Kanso\Support\IssueFilter;
use Kanso\Support\ValidationException;

final class DashboardController extends Controller
{
    public function home(): Response
    {
        return $this->redirect($this->app->auth()->check() ? 'dashboard' : 'login');
    }

    public function index(): Response
    {
        if ($this->app->projects()->forWorkspace($this->workspaceId()) === []) {
            return $this->redirect('projects/new');
        }

        $filter = IssueFilter::fromRequest($this->request);
        $filter->order = $this->request->query('order') !== null ? $filter->order : 'updated';
        $projectIdentifier = $this->request->query('project');
        $project = $projectIdentifier ? $this->app->projects()->findByIdentifier($this->workspaceId(), $projectIdentifier) : null;
        $filter->projectId = $project?->id;

        $overall = new IssueFilter();
        $today = date('Y-m-d');

        return $this->view('dashboard/index', [
            'title' => 'Dashboard',
            'filter' => $filter,
            'selectedProject' => $project,
            'summary' => $this->app->insights()->summary($this->workspaceId(), $overall),
            'statusCounts' => $this->app->insights()->statusCounts($this->workspaceId()),
            'weekly' => $this->app->insights()->weeklyCompleted($this->workspaceId()),
            'overdue' => $this->app->issues()->dueBetween($this->workspaceId(), null, date('Y-m-d', strtotime('-1 day')), 6),
            'upcoming' => $this->app->issues()->dueBetween($this->workspaceId(), $today, date('Y-m-d', strtotime('+7 days')), 6),
            'issues' => $this->app->issues()->search($this->workspaceId(), $filter, 200),
            'recent' => $this->app->activities()->recentForWorkspace($this->workspaceId(), 8),
        ]);
    }

    public function updateStatus(): Response
    {
        $user = $this->user();
        $issue = $this->app->issues()->find($this->workspaceId(), (int) $this->request->input('issue_id'))
            ?? throw HttpException::notFound('This issue does not exist.');

        try {
            $updated = $this->app->issueService()->update($user, $this->currentWorkspace(), $issue, ['status_id' => $this->request->input('status_id')]);
        } catch (ValidationException $exception) {
            return $this->invalid($exception->errors());
        }

        return $this->success("{$updated->identifier()} moved to {$updated->status->name}", $this->back());
    }
}
