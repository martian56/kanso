<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Http\Response;

final class InboxController extends Controller
{
    public function index(): Response
    {
        $issues = $this->app->issues()->dueBetween($this->workspaceId(), null, date('Y-m-d', strtotime('+3 days')), 99);

        $sections = ['overdue' => [], 'today' => [], 'soon' => []];

        foreach ($issues as $issue) {
            $sections[$issue->dueState()][] = $issue;
        }

        $selected = null;
        $identifier = $this->request->query('issue');

        if ($identifier !== null) {
            $selected = $this->app->issues()->findByIdentifier($this->workspaceId(), $identifier);
        }

        return $this->view('inbox/index', [
            'title' => 'Inbox',
            'sections' => [
                ['key' => 'overdue', 'label' => 'Overdue', 'issues' => $sections['overdue']],
                ['key' => 'today', 'label' => 'Due today', 'issues' => $sections['today']],
                ['key' => 'soon', 'label' => 'Due in the next 3 days', 'issues' => $sections['soon']],
            ],
            'total' => count($issues),
            'selected' => $selected,
        ]);
    }
}
