<?php

declare(strict_types=1);

namespace Fulguleaf;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

class CsrfMiddleware implements MiddlewareInterface
{
    private const SAFE = ['GET', 'HEAD', 'OPTIONS'];

    public function process(Request $request, Handler $handler): Response
    {
        $path = $request->getUri()->getPath();
        if (str_starts_with($path, '/admin') && !in_array(strtoupper($request->getMethod()), self::SAFE, true)) {
            $data = (array) $request->getParsedBody();
            $token = $data['_csrf'] ?? $request->getHeaderLine('X-CSRF-Token');
            if (!Csrf::validate($token)) {
                throw new ForbiddenException('Invalid or missing CSRF token.');
            }
        }
        return $handler->handle($request);
    }
}
