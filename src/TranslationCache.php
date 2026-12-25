<?php

declare(strict_types=1);

namespace SlimSPA;

interface TranslationCache
{
    /** @return array<string, string>|null */
    public function get(string $key): ?array;

    /** @param array<string, string> $value */
    public function set(string $key, array $value, int $ttl): void;

    public function delete(string $key): void;
}
