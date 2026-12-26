<?php

declare(strict_types=1);

use Fulguleaf\AppFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\ResponseEmitter;

$root = __DIR__;

// PHP built-in server: serve existing public assets directly.
if (PHP_SAPI === 'cli-server') {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $candidate = realpath($root . '/public' . $uriPath);
    $publicRoot = realpath($root . '/public');
    if ($candidate !== false && $publicRoot !== false
        && is_file($candidate)
        && str_starts_with($candidate, $publicRoot . DIRECTORY_SEPARATOR)) {
        return false;
    }
}

require $root . '/vendor/autoload.php';

$handleRequest = static function () use ($root): void {
    // In test mode, serve any existing project file directly (e.g.
    // GET /adminer.php serves adminer.php without passing through Slim).
    if (getenv('APP_ENV') === 'test') {
        $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $candidate = $root . $uriPath;
        if (is_file($candidate) && $candidate !== __FILE__) {
            require $candidate;
            return;
        }
    }
    // A fresh app/runtime per request keeps worker-mode requests independent.
    try {
        $app = AppFactory::create($root);
        $request = ServerRequestFactory::createFromGlobals();
        $response = $app->handle($request);
        (new ResponseEmitter())->emit($response);
    } catch (\Throwable $e) {
        error_log('Blog CMS fatal: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        if (headers_sent()) {
            // Response already started: log and stop rather than appending a document.
            return;
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $partial = \Fulguleaf\wantsPartialRequest($_SERVER);
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        if ($partial) {
            echo '<title>Error 500</title><div id="app"><h1>Error 500</h1>'
                . '<p>An unexpected error occurred.</p></div>';
        } else {
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Error 500</title></head>'
                . '<body><h1>Error 500</h1><p>An unexpected error occurred.</p></body></html>';
        }
    }
};

if (function_exists('frankenphp_handle_request')) {
    $maxRequests = (int) ($_SERVER['MAX_REQUESTS'] ?? 0);
    for ($nbRequests = 0; !$maxRequests || $nbRequests < $maxRequests; ++$nbRequests) {
        try {
            $keepRunning = frankenphp_handle_request($handleRequest);
        } catch (\Throwable $e) {
            error_log('Blog CMS worker error: ' . $e->getMessage());
            $keepRunning = true;
        }
        gc_collect_cycles();
        if (!$keepRunning) {
            break;
        }
    }
    return;
}

$handleRequest();
