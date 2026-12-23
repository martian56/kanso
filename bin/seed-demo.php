<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/src/bootstrap.php';

use Kanso\Core\Config;
use Kanso\Core\Database;
use Kanso\Domain\Role;
use Kanso\Repository\RoleRepository;
use Kanso\Repository\UserRepository;
use Kanso\Repository\WorkspaceRepository;

const DEMO_EMAIL = 'demo@kanso.test';
const DEMO_PASSWORD = 'KansoDemo2026';
const TEAMMATE_EMAIL = 'leyla@kanso.test';
const TEAMMATE_PASSWORD = 'KansoTeam2026';

$config = Config::fromEnvFile(dirname(__DIR__) . '/.env');
date_default_timezone_set($config->get('APP_TIMEZONE', 'UTC'));

$db = new Database($config);
$users = new UserRepository($db);

$workspaces = new WorkspaceRepository($db);
$roles = new RoleRepository($db);

foreach ([DEMO_EMAIL, TEAMMATE_EMAIL] as $email) {
    $existing = $users->findByEmail($email);

    if ($existing !== null) {
        $db->execute('DELETE FROM workspaces WHERE created_by = ?', [$existing->id]);
        $db->execute('DELETE FROM users WHERE id = ?', [$existing->id]);
    }
}

$userId = $users->create('Demo Student', DEMO_EMAIL, DEMO_PASSWORD);
$teammateId = $users->create('Leyla Aliyeva', TEAMMATE_EMAIL, TEAMMATE_PASSWORD);
$db->execute("UPDATE users SET created_at = DATE_SUB(NOW(), INTERVAL 8 MONTH), avatar = 'orbit' WHERE id = ?", [$userId]);
$db->execute("UPDATE users SET created_at = DATE_SUB(NOW(), INTERVAL 7 MONTH), avatar = 'bloom' WHERE id = ?", [$teammateId]);

$workspaceId = $workspaces->create('UFAZ Study Group', $userId, $roles->findBySlug(Role::ADMIN)->id);
$workspaces->addMember($workspaceId, $teammateId, $roles->findBySlug(Role::MEMBER)->id);
$teammateWorkspaceId = $workspaces->create("Leyla's workspace", $teammateId, $roles->findBySlug(Role::ADMIN)->id);
$db->execute('UPDATE workspaces SET created_at = DATE_SUB(NOW(), INTERVAL 8 MONTH) WHERE id = ?', [$workspaceId]);

$labels = [];

foreach (['Bug' => '#eb5757', 'Feature' => '#bb87fc', 'Improvement' => '#4ea7fc', 'Research' => '#26b5ce', 'Errand' => '#f2c94c', 'Exam' => '#f2994a'] as $name => $color) {
    $labels[$name] = $db->insert('INSERT INTO labels (workspace_id, name, color) VALUES (?, ?, ?)', [$workspaceId, $name, $color]);
    $db->insert('INSERT INTO labels (workspace_id, name, color) VALUES (?, ?, ?)', [$teammateWorkspaceId, $name, $color]);
}

$privateProject = $db->insert(
    "INSERT INTO projects (workspace_id, name, identifier, color, description) VALUES (?, 'Personal', 'PER', '#bb87fc', 'Only visible inside Leyla''s workspace')",
    [$teammateWorkspaceId]
);
$db->insert(
    "INSERT INTO issues (workspace_id, project_id, number, creator_id, assignee_id, title, status_id, priority_id) VALUES (?, ?, 1, ?, ?, 'Private note that must never leak', 2, 2)",
    [$teammateWorkspaceId, $privateProject, $teammateId, $teammateId]
);
$db->execute('UPDATE projects SET next_number = 2 WHERE id = ?', [$privateProject]);

$projects = [
    'STU' => ['Studies', '#5e6ad2', 'Courses, assignments and exams for L2 Computer Science'],
    'WRK' => ['Work', '#4cb782', 'Part-time web developer job'],
    'HOM' => ['Home', '#f2994a', 'Apartment, bills and chores'],
    'SHP' => ['Shopping', '#bb87fc', 'Groceries and things to buy'],
];

$projectIds = [];

foreach ($projects as $identifier => [$name, $color, $description]) {
    $projectIds[$identifier] = $db->insert(
        'INSERT INTO projects (workspace_id, name, identifier, color, description, created_at) VALUES (?, ?, ?, ?, ?, DATE_SUB(NOW(), INTERVAL 8 MONTH))',
        [$workspaceId, $name, $identifier, $color, $description]
    );
}

$issues = [
    ['STU', 'Back-End PW 3b: products with mysqli objects', 5, 2, ['Feature'], -40, -33, null],
    ['STU', 'Final project: Kanso task manager', 3, 1, ['Feature'], -14, null, 9],
    ['STU', 'Write the technical report for the final project', 2, 2, ['Research'], -3, null, 12],
    ['STU', 'Revise SQL joins for the database exam', 3, 2, ['Exam'], -10, null, 2],
    ['STU', 'Algorithms homework 6: dynamic programming', 5, 3, [], -60, -52, null],
    ['STU', 'Read chapter 4 of Operating Systems', 1, 4, ['Research'], -20, null, null],
    ['STU', 'Fix the off-by-one bug in the loan schedule (PW 0)', 5, 2, ['Bug'], -95, -93, null],
    ['STU', 'Prepare the networking lab report', 4, 3, [], -6, null, 1],
    ['STU', 'Probability exam', 2, 1, ['Exam'], -25, null, 18],
    ['STU', 'Group presentation slides for Software Engineering', 3, 3, [], -8, null, 0],
    ['STU', 'Install Docker and MySQL for the PHP course', 5, 0, [], -120, -119, null],
    ['STU', 'Linear algebra problem set 5', 6, 4, [], -70, -45, null],
    ['STU', 'Email the professor about the internship form', 2, 3, ['Errand'], -2, null, -2],
    ['STU', 'Back-End quiz: superglobals and classes', 5, 3, ['Exam'], -30, -29, null],
    ['WRK', 'Landing page redesign for the client', 3, 2, ['Feature'], -18, null, 5],
    ['WRK', 'Contact form sends duplicate emails', 4, 1, ['Bug'], -5, null, -1],
    ['WRK', 'Migrate the blog from WordPress', 1, 4, ['Improvement'], -90, null, null],
    ['WRK', 'Weekly timesheet', 2, 3, ['Errand'], -1, null, 3],
    ['WRK', 'Optimize product images for mobile', 5, 3, ['Improvement'], -50, -41, null],
    ['WRK', 'Set up staging environment', 5, 2, [], -150, -140, null],
    ['WRK', 'Write unit tests for the checkout', 2, 3, ['Improvement'], -12, null, 14],
    ['WRK', 'Accessibility audit of the dashboard', 1, 3, ['Research'], -40, null, null],
    ['WRK', 'Fix timezone bug in booking calendar', 5, 1, ['Bug'], -80, -78, null],
    ['WRK', 'Client meeting notes and follow-up', 5, 4, [], -110, -109, null],
    ['HOM', 'Pay the electricity bill', 2, 1, ['Errand'], -4, null, -3],
    ['HOM', 'Renew the internet contract', 2, 2, ['Errand'], -9, null, 6],
    ['HOM', 'Fix the leaking kitchen tap', 3, 2, ['Bug'], -15, null, null],
    ['HOM', 'Deep clean before the parents visit', 5, 3, [], -35, -31, null],
    ['HOM', 'Organise desk and cables', 6, 4, [], -100, -60, null],
    ['HOM', 'Book a dentist appointment', 5, 3, ['Errand'], -65, -62, null],
    ['HOM', 'Sell the old bicycle', 1, 4, [], -45, null, null],
    ['SHP', 'Weekly groceries', 2, 3, ['Errand'], 0, null, 1],
    ['SHP', 'New laptop charger', 5, 2, [], -55, -54, null],
    ['SHP', 'Birthday gift for Leyla', 3, 2, [], -7, null, 4],
    ['SHP', 'Winter jacket', 5, 4, [], -130, -100, null],
    ['SHP', 'Mechanical keyboard', 1, 0, ['Research'], -28, null, null],
    ['SHP', 'Printer ink for the report', 2, 3, ['Errand'], -2, null, 2],
];

$subIssues = [
    'Final project: Kanso task manager' => [
        ['Design the database and ER diagram', 5, 2, -14, -11],
        ['Authentication with password reset email', 5, 1, -12, -6],
        ['Issue list, board and filters', 5, 2, -10, -4],
        ['Insights page with Chart.js', 3, 3, -5, null],
        ['Deploy on Ufazien and test on mobile', 2, 2, -2, null],
    ],
    'Landing page redesign for the client' => [
        ['Wireframes for the hero section', 5, 3, -18, -15],
        ['Implement responsive navigation', 3, 2, -12, null],
        ['Collect testimonials from the client', 2, 4, -9, null],
    ],
];

$comments = [
    'Final project: Kanso task manager' => [
        'Teacher confirmed that jQuery and Chart.js are allowed, React is not.',
        'Remember to keep all filtering in SQL, the charts only draw the numbers PHP sends.',
    ],
    'Contact form sends duplicate emails' => ['Happens only when the user double clicks the submit button. Disable the button after the first click.'],
    'Revise SQL joins for the database exam' => ['Focus on LEFT JOIN vs INNER JOIN and GROUP BY with HAVING.'],
];

$numbers = array_fill_keys(array_keys($projectIds), 1);

$insertIssue = static function (string $identifier, ?int $parentId, string $title, int $statusId, int $priorityId, int $createdDays, ?int $completedDays, ?int $dueDays) use ($db, $projectIds, $workspaceId, $userId, $teammateId, &$numbers): int {
    $creatorId = crc32($title) % 3 === 0 ? $teammateId : $userId;
    $assigneeId = match (crc32($title) % 4) {
        0 => null,
        1 => $teammateId,
        default => $userId,
    };

    $completedAt = $statusId === 5 ? date('Y-m-d H:i:s', strtotime(($completedDays ?? 0) . ' days 15:30')) : null;
    $createdAt = date('Y-m-d H:i:s', strtotime($createdDays . ' days 10:00'));
    $dueDate = $dueDays !== null ? date('Y-m-d', strtotime($dueDays . ' days')) : null;

    $id = $db->insert(
        'INSERT INTO issues (workspace_id, project_id, number, parent_id, creator_id, assignee_id, title, status_id, priority_id, due_date, created_at, updated_at, completed_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$workspaceId, $projectIds[$identifier], $numbers[$identifier]++, $parentId, $creatorId, $assigneeId, $title, $statusId, $priorityId, $dueDate, $createdAt, $completedAt ?? $createdAt, $completedAt]
    );

    $db->insert('INSERT INTO activities (issue_id, user_id, action, created_at) VALUES (?, ?, ?, ?)', [$id, $creatorId, 'created', $createdAt]);

    if ($completedAt !== null) {
        $db->insert(
            'INSERT INTO activities (issue_id, user_id, action, old_value, new_value, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$id, $assigneeId ?? $creatorId, 'status', 'In Progress', 'Done', $completedAt]
        );
    }

    return $id;
};

$descriptions = [
    'Final project: Kanso task manager' => "Linear-style task manager in plain PHP and MySQL.\n\nRequirements: OOP classes, prepared statements, sessions, filters in SQL, Chart.js reports, deployment.",
    'Contact form sends duplicate emails' => 'Reported by the client on Monday. Reproduce on staging first.',
    'Revise SQL joins for the database exam' => 'Chapters 3 to 5 of the lecture notes, plus the exercises from TD 4.',
];

foreach ($issues as [$identifier, $title, $statusId, $priorityId, $labelNames, $createdDays, $completedDays, $dueDays]) {
    $issueId = $insertIssue($identifier, null, $title, $statusId, $priorityId, $createdDays, $completedDays, $dueDays);

    if (isset($descriptions[$title])) {
        $db->execute('UPDATE issues SET description = ? WHERE id = ?', [$descriptions[$title], $issueId]);
    }

    foreach ($labelNames as $labelName) {
        $db->insert('INSERT INTO issue_labels (workspace_id, issue_id, label_id) VALUES (?, ?, ?)', [$workspaceId, $issueId, $labels[$labelName]]);
    }

    foreach ($subIssues[$title] ?? [] as [$subTitle, $subStatus, $subPriority, $subCreated, $subCompleted]) {
        $insertIssue($identifier, $issueId, $subTitle, $subStatus, $subPriority, $subCreated, $subCompleted, null);
    }

    foreach ($comments[$title] ?? [] as $offset => $body) {
        $db->insert(
            'INSERT INTO comments (issue_id, user_id, body, created_at) VALUES (?, ?, ?, ?)',
            [$issueId, $offset % 2 === 0 ? $teammateId : $userId, $body, date('Y-m-d H:i:s', strtotime(($createdDays + 1 + $offset) . ' days 18:00'))]
        );
    }
}

foreach ($numbers as $identifier => $next) {
    $db->execute('UPDATE projects SET next_number = ? WHERE id = ?', [$next, $projectIds[$identifier]]);
}

echo 'Demo workspace ready: ' . DEMO_EMAIL . ' (admin) and ' . TEAMMATE_EMAIL . ' (member), passwords in bin/seed-demo.php' . "\n";
