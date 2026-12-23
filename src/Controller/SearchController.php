<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Domain\Issue;
use Kanso\Http\Response;

final class SearchController extends Controller
{
    public function index(): Response
    {
        $term = mb_substr((string) $this->request->query('q', ''), 0, 100);

        if (mb_strlen($term) < 1) {
            return $this->json(['issues' => []]);
        }

        $issues = $this->app->issues()->quickSearch($this->workspaceId(), $term);

        return $this->json([
            'issues' => array_map(static fn (Issue $issue) => [
                'identifier' => $issue->identifier(),
                'title' => $issue->title,
                'status' => $issue->status->name,
                'statusIcon' => $issue->status->icon(),
                'statusColor' => $issue->status->color,
                'url' => url('issue/' . $issue->identifier()),
            ], $issues),
        ]);
    }
}
