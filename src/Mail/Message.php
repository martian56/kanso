<?php

declare(strict_types=1);

namespace Kanso\Mail;

final class Message
{
    public function __construct(
        public readonly string $toEmail,
        public readonly string $toName,
        public readonly string $subject,
        public readonly string $html,
        public readonly string $text
    ) {
    }
}
