<?php

declare(strict_types=1);

namespace Kanso\Support;

use RuntimeException;

final class ValidationException extends RuntimeException
{
    public function __construct(private readonly array $errors)
    {
        parent::__construct((string) (reset($errors) ?: 'The submitted data is invalid.'));
    }

    public static function withMessage(string $field, string $message): self
    {
        return new self([$field => $message]);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
