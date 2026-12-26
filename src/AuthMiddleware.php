<?php

declare(strict_types=1);

namespace Fulguleaf;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Psr7\Response as SlimResponse;

class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly Runtime $rt)
    {
    }

    public function process(Request $request, Handler $handler): Response
    {
        $path = $request->getUri()->getPath();
        if (str_starts_with($path, '/admin') && $path !== '/admin/login') {
            if (!$this->rt->auth()->check()) {
                $res = new SlimResponse();
                $lang = rawurlencode($this->rt->localeFromRequest($request));
                return redirect($res, '/admin/login?lang=' . $lang, 303);
            }
        }
        return $handler->handle($request);
    }
}
