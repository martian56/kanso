<?php

declare(strict_types=1);

namespace Kanso\Core;

final class Session
{
    private const FLASH_KEY = '_flash';
    private const OLD_INPUT_KEY = '_old';

    private array $flashed = [];
    private array $oldInput = [];

    public function start(bool $secure): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('kanso_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', '86400');

        session_start();

        $this->flashed = $_SESSION[self::FLASH_KEY] ?? [];
        $this->oldInput = $_SESSION[self::OLD_INPUT_KEY] ?? [];
        unset($_SESSION[self::FLASH_KEY], $_SESSION[self::OLD_INPUT_KEY]);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public function invalidate(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'],
            ]);
        }

        session_destroy();
        session_start();
        session_regenerate_id(true);
    }

    public function flash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_KEY][$type][] = $message;
    }

    public function flashes(): array
    {
        return $this->flashed;
    }

    public function flashInput(array $input): void
    {
        unset($input['password'], $input['password_confirmation'], $input['current_password'], $input['_token']);
        $_SESSION[self::OLD_INPUT_KEY] = $input;
    }

    public function old(string $key, string $default = ''): string
    {
        $value = $this->oldInput[$key] ?? $default;

        return is_scalar($value) ? (string) $value : $default;
    }

    public function oldArray(string $key): array
    {
        $value = $this->oldInput[$key] ?? [];

        return is_array($value) ? $value : [];
    }
}
