<?php

declare(strict_types=1);

namespace Kanso\Mail;

interface Mailer
{
    public function send(Message $message): void;
}
