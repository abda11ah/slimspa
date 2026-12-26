<?php

declare(strict_types=1);

namespace Fulguleaf;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allow-list rich text sanitiser. Applied on save and again on render.
 * Fail-closed: if parsing fails, returns escaped plain text, never raw HTML.
 */
class RichText
{
    public const ALLOWED_TAGS = [
        'p', 'br', 'div', 'span', 'strong', 'b', 'em', 'i', 'u', 's',
        'ul', 'ol', 'li', 'blockquote', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'a', 'code', 'pre', 'img',
    ];

    public const ALLOWED_ATTRIBUTES = ['href', 'src', 'alt', 'title', 'class'];

    public const ALIGNMENT_CLASSES = ['align-left', 'align-center', 'align-right', 'align-justify'];

    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg'];

    public static function sanitize(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $wrapped = '<?xml encoding="UTF-8"><div id="__cwf_root__">' . $html . '</div>';
        $loaded = $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $loaded ? $doc->getElementById('__cwf_root__') : null;
        if (!$root instanceof DOMElement) {
            // Fail closed: never return unsanitised HTML.
            return htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        self::cleanChildren($root);
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return trim($out);
    }

    private static function cleanChildren(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                continue;
            }
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                $node->removeChild($child);
                continue;
            }
            /** @var DOMElement $child */
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);
                continue;
            }
            if ($tag === 'figure' && $child->hasAttribute('data-trix-attachment')) {
                // Trix wraps uploaded images in attachment figures with a
                // download link and caption; keep only the clean <img src>.
                $img = $child->getElementsByTagName('img')->item(0);
                if ($img instanceof DOMElement && $child->ownerDocument !== null) {
                    $clean = $child->ownerDocument->createElement('img');
                    foreach (['src', 'alt', 'title'] as $attr) {
                        if ($img->hasAttribute($attr)) {
                            $clean->setAttribute($attr, $img->getAttribute($attr));
                        }
                    }
                    self::cleanAttributes($clean, 'img');
                    if ($clean->hasAttribute('src')) {
                        $node->replaceChild($clean, $child);
                    } else {
                        $node->removeChild($child);
                    }
                } else {
                    $node->removeChild($child);
                }
                continue;
            }
            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                self::cleanChildren($child);
                while ($child->firstChild !== null) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            self::cleanAttributes($child, $tag);
            self::cleanChildren($child);
        }
    }

    private static function cleanAttributes(DOMElement $el, string $tag): void
    {
        $remove = [];
        $safeClass = null;
        foreach ($el->attributes as $attr) {
            $name = strtolower($attr->name);
            $value = $attr->value;
            if ($name === 'class') {
                $classes = preg_split('/\s+/', trim($value)) ?: [];
                $classes = array_values(array_unique(array_filter(
                    $classes,
                    static fn (string $c): bool => in_array($c, self::ALIGNMENT_CLASSES, true)
                )));
                $safeClass = implode(' ', $classes);
                continue;
            }
            if (!in_array($name, self::ALLOWED_ATTRIBUTES, true)) {
                $remove[] = $attr->name;
                continue;
            }
            if ($name === 'href' && !self::safeUrl($value, true)) {
                $remove[] = $attr->name;
            }
            if ($name === 'src' && !self::safeUrl($value, false)) {
                $remove[] = $attr->name;
            }
        }
        foreach ($remove as $name) {
            $el->removeAttribute($name);
        }
        if ($safeClass !== null) {
            if ($safeClass === '') {
                $el->removeAttribute('class');
            } else {
                $el->setAttribute('class', $safeClass);
            }
        }
    }

    private static function safeUrl(string $url, bool $allowMailto): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }
        $trimmed = preg_replace('/[\x00-\x20]+/', '', $url) ?? $url;
        if ($trimmed === '' || $trimmed[0] === '\\') {
            return false;
        }
        if ($trimmed[0] === '/') {
            // Local uploaded media (e.g. /media/trix-...) is allowed for img src.
            return !$allowMailto && !str_starts_with($trimmed, '//');
        }
        if (!preg_match('/^([a-zA-Z][a-zA-Z0-9+.-]*):/', $trimmed, $m)) {
            return false;
        }
        $scheme = strtolower($m[1]);
        if ($scheme === 'http' || $scheme === 'https') {
            return true;
        }
        return $allowMailto && $scheme === 'mailto';
    }
}
