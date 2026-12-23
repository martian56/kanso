<?php

declare(strict_types=1);

namespace Kanso\Auth;

use Kanso\Core\Database;

final class LoginThrottle
{
    private const WINDOW_MINUTES = 15;
    private const MAX_PER_EMAIL = 5;
    private const MAX_PER_IP = 20;

    public function __construct(private readonly Database $db)
    {
    }

    public function tooManyAttempts(string $email, string $ip): bool
    {
        $row = $this->db->first(
            'SELECT
                SUM(email = ?) AS by_email,
                SUM(ip_address = ?) AS by_ip
             FROM login_attempts
             WHERE attempted_at >= DATE_SUB(NOW(), INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)
               AND (email = ? OR ip_address = ?)',
            [mb_strtolower($email), $ip, mb_strtolower($email), $ip]
        );

        return (int) ($row['by_email'] ?? 0) >= self::MAX_PER_EMAIL
            || (int) ($row['by_ip'] ?? 0) >= self::MAX_PER_IP;
    }

    public function hit(string $email, string $ip): void
    {
        $this->db->insert('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)', [mb_strtolower($email), $ip]);
        $this->db->execute('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    }

    public function clear(string $email): void
    {
        $this->db->execute('DELETE FROM login_attempts WHERE email = ?', [mb_strtolower($email)]);
    }

    public function windowMinutes(): int
    {
        return self::WINDOW_MINUTES;
    }
}
