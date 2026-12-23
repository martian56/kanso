<?php

declare(strict_types=1);

namespace Kanso\Http;

use RuntimeException;

final class HttpException extends RuntimeException
{
    public function __construct(private readonly int $status, string $message = '')
    {
        parent::__construct($message, $status);
    }

    public static function notFound(string $message = 'This page does not exist.'): self
    {
        return new self(404, $message);
    }

    public static function forbidden(string $message = 'You do not have permission to do this.'): self
    {
        return new self(403, $message);
    }

    public static function expired(): self
    {
        return new self(419, 'Your session expired. Reload the page and try again.');
    }

    public static function tooManyRequests(string $message): self
    {
        return new self(429, $message);
    }

    public function status(): int
    {
        return $this->status;
    }
}
