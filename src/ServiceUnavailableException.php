<?php

declare(strict_types=1);

namespace SlimSPA;

class ServiceUnavailableException extends AppException
{
    public function __construct(string $message = 'Service temporarily unavailable')
    {
        parent::__construct($message, 503);
    }
}
