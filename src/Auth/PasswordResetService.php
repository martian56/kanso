<?php

declare(strict_types=1);

namespace Kanso\Auth;

use Kanso\Core\Config;
use Kanso\Core\Database;
use Kanso\Core\View;
use Kanso\Domain\User;
use Kanso\Mail\Mailer;
use Kanso\Mail\Message;
use Kanso\Repository\UserRepository;
use Throwable;

final class PasswordResetService
{
    private const LIFETIME_MINUTES = 60;
    private const COOLDOWN_SECONDS = 60;

    public function __construct(
        private readonly Database $db,
        private readonly UserRepository $users,
        private readonly Mailer $mailer,
        private readonly View $view,
        private readonly Config $config
    ) {
    }

    public function sendLink(string $email): void
    {
        $user = $this->users->findByEmail($email);

        if ($user === null || !$user->isActive || $this->recentlySent($user->id)) {
            return;
        }

        $token = bin2hex(random_bytes(32));

        $this->db->transaction(function (Database $db) use ($user, $token): void {
            $db->execute('DELETE FROM password_resets WHERE user_id = ?', [$user->id]);
            $db->insert(
                'INSERT INTO password_resets (user_id, token_hash, expires_at)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ' . self::LIFETIME_MINUTES . ' MINUTE))',
                [$user->id, hash('sha256', $token)]
            );
        });

        $link = rtrim($this->config->get('APP_URL', ''), '/') . url('reset-password', ['token' => $token]);
        $data = ['user' => $user, 'link' => $link, 'minutes' => self::LIFETIME_MINUTES, 'appName' => $this->config->get('APP_NAME', 'Kanso')];

        try {
            $this->mailer->send(new Message(
                $user->email,
                $user->name,
                'Reset your Kanso password',
                $this->view->render('emails/reset-password', $data, null),
                $this->view->render('emails/reset-password-text', $data, null)
            ));
        } catch (Throwable $exception) {
            error_log('Password reset email failed: ' . $exception->getMessage());
        }
    }

    public function findUserByToken(string $token): ?User
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        $userId = $this->db->scalar(
            'SELECT user_id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()',
            [hash('sha256', $token)]
        );

        return $userId !== null ? $this->users->find((int) $userId) : null;
    }

    public function reset(string $token, string $password): ?User
    {
        $user = $this->findUserByToken($token);

        if ($user === null) {
            return null;
        }

        $this->db->transaction(function (Database $db) use ($user, $password, $token): void {
            $this->users->updatePassword($user->id, $password);
            $db->execute('UPDATE password_resets SET used_at = NOW() WHERE token_hash = ?', [hash('sha256', $token)]);
            $db->execute('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL', [$user->id]);
            $db->execute('DELETE FROM login_attempts WHERE email = ?', [$user->email]);
        });

        return $this->users->find($user->id);
    }

    private function recentlySent(int $userId): bool
    {
        return (bool) $this->db->scalar(
            'SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL ' . self::COOLDOWN_SECONDS . ' SECOND)',
            [$userId]
        );
    }
}
