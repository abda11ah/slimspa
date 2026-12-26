<?php

declare(strict_types=1);

namespace Fulguleaf;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpNotFoundException;

/**
 * Default error handler wired into Slim's packaged ErrorMiddleware: maps
 * exceptions to friendly HTML (full shell for documents, fragment for
 * X-Requested-With requests), never leaking stack traces in production.
 */
class ErrorHandler
{
    public function __construct(private readonly Runtime $rt)
    {
    }

    public function __invoke(Request $request, \Throwable $exception, bool $displayErrorDetails): Response
    {
        if ($exception instanceof HttpNotFoundException) {
            return $this->render($request, 'Page not found.', 404);
        }
        if ($exception instanceof HttpMethodNotAllowedException) {
            return $this->render($request, 'Method not allowed.', 405);
        }
        if ($exception instanceof AppException) {
            return $this->render($request, $exception->getMessage(), $exception->status);
        }
        error_log('Blog CMS error: ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine());
        $message = $this->rt->config->debug()
            ? $exception->getMessage()
            : 'An unexpected error occurred. Please try again later.';
        return $this->render($request, $message, 500);
    }

    private function render(Request $request, string $message, int $status): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $theme = Settings::resolveTheme(null);
        $shell = [];
        try {
            // Keep the saved global theme and site chrome (menu/header/footer)
            // on 404/error pages; fall back to defaults only when the database
            // or settings are unavailable (e.g. 500 during DB failure).
            $theme = $this->rt->pageTheme();
            $shell = $this->rt->publicShellVars($request, $locale);
        } catch (\Throwable) {
        }
        $partial = $this->rt->wantsPartial($request);
        $html = $this->rt->view()->errorPage($message, $status, $locale, $theme, $partial, $shell);
        return $this->rt->htmlResponse($html, $status);
    }
}
