<?php

declare(strict_types=1);

use Kanso\Core\App;
use Kanso\Support\Format;
use Kanso\Support\Icon;

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rich_text(?string $text): string
{
    $linked = preg_replace_callback('~\bhttps?://[^\s<>"\']+~i', static function (array $match): string {
        $url = $match[0];
        $trail = '';

        while (preg_match('/(?:[.,;:!?)\]]|&quot;|&#039;)$/', $url, $end)) {
            $trail = $end[0] . $trail;
            $url = substr($url, 0, -strlen($end[0]));
        }

        return '<a href="' . $url . '" target="_blank" rel="noopener noreferrer nofollow">' . $url . '</a>' . $trail;
    }, e($text));

    return nl2br($linked);
}

function links_in(?string $text): array
{
    preg_match_all('~\bhttps?://[^\s<>"\']+~i', (string) $text, $matches);

    return array_values(array_unique(array_map(static fn (string $url): string => rtrim($url, '.,;:!?)]'), $matches[0])));
}

function url(string $route = '', array $query = []): string
{
    $query = array_filter($query, static fn ($value) => $value !== null && $value !== '' && $value !== []);
    $parameters = $route === '' ? $query : ['r' => $route] + $query;

    if ($parameters === []) {
        return '/';
    }

    return '/?' . str_replace(['%2F', '%2C'], ['/', ','], http_build_query($parameters, '', '&', PHP_QUERY_RFC3986));
}

function asset(string $path): string
{
    $file = App::instance()->root() . '/assets/' . ltrim($path, '/');
    $version = is_file($file) ? (string) filemtime($file) : '1';

    return '/assets/' . ltrim($path, '/') . '?v=' . $version;
}

function csrf_token(): string
{
    return App::instance()->csrf()->token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function old(string $key, string $default = ''): string
{
    return App::instance()->session()->old($key, $default);
}

function can(string $permission): bool
{
    return App::instance()->auth()->can($permission);
}

function icon(string $name, int $size = 16, string $class = ''): string
{
    return Icon::render($name, $size, $class);
}

function relative_time(?DateTimeInterface $date): string
{
    return Format::relative($date);
}

function short_date(?DateTimeInterface $date): string
{
    return Format::shortDate($date);
}

function is_route(string ...$prefixes): bool
{
    $current = App::instance()->request()?->route() ?? '';

    foreach ($prefixes as $prefix) {
        if ($current === $prefix || ($prefix !== '' && str_starts_with($current, $prefix . '/'))) {
            return true;
        }
    }

    return false;
}

function option_html(string $html): string
{
    return ' data-html="' . e($html) . '"';
}

function status_html(Kanso\Domain\Status $status): string
{
    return '<span class="status-icon" style="--status-color: ' . e($status->color) . '">' . icon($status->icon(), 14) . '</span>';
}

function priority_html(Kanso\Domain\Priority $priority): string
{
    return '<span class="priority-icon priority-' . $priority->id . '">' . icon($priority->icon(), 14) . '</span>';
}

function project_html(Kanso\Domain\Project $project): string
{
    return '<span class="project-icon" style="--project-color: ' . e($project->color) . '">' . icon('box', 14) . '</span>';
}
