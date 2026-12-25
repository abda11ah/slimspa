<?php

declare(strict_types=1);

namespace SlimSPA;

class DatabaseException extends AppException
{
    public function __construct(string $message = '')
    {
        parent::__construct($message === '' ? 'DatabaseException' : $message, 500);
    }
}
