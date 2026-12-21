<?php

declare(strict_types=1);

namespace CoretaxXml;

use RuntimeException;

final class ValidationException extends RuntimeException
{
    /** @param list<string> $errors */
    public function __construct(private readonly array $errors)
    {
        parent::__construct(sprintf("Validasi gagal (%d error):\n- %s", count($errors), implode("\n- ", $errors)));
    }

    /** @return list<string> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
