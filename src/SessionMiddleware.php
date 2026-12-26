<?php

declare(strict_types=1);

namespace Fulguleaf;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

class SessionMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly Runtime $rt)
    {
    }

    public function process(Request $request, Handler $handler): Response
    {
        $path = $request->getUri()->getPath();
        if (str_starts_with($path, '/admin')) {
            $this->rt->auth()->sessionStart();
        }
        return $handler->handle($request);
    }
}
