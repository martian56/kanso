<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

final class TestRun
{
    private int $passed = 0;
    private array $failures = [];

    public function section(string $title): void
    {
        echo "\n{$title}\n";
    }

    public function check(string $name, bool $ok, string $detail = ''): void
    {
        if ($ok) {
            $this->passed++;
            echo "  ok    {$name}\n";

            return;
        }

        $this->failures[] = $name;
        echo "  FAIL  {$name}" . ($detail !== '' ? " ({$detail})" : '') . "\n";
    }

    public function same(string $name, mixed $expected, mixed $actual): void
    {
        $this->check($name, $expected === $actual, 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }

    public function throws(string $name, callable $callback, string $class = Throwable::class): void
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            $this->check($name, $exception instanceof $class, 'threw ' . $exception::class);

            return;
        }

        $this->check($name, false, 'nothing was thrown');
    }

    public function finish(): never
    {
        $failed = count($this->failures);
        echo "\n{$this->passed} passed, {$failed} failed\n";
        exit($failed === 0 ? 0 : 1);
    }
}

final class Browser
{
    private array $cookies = [];

    public function __construct(private readonly string $base)
    {
    }

    public function get(string $route, array $query = []): array
    {
        return $this->send('GET', $route, $query);
    }

    public function head(string $route, array $query = []): array
    {
        return $this->send('HEAD', $route, $query);
    }

    public function post(string $route, array $fields = [], ?string $tokenFrom = null): array
    {
        if ($tokenFrom !== null && !array_key_exists('_token', $fields)) {
            $fields['_token'] = $this->token($tokenFrom);
        }

        return $this->send('POST', $route, [], $fields);
    }

    public function token(string $route): string
    {
        $page = $this->get($route);

        if (!preg_match('/name="_token" value="([^"]+)"/', $page['body'], $match)) {
            throw new RuntimeException("No CSRF token on ?r={$route} (status {$page['status']})");
        }

        return $match[1];
    }

    public function login(string $email, string $password): array
    {
        return $this->post('login', ['email' => $email, 'password' => $password], 'login');
    }

    private function send(string $method, string $route, array $query, array $fields = []): array
    {
        $url = $this->base . '/?' . http_build_query(['r' => $route] + $query);
        $handle = curl_init($url);
        $headers = [];

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Cookie: ' . $this->cookieHeader()],
            CURLOPT_HEADERFUNCTION => function ($curl, string $line) use (&$headers): int {
                if (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $headers[strtolower(trim($name))][] = trim($value);
                }

                return strlen($line);
            },
        ]);

        if ($method === 'HEAD') {
            curl_setopt($handle, CURLOPT_NOBODY, true);
        }

        if ($method === 'POST') {
            curl_setopt($handle, CURLOPT_POST, true);
            curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($fields));
        }

        $body = curl_exec($handle);

        if ($body === false) {
            throw new RuntimeException('Request failed: ' . curl_error($handle));
        }

        $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);

        foreach ($headers['set-cookie'] ?? [] as $cookie) {
            [$pair] = explode(';', $cookie, 2);
            [$name, $value] = explode('=', $pair, 2);
            $this->cookies[trim($name)] = trim($value);
        }

        return [
            'status' => $status,
            'body' => (string) $body,
            'location' => $headers['location'][0] ?? '',
            'type' => $headers['content-type'][0] ?? '',
            'headers' => $headers,
        ];
    }

    private function cookieHeader(): string
    {
        $pairs = [];

        foreach ($this->cookies as $name => $value) {
            $pairs[] = "{$name}={$value}";
        }

        return implode('; ', $pairs);
    }
}
