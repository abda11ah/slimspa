<?php

declare(strict_types=1);

namespace Fulguleaf;

class ValidationException extends AppException
{
    public function __construct(string $message = '')
    {
        parent::__construct($message === '' ? 'ValidationException' : $message, 422);
    }
}
