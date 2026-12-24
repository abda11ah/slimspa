<?php

declare(strict_types=1);

namespace BlogCms;

use Psr\Http\Message\ResponseInterface as Response;

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(Response $response, string $url, int $status = 303): Response
{
    return $response->withHeader('Location', $url)->withStatus($status);
}

function wantsPartialRequest(array $server): bool
{
    return strtolower((string) ($server['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
}
