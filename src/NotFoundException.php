<?php

declare(strict_types=1);

namespace SlimSPA;

class NotFoundException extends AppException
{
    public function __construct(string $message = '')
    {
        parent::__construct($message === '' ? 'NotFoundException' : $message, 404);
    }
}
