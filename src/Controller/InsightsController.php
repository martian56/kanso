<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Http\Response;
use Kanso\Support\IssueFilter;

final class InsightsController extends Controller
{
    public function index(): Response
    {
        $filter = IssueFilter::fromRequest($this->request);
        $project = null;

        if ($this->request->query('project')) {
            $project = $this->app->projects()->findByIdentifier($this->workspaceId(), (string) $this->request->query('project'));
            $filter->projectId = $project?->id;
        }

        $insights = $this->app->insights();
        $byStatus = $insights->byStatus($this->workspaceId(), $filter);
        $byPriority = $insights->byPriority($this->workspaceId(), $filter);
        $byProject = $insights->byProject($this->workspaceId(), $filter);
        $byLabel = $insights->byLabel($this->workspaceId(), $filter);
        $monthly = $insights->monthly($this->workspaceId(), $filter);

        return $this->view('insights/index', [
            'title' => 'Insights',
            'charts' => true,
            'filter' => $filter,
            'selectedProject' => $project,
            'summary' => $insights->summary($this->workspaceId(), $filter),
            'byStatus' => $byStatus,
            'byPriority' => $byPriority,
            'byProject' => $byProject,
            'byLabel' => $byLabel,
            'monthly' => $monthly,
            'chartData' => [
                'status' => [
                    'labels' => array_column($byStatus, 'name'),
                    'values' => array_map('intval', array_column($byStatus, 'total')),
                    'colors' => array_column($byStatus, 'color'),
                ],
                'priority' => [
                    'labels' => array_column($byPriority, 'name'),
                    'values' => array_map('intval', array_column($byPriority, 'total')),
                ],
                'project' => [
                    'labels' => array_column($byProject, 'name'),
                    'completed' => array_map('intval', array_column($byProject, 'completed')),
                    'open' => array_map('intval', array_column($byProject, 'open')),
                    'colors' => array_column($byProject, 'color'),
                ],
                'label' => [
                    'labels' => array_column($byLabel, 'name'),
                    'values' => array_map('intval', array_column($byLabel, 'total')),
                    'colors' => array_column($byLabel, 'color'),
                ],
                'monthly' => [
                    'labels' => array_column($monthly, 'label'),
                    'created' => array_column($monthly, 'created'),
                    'completed' => array_column($monthly, 'completed'),
                ],
            ],
        ]);
    }
}
