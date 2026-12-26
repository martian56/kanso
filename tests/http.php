<?php

declare(strict_types=1);

require_once __DIR__ . '/lib.php';

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8100', '/');
$t = new TestRun();
$redirectsTo = static fn (array $response, string $route): bool => in_array($response['status'], [302, 303], true)
    && str_contains(urldecode($response['location']), 'r=' . $route);

$t->section('Guests');
$guest = new Browser($base);
$login = $guest->get('login');
$t->same('the login page loads', 200, $login['status']);
$t->same('pages cannot be framed', 'DENY', $login['headers']['x-frame-options'][0] ?? null);
$t->same('content types are not sniffed', 'nosniff', $login['headers']['x-content-type-options'][0] ?? null);
$t->check('the login form has a CSRF token', str_contains($login['body'], 'name="_token"'));
$t->check('the dashboard sends guests to the login page', $redirectsTo($guest->get('dashboard'), 'login'));
$t->check('an issue page sends guests to the login page', $redirectsTo($guest->get('issue/STU-2'), 'login'));
$t->same('an unknown page is a 404', 404, $guest->get('no-such-page')['status']);
$head = $guest->head('login');
$t->same('HEAD on the login page is a 200', 200, $head['status']);
$t->same('HEAD sends no body', '', $head['body']);
$t->same('GET on a POST-only route is a 405', 405, $guest->get('logout')['status']);
$t->same('a POST without a CSRF token is refused', 419, $guest->post('login', ['email' => 'demo@kanso.test', 'password' => 'KansoDemo2026'])['status']);
$t->same('a POST with a forged CSRF token is refused', 419, $guest->post('login', ['_token' => str_repeat('a', 64), 'email' => 'demo@kanso.test', 'password' => 'KansoDemo2026'])['status']);

$t->section('Logging in');
$wrong = new Browser($base);
$t->check('a wrong password goes back to the login page', $redirectsTo($wrong->login('demo@kanso.test', 'wrong-password'), 'login'));
$t->check('the error message is shown', str_contains($wrong->get('login')['body'], 'The email or password is incorrect.'));
$t->check('after a wrong password the dashboard is still closed', $redirectsTo($wrong->get('dashboard'), 'login'));

$demo = new Browser($base);
$t->check('the demo user can log in', $redirectsTo($demo->login('demo@kanso.test', 'KansoDemo2026'), 'dashboard'));
$dashboard = $demo->get('dashboard');
$t->same('the dashboard loads after login', 200, $dashboard['status']);
$t->check('the dashboard shows the user name', str_contains($dashboard['body'], 'Demo Student'));
$t->check('the login page sends a logged in user to the dashboard', $redirectsTo($demo->get('login'), 'dashboard'));

foreach (['issues', 'issues&view=board', 'my-issues', 'inbox', 'insights', 'projects', 'labels', 'members', 'settings', 'search', 'issue/STU-2', 'issues/new'] as $page) {
    [$route, $extra] = array_pad(explode('&', $page, 2), 2, '');
    parse_str($extra, $query);
    $t->same("?r={$page} loads", 200, $demo->get($route, $query)['status']);
}

$t->section('Registration');
$suffix = bin2hex(random_bytes(4));
$newcomer = new Browser($base);
$registered = $newcomer->post('register', [
    'name' => 'Test Newcomer',
    'email' => "newcomer-{$suffix}@kanso.test",
    'workspace' => 'Newcomer space',
    'password' => 'NewcomerPass1',
    'password_confirmation' => 'NewcomerPass1',
], 'register');
$t->check('registering logs the user in and asks for a first project', $redirectsTo($registered, 'projects/new'));
$t->check('an empty workspace sends the dashboard to the first project form', $redirectsTo($newcomer->get('dashboard'), 'projects/new'));
$t->check('the new user gets their own workspace', str_contains($newcomer->get('projects/new')['body'], 'Newcomer space'));
$t->check('a duplicate email is refused', $redirectsTo((new Browser($base))->post('register', [
    'name' => 'Copy',
    'email' => 'demo@kanso.test',
    'password' => 'Whatever123',
    'password_confirmation' => 'Whatever123',
], 'register'), 'register'));
$t->same('the newcomer cannot open an issue of the demo workspace', 404, $newcomer->get('issue/STU-2')['status']);
$t->same('the newcomer is not a platform admin', 403, $newcomer->get('admin')['status']);
$t->check('the demo issues do not appear in the newcomer\'s list', !str_contains($newcomer->get('issues')['body'], 'Final project: Kanso task manager'));

$mismatch = new Browser($base);
$t->check('passwords that do not match are refused', $redirectsTo($mismatch->post('register', [
    'name' => 'Mismatch',
    'email' => "mismatch-{$suffix}@kanso.test",
    'password' => 'FirstPass123',
    'password_confirmation' => 'OtherPass123',
], 'register'), 'register'));

$t->section('Changing the email');
$emailChange = static fn (array $extra) => $newcomer->post('settings/profile', ['name' => 'Test Newcomer', 'email' => "moved-{$suffix}@kanso.test"] + $extra, 'settings');
$emailChange([]);
$t->check('changing the email without the password is refused', str_contains($newcomer->get('settings')['body'], 'Enter your current password to change your email.'));
$emailChange(['current_password' => 'wrong-password']);
$t->check('changing the email with a wrong password is refused', str_contains($newcomer->get('settings')['body'], "newcomer-{$suffix}@kanso.test"));
$emailChange(['current_password' => 'NewcomerPass1']);
$t->check('changing the email with the right password works', str_contains($newcomer->get('settings')['body'], "moved-{$suffix}@kanso.test"));
$newcomer->post('settings/profile', ['name' => 'Test Newcomer Renamed', 'email' => "moved-{$suffix}@kanso.test"], 'settings');
$t->check('changing only the name needs no password', str_contains($newcomer->get('settings')['body'], 'Test Newcomer Renamed'));
$newcomer->post('settings/profile', ['name' => 'Test Newcomer', 'email' => "newcomer-{$suffix}@kanso.test", 'current_password' => 'NewcomerPass1'], 'settings');

$t->section('Workspace isolation over HTTP');
$t->same('the demo user cannot open Leyla\'s private issue', 404, $demo->get('issue/PER-1')['status']);
$t->check('Leyla\'s private issue does not show up in search', !str_contains($demo->get('issues', ['q' => 'Private note'])['body'], 'Private note that must never leak'));
$t->check('Leyla\'s private issue is not in the CSV export', !str_contains($demo->get('issues/export')['body'], 'Private note that must never leak'));

$t->section('Issues');
$form = $demo->get('issues/new');
preg_match('/<select id="project_id" name="project_id"[^>]*>.*?<option value="(\d+)"/s', $form['body'], $project);
$projectId = $project[1] ?? '';
$t->check('the new issue form lists projects', $projectId !== '');

$title = '<script>alert("kanso")</script> Test issue ' . $suffix;
$created = $demo->post('issues', ['title' => $title, 'project_id' => $projectId, 'priority_id' => '2', 'description' => 'Made by the HTTP tests'], 'issues/new');
$t->check('creating an issue redirects to it', in_array($created['status'], [302, 303], true) && str_contains(urldecode($created['location']), 'r=issue/'));
preg_match('/r=issue\/([A-Z0-9]+-\d+)/', urldecode($created['location']), $identifier);
$identifier = $identifier[1] ?? '';
$issuePage = $demo->get('issue/' . $identifier);
$t->same('the new issue page loads', 200, $issuePage['status']);
$t->check('the title is escaped on the issue page', str_contains($issuePage['body'], '&lt;script&gt;alert(&quot;kanso&quot;)&lt;/script&gt;'));
$t->check('the raw script tag is never printed', !str_contains($issuePage['body'], '<script>alert("kanso")</script>'));

$empty = $demo->post('issues', ['title' => '   ', 'project_id' => $projectId], 'issues/new');
$t->check('an issue without a title is refused', $redirectsTo($empty, 'issues/new'));

$t->check('a comment can be added', in_array($demo->post('issue/' . $identifier . '/comments', ['body' => 'First comment ' . $suffix], 'issue/' . $identifier)['status'], [302, 303], true));
$t->check('the comment is shown on the issue', str_contains($demo->get('issue/' . $identifier)['body'], 'First comment ' . $suffix));
$demo->post('issue/' . $identifier . '/comments', ['body' => 'Docs: https://www.php.net/manual/en/book.pdo.php.'], 'issue/' . $identifier);
$t->check('links in comments are clickable', str_contains($demo->get('issue/' . $identifier)['body'], '<a href="https://www.php.net/manual/en/book.pdo.php" target="_blank" rel="noopener noreferrer nofollow">'));

$issueHtml = $demo->get('issue/' . $identifier)['body'];
preg_match('/id="comment-(\d+)"/', $issueHtml, $commentMatch);
$commentId = $commentMatch[1] ?? '0';
$commentRoute = 'issue/' . $identifier . '/comment/' . $commentId;
$demo->post($commentRoute, ['body' => 'First comment, edited ' . $suffix], 'issue/' . $identifier);
$edited = $demo->get('issue/' . $identifier)['body'];
$t->check('the author can edit a comment', str_contains($edited, 'First comment, edited ' . $suffix));
$t->check('an edited comment is marked as edited', str_contains($edited, 'class="comment-edited"'));
$demo->post($commentRoute, ['body' => '   '], 'issue/' . $identifier);
$t->check('a comment cannot be emptied by editing', str_contains($demo->get('issue/' . $identifier)['body'], 'First comment, edited ' . $suffix));

$leyla = new Browser($base);
$leyla->login('leyla@kanso.test', 'KansoTeam2026');
preg_match_all('~<form[^>]*r=workspace/switch.*?</form>~s', $leyla->get('dashboard')['body'] . $leyla->get('settings')['body'], $switchForms);
foreach ($switchForms[0] as $form) {
    if (str_contains($form, 'UFAZ Study Group') && preg_match('/name="workspace_id" value="(\d+)"/', $form, $ws)) {
        $leyla->post('workspace/switch', ['workspace_id' => $ws[1]], 'settings');
        break;
    }
}
$t->same('a member cannot edit someone else\'s comment', 403, $leyla->post($commentRoute, ['body' => 'hijacked'], 'issue/' . $identifier)['status']);
$t->same('a member cannot delete someone else\'s comment', 403, $leyla->post($commentRoute . '/delete', [], 'issue/' . $identifier)['status']);
$leyla->post('issue/' . $identifier . '/comments', ['body' => 'Leyla was here ' . $suffix], 'issue/' . $identifier);
preg_match('/id="comment-(\d+)"(?:(?!id="comment-).)*Leyla was here/s', $demo->get('issue/' . $identifier)['body'], $leylaComment);
$demo->post('issue/' . $identifier . '/comment/' . ($leylaComment[1] ?? '0') . '/delete', [], 'issue/' . $identifier);
$t->check('an admin can delete a member\'s comment', !str_contains($demo->get('issue/' . $identifier)['body'], 'Leyla was here ' . $suffix));
$demo->post($commentRoute . '/delete', [], 'issue/' . $identifier);
$t->check('the author can delete their comment', !str_contains($demo->get('issue/' . $identifier)['body'], 'First comment, edited ' . $suffix));

$csv = $demo->get('issues/export');
$t->same('the export is served', 200, $csv['status']);
$t->check('the export is a CSV file', str_starts_with($csv['type'], 'text/csv'));
$t->check('the export contains the new issue', str_contains($csv['body'], 'Test issue ' . $suffix));

$t->check('an issue can be archived', in_array($demo->post('issue/' . $identifier . '/archive', [], 'issue/' . $identifier)['status'], [302, 303], true));
$t->check('an archived issue leaves the main list', !str_contains($demo->get('issues')['body'], 'Test issue ' . $suffix));
$t->check('an archived issue is in the archive', str_contains($demo->get('issues', ['scope' => 'archived'])['body'], 'Test issue ' . $suffix));
$t->check('an archived issue can be deleted', in_array($demo->post('issue/' . $identifier . '/delete', [], 'issue/' . $identifier)['status'], [302, 303], true));
$t->same('a deleted issue is gone', 404, $demo->get('issue/' . $identifier)['status']);

$t->section('Renaming a project key');
$home = $demo->get('project/HOM/edit');
preg_match('/name="color"[^>]*value="(#[0-9a-fA-F]{6})"[^>]*checked|value="(#[0-9a-fA-F]{6})"[^>]*name="color"[^>]*checked/', $home['body'], $color);
$homeColor = $color[1] ?? ($color[2] ?? '#f2994a');
$demo->post('project/HOM', ['name' => 'Home', 'identifier' => 'HME', 'color' => $homeColor, 'description' => 'Apartment, bills and chores'], 'project/HOM/edit');
$t->check('the new key works', $demo->get('issue/HME-1')['status'] === 200);
$t->check('an old issue link redirects to the new key', $redirectsTo($demo->get('issue/HOM-1'), 'issue/HME-1'));
$t->check('an old project link redirects to the new key', $redirectsTo($demo->get('project/HOM'), 'project/HME'));
$t->check('searching the old ID still finds the issue', str_contains($demo->get('issues', ['q' => 'HOM-1'])['body'], 'HME-1'));
$demo->post('project/HME', ['name' => 'Home', 'identifier' => 'HOM', 'color' => $homeColor, 'description' => 'Apartment, bills and chores'], 'project/HME/edit');
$t->same('renaming back makes the original key work again', 200, $demo->get('issue/HOM-1')['status']);
$t->check('and the temporary key now redirects back', $redirectsTo($demo->get('issue/HME-1'), 'issue/HOM-1'));
$t->same('an old key from another workspace never resolves', 404, $newcomer->get('issue/HOM-1')['status']);

$t->section('Login throttling');
$throttled = new Browser($base);
for ($i = 0; $i < 5; $i++) {
    $throttled->login("newcomer-{$suffix}@kanso.test", 'wrong-password');
}
$throttled->login("newcomer-{$suffix}@kanso.test", 'NewcomerPass1');
$t->check('the user is told to wait', str_contains($throttled->get('login')['body'], 'Too many failed attempts'));
$t->check('after 5 failures even the right password is refused', $redirectsTo($throttled->get('dashboard'), 'login'));

$t->section('Changing the password signs out other sessions');
$first = new Browser($base);
$first->post('register', ['name' => 'Two Sessions', 'email' => "sessions-{$suffix}@kanso.test", 'workspace' => 'Sessions space', 'password' => 'SessionPass1', 'password_confirmation' => 'SessionPass1'], 'register');
$second = new Browser($base);
$second->login("sessions-{$suffix}@kanso.test", 'SessionPass1');
$t->same('both sessions are logged in', [200, 200], [$first->get('settings')['status'], $second->get('settings')['status']]);
$second->post('settings/password', ['current_password' => 'SessionPass1', 'password' => 'SessionPass2', 'password_confirmation' => 'SessionPass2'], 'settings');
$t->same('the session that changed the password stays logged in', 200, $second->get('settings')['status']);
$t->check('the other session is logged out', $redirectsTo($first->get('settings'), 'login'));
$t->check('the new password works', $redirectsTo((new Browser($base))->login("sessions-{$suffix}@kanso.test", 'SessionPass2'), 'projects/new') || $redirectsTo((new Browser($base))->login("sessions-{$suffix}@kanso.test", 'SessionPass2'), 'dashboard'));
$t->section('Password reset');
$resetter = new Browser($base);
$resetter->post('register', ['name' => 'Reset Person', 'email' => "reset-{$suffix}@kanso.test", 'workspace' => 'Reset space', 'password' => 'ResetFirst1', 'password_confirmation' => 'ResetFirst1'], 'register');
$resetter->post('logout', [], 'settings');
$guestReset = new Browser($base);
$sent = $guestReset->post('forgot-password', ['email' => "reset-{$suffix}@kanso.test"], 'forgot-password');
$t->check('asking for a reset link redirects to the confirmation', $redirectsTo($sent, 'forgot-password'));
$unknown = $guestReset->post('forgot-password', ['email' => "nobody-{$suffix}@kanso.test"], 'forgot-password');
$t->same('an unknown email gets the same answer', $sent['location'], $unknown['location']);
$mailLog = sys_get_temp_dir() . '/kanso-mail.log';
$link = null;
for ($i = 0; $i < 20 && $link === null; $i++) {
    usleep(250000);
    $log = is_readable($mailLog) ? (string) file_get_contents($mailLog) : '';
    if (preg_match_all('~r=reset-password&(?:amp;)?token=([a-f0-9]{64})~', $log, $found) && str_contains($log, "reset-{$suffix}@kanso.test")) {
        $link = end($found[1]);
    }
}
$t->check('the reset email is sent', $link !== null);
if ($link !== null) {
    preg_match('/name="_token" value="([^"]+)"/', $guestReset->get('reset-password', ['token' => $link])['body'], $resetToken);
    $reset = $guestReset->post('reset-password', ['_token' => $resetToken[1] ?? '', 'token' => $link, 'password' => 'ResetSecond2', 'password_confirmation' => 'ResetSecond2']);
    $t->check('the reset link changes the password', $redirectsTo($reset, 'login'));
    $t->check('the new password logs in', $redirectsTo((new Browser($base))->login("reset-{$suffix}@kanso.test", 'ResetSecond2'), 'dashboard'));
    $t->check('the link works only once', !str_contains($guestReset->get('reset-password', ['token' => $link])['body'], 'name="password_confirmation"'));
}

$t->section('Logging out');
$t->check('logging out redirects', in_array($demo->post('logout', [], 'dashboard')['status'], [302, 303], true));
$t->check('after logout the dashboard is closed again', $redirectsTo($demo->get('dashboard'), 'login'));

$t->finish();
