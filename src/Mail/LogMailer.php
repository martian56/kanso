<?php

declare(strict_types=1);

namespace Kanso\Mail;

final class LogMailer implements Mailer
{
    public function __construct(private readonly string $path)
    {
    }

    public function send(Message $message): void
    {
        $entry = sprintf(
            "[%s] To: %s <%s>\nSubject: %s\n\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $message->toName,
            $message->toEmail,
            $message->subject,
            $message->text,
            str_repeat('-', 60)
        );

        file_put_contents($this->path, $entry, FILE_APPEND | LOCK_EX);
    }
}
