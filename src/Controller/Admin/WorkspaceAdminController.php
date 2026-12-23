<?php

declare(strict_types=1);

namespace Kanso\Controller\Admin;

use Kanso\Controller\Controller;
use Kanso\Http\HttpException;
use Kanso\Http\Response;
use Kanso\Support\IssueFilter;

final class WorkspaceAdminController extends Controller
{
    public function index(): Response
    {
        $search = mb_substr((string) $this->request->query('q', ''), 0, 100);

        return $this->view('admin/workspaces', [
            'title' => 'Workspaces',
            'search' => $search,
            'rows' => $this->app->workspaces()->platformList($search),
        ]);
    }

    public function show(): Response
    {
        $workspace = $this->app->workspaces()->find((int) $this->request->param('workspace'))
            ?? throw HttpException::notFound('This workspace does not exist.');

        $filter = new IssueFilter();
        $filter->order = 'updated';

        return $this->view('admin/workspace', [
            'title' => $workspace->name,
            'workspace' => $workspace,
            'members' => $this->app->workspaces()->members($workspace->id),
            'projects' => $this->app->projects()->forWorkspace($workspace->id),
            'summary' => $this->app->insights()->summary($workspace->id, $filter),
            'issues' => $this->app->issues()->search($workspace->id, $filter, 50),
        ]);
    }
}
