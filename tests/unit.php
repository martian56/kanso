<?php

declare(strict_types=1);

require_once __DIR__ . '/lib.php';
require_once dirname(__DIR__) . '/src/bootstrap.php';

use Kanso\Core\Config;
use Kanso\Http\HttpException;
use Kanso\Http\Request;
use Kanso\Http\Router;
use Kanso\Support\Format;
use Kanso\Support\IssueFilter;

$t = new TestRun();

$request = static fn (string $method, string $route, array $query = []): Request => new Request($method, $route, $query, [], []);

$t->section('Config');
$envFile = tempnam(sys_get_temp_dir(), 'kanso-env');
file_put_contents($envFile, implode("\n", [
    '# comment line',
    'DB_HOST=127.0.0.1',
    'DB_PORT = 3306',
    'APP_NAME="Kanso app"',
    "MAIL_FROM_NAME='Kanso'",
    'EMPTY=',
    'URL=https://example.com/?a=b',
    'not a setting',
]));
$config = Config::fromEnvFile($envFile);
unlink($envFile);
$t->same('reads a plain value', '127.0.0.1', $config->get('DB_HOST'));
$t->same('trims spaces around the equals sign', 3306, $config->int('DB_PORT'));
$t->same('strips double quotes', 'Kanso app', $config->get('APP_NAME'));
$t->same('strips single quotes', 'Kanso', $config->get('MAIL_FROM_NAME'));
$t->same('keeps everything after the first equals sign', 'https://example.com/?a=b', $config->get('URL'));
$t->same('an empty value falls back to the default', 'fallback', $config->get('EMPTY', 'fallback'));
$t->same('a missing key returns the default', null, $config->get('MISSING'));
$t->same('int() uses the default when missing', 7, $config->int('MISSING', 7));
$t->throws('require() fails on a missing key', fn () => $config->require('MISSING'), RuntimeException::class);
$t->throws('a missing .env file is reported', fn () => Config::fromEnvFile(__DIR__ . '/no-such-file.env'), RuntimeException::class);

$t->section('Router');
$router = new Router();
$router->get('', ['Home', 'index'], ['access' => 'public']);
$router->get('issues', ['Issues', 'index'], ['can' => 'issues.view']);
$router->post('issues', ['Issues', 'store'], ['can' => 'issues.create']);
$router->get('issue/{issue}', ['Issues', 'show']);
$router->post('logout', ['Auth', 'logout']);

$home = $router->match($request('GET', ''));
$t->same('matches the empty route', ['Home', 'index'], $home['handler'] ?? null);
$t->same('public access is kept', 'public', $home['access'] ?? null);
$t->same('GET and POST on the same path go to different handlers', ['Issues', 'store'], $router->match($request('POST', 'issues'))['handler'] ?? null);
$t->same('routes require login by default', 'auth', $router->match($request('GET', 'issue/STU-2'))['access'] ?? null);
$t->same('the permission is attached to the route', 'issues.create', $router->match($request('POST', 'issues'))['permission'] ?? null);
$t->same('route parameters are captured', ['issue' => 'STU-2'], $router->match($request('GET', 'issue/STU-2'))['params'] ?? null);
$t->same('HEAD is answered like GET', ['Issues', 'index'], $router->match($request('HEAD', 'issues'))['handler'] ?? null);
$t->same('an unknown route does not match', null, $router->match($request('GET', 'nowhere')));
$t->same('a parameter cannot contain a slash', null, $router->match($request('GET', 'issue/STU-2/extra')));
$t->same('a parameter rejects quotes and spaces', null, $router->match($request('GET', "issue/STU' OR 1")));
$t->same('a prefix of a route does not match', null, $router->match($request('GET', 'issuesx')));

try {
    $router->match($request('GET', 'logout'));
    $t->check('a GET on a POST-only route is 405', false, 'nothing was thrown');
} catch (HttpException $exception) {
    $t->same('a GET on a POST-only route is 405', 405, $exception->status());
}

try {
    $router->match($request('HEAD', 'logout'));
    $t->check('a HEAD on a POST-only route is 405', false, 'nothing was thrown');
} catch (HttpException $exception) {
    $t->same('a HEAD on a POST-only route is 405', 405, $exception->status());
}

$t->section('Request');
$query = $request('GET', 'issues', ['status' => '1, 2,,3', 'label' => ['4', ' ', '5'], 'q' => ['array']]);
$t->same('comma lists become arrays', ['1', '2', '3'], $query->queryArray('status'));
$t->same('array parameters drop empty items', ['4', '5'], $query->queryArray('label'));
$t->same('an array is not accepted as a string', null, $query->query('q'));
$t->same('a missing parameter gives an empty array', [], $query->queryArray('priority'));

$t->section('Issue filters');
$filter = IssueFilter::fromRequest($request('GET', 'issues', [
    'scope' => 'active',
    'order' => 'due',
    'group' => 'project',
    'view' => 'board',
    'status' => '2,3',
    'priority' => '1,9,-1',
    'label' => '4,abc',
    'assignee' => 'none',
    'due' => 'overdue',
    'from' => '2026-12-01',
    'to' => 'not-a-date',
    'q' => str_repeat('x', 300),
]));
$t->same('a valid scope is kept', 'active', $filter->scope);
$t->same('a valid order is kept', 'due', $filter->order);
$t->same('a valid grouping is kept', 'project', $filter->group);
$t->same('the board view is kept', 'board', $filter->view);
$t->same('status ids are integers', [2, 3], $filter->statusIds);
$t->same('priorities outside 0 to 4 are dropped', [1], $filter->priorityIds);
$t->same('label ids that are not numbers are dropped', [4], $filter->labelIds);
$t->same('"none" is a valid assignee', 'none', $filter->assignee);
$t->same('a valid due filter is kept', 'overdue', $filter->due);
$t->same('a valid from date is kept', '2026-12-01', $filter->createdFrom);
$t->same('an invalid to date is ignored', null, $filter->createdTo);
$t->same('the search is cut to 100 characters', 100, mb_strlen($filter->search));

$bad = IssueFilter::fromRequest($request('GET', 'issues', [
    'scope' => 'everything',
    'order' => 'i.title; DROP TABLE issues',
    'group' => 'x',
    'view' => 'table',
    'assignee' => '1 OR 1=1',
    'due' => 'yesterday',
]));
$t->same('an unknown scope falls back to all', 'all', $bad->scope);
$t->same('an unknown order falls back to priority', 'priority', $bad->order);
$t->same('SQL in the order parameter never reaches ORDER BY', 'pr.position ASC, i.updated_at DESC', $bad->orderBy());
$t->same('an unknown grouping falls back to status', 'status', $bad->group);
$t->same('an unknown view falls back to list', 'list', $bad->view);
$t->same('an assignee that is not a number is ignored', null, $bad->assignee);
$t->same('an unknown due filter is ignored', '', $bad->due);

[$where, $params] = $filter->conditions();
$sql = implode(' AND ', $where);
$t->check('values are bound as parameters, not written into the SQL', !str_contains($sql, '2026-12-01') && !str_contains($sql, 'xxxx'));
$t->check('the search is passed as an escaped LIKE parameter', in_array('%' . str_repeat('x', 100) . '%', $params, true));
$t->check('archived issues are hidden outside the archive', str_contains($sql, 'i.archived_at IS NULL'));
$t->same('active filters are counted', 8, $filter->activeFilterCount());
$t->same('the defaults are left out of the URL', [], IssueFilter::fromRequest($request('GET', 'issues'))->toQuery());
$t->same('the URL keeps the chosen filters', ['scope' => 'active', 'status' => '2,3'], array_intersect_key($filter->toQuery(), ['scope' => 1, 'status' => 1]));

$t->section('Formatting');
$t->same('no due date gives an empty label', '', Format::dueLabel(null));
$t->same('today', 'Today', Format::dueLabel(new DateTimeImmutable('today')));
$t->same('tomorrow', 'Tomorrow', Format::dueLabel(new DateTimeImmutable('tomorrow')));
$t->same('yesterday', 'Yesterday', Format::dueLabel(new DateTimeImmutable('yesterday')));
$t->same('a few days ago', '3 days ago', Format::dueLabel(new DateTimeImmutable('-3 days')));
$t->same('just now', 'just now', Format::relative(new DateTimeImmutable('-10 seconds')));
$t->same('minutes ago', '5m ago', Format::relative(new DateTimeImmutable('-5 minutes')));
$t->same('hours ago', '2h ago', Format::relative(new DateTimeImmutable('-2 hours')));
$t->same('a date in another year shows the year', 'Mar 2020', Format::shortDate(new DateTimeImmutable('2020-03-04')));

$t->section('Escaping');
$t->same('HTML is escaped', '&lt;script&gt;alert(1)&lt;/script&gt;', e('<script>alert(1)</script>'));
$t->same('both quote types are escaped', '&quot; &#039;', e('" \''));
$t->same('invalid UTF-8 does not break the page', true, e("\xC3\x28") !== '');

$t->section('Links in text');
$t->same('a URL becomes a link', '<a href="https://php.net/pdo" target="_blank" rel="noopener noreferrer nofollow">https://php.net/pdo</a>', rich_text('https://php.net/pdo'));
$t->same('trailing punctuation stays outside the link', 'see <a href="https://php.net" target="_blank" rel="noopener noreferrer nofollow">https://php.net</a>.', rich_text('see https://php.net.'));
$t->same('a link in brackets keeps the closing bracket outside', '(<a href="https://a.io/x" target="_blank" rel="noopener noreferrer nofollow">https://a.io/x</a>)', rich_text('(https://a.io/x)'));
$t->same('query strings are escaped inside the link', '<a href="https://a.io/?a=1&amp;b=2" target="_blank" rel="noopener noreferrer nofollow">https://a.io/?a=1&amp;b=2</a>', rich_text('https://a.io/?a=1&b=2'));
$t->check('a quote cannot break out of the href', !str_contains(rich_text('https://a.io/"onmouseover="alert(1)'), '"onmouseover'));
$t->check('javascript: URLs are not linked', !str_contains(rich_text('javascript:alert(1)'), '<a'));
$t->check('HTML around links is still escaped', str_contains(rich_text('<b>bold</b> https://a.io'), '&lt;b&gt;bold&lt;/b&gt;'));
$t->same('line breaks are kept', 'one<br />' . "\n" . 'two', rich_text("one\ntwo"));
$t->same('null gives an empty string', '', rich_text(null));
$t->same('links are listed once, without trailing punctuation', ['https://a.io/x', 'https://b.io'], links_in('See https://a.io/x, https://b.io. And https://a.io/x again'));
$t->same('text without links gives no links', [], links_in('plain text'));

$t->finish();
