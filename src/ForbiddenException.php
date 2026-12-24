<?php

declare(strict_types=1);

namespace BlogCms;

class ForbiddenException extends AppException
{
    public function __construct(string $message = '')
    {
        parent::__construct($message === '' ? 'ForbiddenException' : $message, 403);
    }
}
