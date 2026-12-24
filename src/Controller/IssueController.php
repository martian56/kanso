<?php

declare(strict_types=1);

namespace Kanso\Controller;

use Kanso\Domain\Comment;
use Kanso\Domain\Issue;
use Kanso\Domain\Project;
use Kanso\Http\HttpException;
use Kanso\Http\Response;
use Kanso\Support\IssueFilter;
use Kanso\Support\ValidationException;

final class IssueController extends Controller
{
    private const PREFERENCES_KEY = 'issue_view_preferences';
    private const UPDATABLE = ['title', 'description', 'status_id', 'priority_id', 'assignee_id', 'due_date', 'parent_id', 'project_id'];

    public function index(): Response
    {
        return $this->listing(null);
    }

    public function mine(): Response
    {
        return $this->listing(null, true);
    }

    public function project(): Response
    {
        $project = $this->app->projects()->findByIdentifier($this->workspaceId(), $this->request->param('project'))
            ?? throw HttpException::notFound('This project does not exist.');

        if (strtoupper($this->request->param('project')) !== $project->identifier) {
            return $this->redirect('project/' . $project->identifier, $this->request->allQuery());
        }

        return $this->listing($project);
    }

    public function show(): Response
    {
        $issue = $this->findIssue();

        if (strtoupper($this->request->param('issue')) !== $issue->identifier()) {
            return $this->redirect('issue/' . $issue->identifier());
        }

        $timeline = [];

        foreach ($this->app->activities()->forIssue($issue->id) as $activity) {
            $timeline[] = ['type' => 'activity', 'at' => $activity->createdAt, 'item' => $activity];
        }

        foreach ($this->app->comments()->forIssue($issue->id) as $comment) {
            $timeline[] = ['type' => 'comment', 'at' => $comment->createdAt, 'item' => $comment];
        }

        usort($timeline, static fn (array $a, array $b) => $a['at'] <=> $b['at']);

        return $this->view('issues/show', [
            'title' => $issue->identifier() . ' ' . $issue->title,
            'issue' => $issue,
            'children' => $this->app->issues()->children($this->workspaceId(), $issue->id),
            'timeline' => $timeline,
            'parentCandidates' => $issue->childCount === 0 ? $this->app->issues()->parentCandidates($this->workspaceId(), $issue->id) : [],
            'currentUserId' => $this->user()->id,
            'editingCommentId' => (int) ($this->request->query('edit_comment') ?? 0),
        ]);
    }

    public function create(): Response
    {
        $projects = $this->app->projects()->forWorkspace($this->workspaceId());

        if ($projects === []) {
            $this->flash('info', 'Create a project first. Every issue belongs to a project.');

            return $this->redirect('projects/new');
        }

        return $this->view('issues/create', [
            'title' => 'New issue',
            'selectedProjectId' => (int) ($this->request->query('project') ?? 0),
            'parentId' => (int) ($this->request->query('parent') ?? 0),
            'parentCandidates' => $this->app->issues()->parentCandidates($this->workspaceId()),
        ]);
    }

    public function store(): Response
    {
        $input = $this->only([...self::UPDATABLE, 'label_ids']);

        try {
            $issue = $this->app->issueService()->create($this->user(), $this->currentWorkspace(), $input);
        } catch (ValidationException $exception) {
            return $this->invalid($exception->errors(), $this->redirect('issues/new'));
        }

        $url = url('issue/' . $issue->identifier());

        if ($this->request->wantsJson()) {
            return $this->json(['ok' => true, 'message' => "{$issue->identifier()} created", 'url' => $url, 'identifier' => $issue->identifier()]);
        }

        $this->flash('success', "{$issue->identifier()} created.");

        return $this->request->input('create_more') ? $this->redirect('issues/new', ['project' => $issue->projectId]) : Response::redirect($url);
    }

    public function update(): Response
    {
        $issue = $this->findIssue();
        $input = $this->only(self::UPDATABLE);

        if ($this->request->has('labels_submitted')) {
            $input['label_ids'] = $this->request->inputArray('label_ids');
        }

        try {
            $updated = $this->app->issueService()->update($this->user(), $this->currentWorkspace(), $issue, $input);
        } catch (ValidationException $exception) {
            return $this->invalid($exception->errors());
        }

        $moved = $updated->identifier() !== $issue->identifier();
        $url = url('issue/' . $updated->identifier());

        if ($this->request->wantsJson()) {
            return $this->json([
                'ok' => true,
                'message' => $moved ? "Moved to {$updated->identifier()}" : 'Issue updated',
                'redirect' => $moved ? $url : null,
                'issue' => $this->payload($updated),
            ]);
        }

        if ($moved) {
            $this->flash('success', "Issue moved to {$updated->identifier()}.");

            return Response::redirect($url);
        }

        return $this->back('issues');
    }

    public function comment(): Response
    {
        $issue = $this->findIssue();
        $body = trim(str_replace("\r\n", "\n", $this->request->raw('body')));

        if ($body === '') {
            return $this->invalid(['body' => 'Write something before sending the comment.']);
        }

        if (mb_strlen($body) > 5000) {
            return $this->invalid(['body' => 'Comments are limited to 5000 characters.']);
        }

        $this->app->comments()->create($issue->id, $this->user()->id, $body);
        $this->app->issues()->touch($this->workspaceId(), $issue->id);

        return $this->success('Comment added', Response::redirect(url('issue/' . $issue->identifier()) . '#activity'));
    }

    public function archive(): Response
    {
        $issue = $this->findIssue();
        $this->app->issueService()->archive($this->user(), $this->currentWorkspace(), $issue);

        return $this->success("{$issue->identifier()} archived", $this->redirect('issues'));
    }

    public function restore(): Response
    {
        $issue = $this->findIssue();
        $this->app->issueService()->restore($this->user(), $this->currentWorkspace(), $issue);

        return $this->success("{$issue->identifier()} restored", Response::redirect(url('issue/' . $issue->identifier())));
    }

    public function destroy(): Response
    {
        $issue = $this->findIssue();
        $this->app->issueService()->delete($this->currentWorkspace(), $issue);

        return $this->success("{$issue->identifier()} deleted", $this->redirect('issues'));
    }

    private function listing(?Project $project, bool $mine = false): Response
    {
        $session = $this->app->session();
        $filter = IssueFilter::fromRequest($this->request, (array) $session->get(self::PREFERENCES_KEY, []));
        $session->set(self::PREFERENCES_KEY, ['view' => $filter->view, 'group' => $filter->group, 'order' => $filter->order]);
        $filter->projectId = $project?->id;

        if ($mine) {
            $filter->assignee = (string) $this->user()->id;
        }

        $issues = $this->app->issues()->search($this->workspaceId(), $filter);
        $route = match (true) {
            $project !== null => 'project/' . $project->identifier,
            $mine => 'my-issues',
            default => 'issues',
        };

        return $this->view('issues/index', [
            'title' => $project?->name ?? ($mine ? 'My issues' : 'All issues'),
            'mine' => $mine,
            'project' => $project,
            'route' => $route,
            'filter' => $filter,
            'issues' => $issues,
            'groups' => $filter->view === 'board' ? $this->boardColumns($issues) : $this->group($issues, $filter->group),
        ]);
    }

    private function group(array $issues, string $by): array
    {
        $groups = [];

        foreach ($issues as $issue) {
            [$key, $label, $meta] = match ($by) {
                'priority' => ['p' . $issue->priority->id, $issue->priority->name, ['icon' => $issue->priority->icon(), 'order' => $issue->priority->position]],
                'assignee' => ['a' . ($issue->assigneeId ?? 0), $issue->assigneeName ?? 'No assignee', ['avatar' => $issue->assigneeId !== null ? $issue->assigneeAvatar(16) : null, 'order' => $issue->assigneeName === null ? 'zzz' : $issue->assigneeName]],
                'project' => ['j' . $issue->projectId, $issue->projectName, ['color' => $issue->projectColor, 'order' => $issue->projectName, 'project' => $issue->projectId]],
                'none' => ['all', 'All issues', ['order' => 0]],
                default => ['s' . $issue->status->id, $issue->status->name, ['status' => $issue->status, 'order' => $issue->status->position]],
            };

            $groups[$key] ??= ['key' => $key, 'label' => $label, 'meta' => $meta, 'issues' => []];
            $groups[$key]['issues'][] = $issue;
        }

        uasort($groups, static fn (array $a, array $b) => $a['meta']['order'] <=> $b['meta']['order']);

        return array_values($groups);
    }

    private function boardColumns(array $issues): array
    {
        $columns = [];

        foreach ($this->app->statuses()->all() as $status) {
            $columns[$status->id] = ['key' => 's' . $status->id, 'label' => $status->name, 'meta' => ['status' => $status], 'issues' => []];
        }

        foreach ($issues as $issue) {
            $columns[$issue->status->id]['issues'][] = $issue;
        }

        return array_values($columns);
    }

    public function updateComment(): Response
    {
        $issue = $this->findIssue();
        $comment = $this->findComment($issue);

        if ($comment->userId !== $this->user()->id) {
            throw HttpException::forbidden('You can only edit your own comments.');
        }

        $body = trim(str_replace("\r\n", "\n", $this->request->raw('body')));
        $back = Response::redirect(url('issue/' . $issue->identifier(), ['edit_comment' => (string) $comment->id]) . '#comment-' . $comment->id);

        if ($body === '') {
            return $this->invalid(['body' => 'A comment cannot be empty. Delete it instead.'], $back);
        }

        if (mb_strlen($body) > 5000) {
            return $this->invalid(['body' => 'Comments are limited to 5000 characters.'], $back);
        }

        if ($body !== $comment->body) {
            $this->app->comments()->update($issue->id, $comment->id, $body);
        }

        return $this->success('Comment updated', Response::redirect(url('issue/' . $issue->identifier()) . '#comment-' . $comment->id));
    }

    public function deleteComment(): Response
    {
        $issue = $this->findIssue();
        $comment = $this->findComment($issue);

        if ($comment->userId !== $this->user()->id && !$this->app->auth()->can('members.manage')) {
            throw HttpException::forbidden('You can only delete your own comments.');
        }

        $this->app->comments()->delete($issue->id, $comment->id);

        return $this->success('Comment deleted', Response::redirect(url('issue/' . $issue->identifier()) . '#activity'));
    }

    private function findComment(Issue $issue): Comment
    {
        return $this->app->comments()->find($issue->id, (int) $this->request->param('comment'))
            ?? throw HttpException::notFound('This comment does not exist or was deleted.');
    }

    private function findIssue(): Issue
    {
        return $this->app->issues()->findByIdentifier($this->workspaceId(), $this->request->param('issue'))
            ?? throw HttpException::notFound('This issue does not exist or was deleted.');
    }

    private function only(array $keys): array
    {
        $input = [];

        foreach ($keys as $key) {
            if ($key === 'label_ids') {
                $input[$key] = $this->request->inputArray($key);
            } elseif ($this->request->has($key)) {
                $input[$key] = $key === 'description' ? $this->request->raw($key) : $this->request->input($key);
            }
        }

        return $input;
    }

    private function payload(Issue $issue): array
    {
        return [
            'identifier' => $issue->identifier(),
            'title' => $issue->title,
            'status' => ['id' => $issue->status->id, 'name' => $issue->status->name],
            'priority' => ['id' => $issue->priority->id, 'name' => $issue->priority->name],
            'dueDate' => $issue->dueDate?->format('Y-m-d'),
        ];
    }
}
