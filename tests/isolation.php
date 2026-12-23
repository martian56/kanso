<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/src/bootstrap.php';

use Kanso\Auth\Auth;
use Kanso\Core\Config;
use Kanso\Core\Database;
use Kanso\Core\Session;
use Kanso\Repository\ActivityRepository;
use Kanso\Repository\InsightsRepository;
use Kanso\Repository\IssueRepository;
use Kanso\Repository\LabelRepository;
use Kanso\Repository\PriorityRepository;
use Kanso\Repository\ProjectRepository;
use Kanso\Repository\RoleRepository;
use Kanso\Repository\StatusRepository;
use Kanso\Repository\UserRepository;
use Kanso\Repository\WorkspaceRepository;
use Kanso\Service\IssueService;
use Kanso\Service\WorkspaceService;
use Kanso\Support\IssueFilter;
use Kanso\Support\ValidationException;

$config = Config::fromEnvFile(dirname(__DIR__) . '/.env');
date_default_timezone_set($config->get('APP_TIMEZONE', 'UTC'));

ob_start();
$session = new Session();
$session->start(false);

$db = new Database($config);
$users = new UserRepository($db);
$roles = new RoleRepository($db);
$workspaces = new WorkspaceRepository($db);
$projects = new ProjectRepository($db);
$labels = new LabelRepository($db);
$issues = new IssueRepository($db, $labels);
$insights = new InsightsRepository($db);
$service = new IssueService($db, $issues, $projects, $labels, new StatusRepository($db), new PriorityRepository($db), new ActivityRepository($db), $workspaces, $users);
$workspaceService = new WorkspaceService($db, $workspaces, $labels, $roles);

$passed = 0;
$failed = 0;

$check = static function (string $name, bool $condition) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "  pass  {$name}\n";
    } else {
        $failed++;
        echo "  FAIL  {$name}\n";
    }
};

$rejects = static function (callable $attempt): bool {
    try {
        $attempt();

        return false;
    } catch (ValidationException | mysqli_sql_exception) {
        return true;
    }
};

$suffix = bin2hex(random_bytes(4));
$aliceId = $users->create('Isolation Alice', "alice-{$suffix}@kanso.test", 'Password123');
$bobId = $users->create('Isolation Bob', "bob-{$suffix}@kanso.test", 'Password123');
$alice = $users->find($aliceId);
$bob = $users->find($bobId);

$workspaceA = $workspaces->find($workspaceService->create("Tenant A {$suffix}", $aliceId));
$workspaceB = $workspaces->find($workspaceService->create("Tenant B {$suffix}", $bobId));

$projectA = $projects->find($workspaceA->id, $projects->create($workspaceA->id, 'Alpha', 'ALP', '#5e6ad2', null));
$projectB = $projects->find($workspaceB->id, $projects->create($workspaceB->id, 'Beta', 'BET', '#4cb782', null));
$labelA = $labels->forWorkspace($workspaceA->id)[0];
$labelB = $labels->forWorkspace($workspaceB->id)[0];

$issueA = $service->create($alice, $workspaceA, ['title' => 'Secret of A', 'project_id' => $projectA->id, 'priority_id' => 2]);
$issueB = $service->create($bob, $workspaceB, ['title' => 'Secret of B', 'project_id' => $projectB->id, 'priority_id' => 2, 'label_ids' => [$labelB->id]]);

try {
    echo "Reading across workspaces\n";
    $check('project of B is invisible from A', $projects->find($workspaceA->id, $projectB->id) === null);
    $check('project of B is invisible by identifier', $projects->findByIdentifier($workspaceA->id, 'BET') === null);
    $check('issue of B is invisible by id', $issues->find($workspaceA->id, $issueB->id) === null);
    $check('issue of B is invisible by identifier', $issues->findByIdentifier($workspaceA->id, $issueB->identifier()) === null);
    $check('label of B is invisible from A', $labels->find($workspaceA->id, $labelB->id) === null);
    $check('search in A never returns B issues', array_filter($issues->search($workspaceA->id, new IssueFilter()), static fn ($issue) => $issue->id === $issueB->id) === []);
    $check('quick search in A never finds B', $issues->quickSearch($workspaceA->id, 'Secret of B') === []);
    $check('insights of A only count A', $insights->summary($workspaceA->id, new IssueFilter())['total'] === 1);
    $check('workspace list of Alice excludes B', array_filter($workspaces->forUser($aliceId), static fn ($w) => $w->id === $workspaceB->id) === []);
    $check('Alice has no membership in B', $workspaces->membership($aliceId, $workspaceB->id) === null);

    echo "Writing across workspaces\n";
    $check('cannot create an issue in a project of B', $rejects(fn () => $service->create($alice, $workspaceA, ['title' => 'x', 'project_id' => $projectB->id])));
    $check('cannot move an issue to a project of B', $rejects(fn () => $service->update($alice, $workspaceA, $issueA, ['project_id' => $projectB->id])));
    $check('cannot use a parent issue from B', $rejects(fn () => $service->update($alice, $workspaceA, $issueA, ['parent_id' => $issueB->id])));
    $check('cannot assign a user who is not a member', $rejects(fn () => $service->update($alice, $workspaceA, $issueA, ['assignee_id' => $bobId])));
    $updated = $service->update($alice, $workspaceA, $issueA, ['label_ids' => [$labelB->id]]);
    $check('labels of B are silently dropped from A issues', $updated->labelIds() === []);
    $issues->update($workspaceA->id, $issueB->id, ['title' => 'Hacked']);
    $check('scoped UPDATE cannot touch an issue of B', $issues->find($workspaceB->id, $issueB->id)->title === 'Secret of B');
    $issues->delete($workspaceA->id, $issueB->id);
    $check('scoped DELETE cannot remove an issue of B', $issues->find($workspaceB->id, $issueB->id) !== null);

    echo "Database constraints\n";
    $check('FK rejects an issue whose project belongs to another workspace', $rejects(fn () => $db->insert(
        'INSERT INTO issues (workspace_id, project_id, number, title, status_id, priority_id) VALUES (?, ?, 999, ?, 2, 0)',
        [$workspaceA->id, $projectB->id, 'Cross-tenant']
    )));
    $check('FK rejects a label from another workspace on an issue', $rejects(fn () => $db->insert(
        'INSERT INTO issue_labels (workspace_id, issue_id, label_id) VALUES (?, ?, ?)',
        [$workspaceA->id, $issueA->id, $labelB->id]
    )));
    $check('FK rejects a mislabelled issue_labels workspace', $rejects(fn () => $db->insert(
        'INSERT INTO issue_labels (workspace_id, issue_id, label_id) VALUES (?, ?, ?)',
        [$workspaceB->id, $issueA->id, $labelB->id]
    )));

    echo "Session context\n";
    $auth = new Auth($session, $users, $roles, $workspaces);
    $auth->login($alice);
    $check('Alice lands in her own workspace', $auth->workspace()?->id === $workspaceA->id);
    $check('Alice cannot switch into B', $auth->switchTo($workspaceB->id) === null);
    $check('Alice is still in A after the failed switch', $auth->workspace()?->id === $workspaceA->id);
    $check('Alice as admin can manage members of A', $auth->can('members.manage'));

    $viewerRole = $roles->findBySlug('viewer');
    $workspaces->addMember($workspaceB->id, $aliceId, $viewerRole->id);
    $auth->switchTo($workspaceB->id);
    $check('after being invited as viewer, Alice can read B', $auth->can('issues.view'));
    $check('as a viewer, Alice cannot edit issues in B', !$auth->can('issues.update'));
    $check('as a viewer, Alice cannot manage members of B', !$auth->can('members.manage'));
} finally {
    $db->execute('DELETE FROM workspaces WHERE id IN (?, ?)', [$workspaceA->id, $workspaceB->id]);
    $db->execute('DELETE FROM users WHERE id IN (?, ?)', [$aliceId, $bobId]);
}

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
