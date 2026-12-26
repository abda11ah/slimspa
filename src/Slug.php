<?php

declare(strict_types=1);

namespace Fulguleaf;

class Slug
{
    public const MAX_LENGTH = 80;

    public static function normalize(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }
        if (class_exists(\Normalizer::class)) {
            $n = \Normalizer::normalize($text, \Normalizer::FORM_D);
            if (is_string($n)) {
                $text = preg_replace('/\p{Mn}+/u', '', $n) ?? $text;
            }
        }
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if (is_string($ascii) && $ascii !== '') {
            $text = $ascii;
        }
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');
        if (strlen($text) > self::MAX_LENGTH) {
            $text = rtrim(substr($text, 0, self::MAX_LENGTH), '-');
        }
        return $text;
    }

    /**
     * Resolve the final slug with uniqueness rules:
     * - an explicit slug that collides is rejected (ValidationException);
     * - an empty slug is derived from $source and gets a deterministic -2, -3... suffix on collision.
     *
     * @param callable(string): bool $exists
     */
    public static function resolve(
        string $slug,
        string $source,
        callable $exists,
        ?string $label = 'slug'
    ): string {
        $explicit = trim($slug) !== '';
        $base = self::normalize($explicit ? $slug : $source);
        if ($base === '') {
            throw new ValidationException(ucfirst($label) . ' is empty or cannot be normalised; provide an explicit ' . $label . '.');
        }
        if (!$exists($base)) {
            return $base;
        }
        if ($explicit) {
            throw new ValidationException(ucfirst($label) . ' "' . $base . '" is already in use.');
        }
        for ($i = 2; $i < 10000; $i++) {
            $suffix = '-' . $i;
            $candidate = substr($base, 0, self::MAX_LENGTH - strlen($suffix)) . $suffix;
            if (!$exists($candidate)) {
                return $candidate;
            }
        }
        throw new ValidationException('Could not derive a unique ' . $label . '.');
    }
}
