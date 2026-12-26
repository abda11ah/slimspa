<?php

declare(strict_types=1);

namespace Fulguleaf;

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

/** Plain-text excerpt of sanitized rich HTML for cards/lists. */
function excerpt(string $html, int $length = 150): string
{
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim((string) preg_replace('/\s+/u', ' ', $text));
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $length)) . '…';
}

/**
 * Build a language-switch URL for the current page, replacing only `lang` and
 * preserving every other query parameter (q, page, filters, ...).
 *
 * @param array<string, mixed> $query
 */
function langSwitchUrl(string $path, array $query, string $locale): string
{
    $path = $path === '' ? '/' : $path;
    $query['lang'] = $locale;
    return $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

function formatBytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1024 * 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return number_format($bytes / (1024 * 1024), 1) . ' MB';
}

/**
 * Oat.ink pagination (<menu class="buttons">) shared by public and admin lists.
 *
 * @param callable(int):string $url
 */
function renderPagination(int $page, int $totalPages, callable $url, string $label = 'Pagination'): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $page = max(1, min($page, $totalPages));
    $h = static fn (int $p): string => e($url($p));
    $parts = [];
    if ($page > 1) {
        $parts[] = '<li><a class="button outline small" href="' . $h($page - 1) . '">&larr; Previous</a></li>';
    }
    $start = max(1, $page - 2);
    $end = min($totalPages, $page + 2);
    if ($start > 1) {
        $parts[] = '<li><a class="button outline small" href="' . $h(1) . '">1</a></li>';
        if ($start > 2) {
            $parts[] = '<li><span class="button outline small" aria-disabled="true">…</span></li>';
        }
    }
    for ($p = $start; $p <= $end; $p++) {
        if ($p === $page) {
            $parts[] = '<li><a class="button small" aria-current="page" href="' . $h($p) . '">' . $p . '</a></li>';
        } else {
            $parts[] = '<li><a class="button outline small" href="' . $h($p) . '">' . $p . '</a></li>';
        }
    }
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $parts[] = '<li><span class="button outline small" aria-disabled="true">…</span></li>';
        }
        $parts[] = '<li><a class="button outline small" href="' . $h($totalPages) . '">' . $totalPages . '</a></li>';
    }
    if ($page < $totalPages) {
        $parts[] = '<li><a class="button outline small" href="' . $h($page + 1) . '">Next &rarr;</a></li>';
    }
    return '<nav aria-label="' . e($label) . '"><menu class="buttons">' . implode('', $parts) . '</menu></nav>';
}
