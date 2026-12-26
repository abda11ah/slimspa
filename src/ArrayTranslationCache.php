<?php

declare(strict_types=1);

namespace Fulguleaf;

class ArrayTranslationCache implements TranslationCache
{
    /** @var array<string, array<string, string>> */
    private array $data = [];

    public function get(string $key): ?array
    {
        return $this->data[$key] ?? null;
    }

    public function set(string $key, array $value, int $ttl): void
    {
        $this->data[$key] = $value;
    }

    public function delete(string $key): void
    {
        unset($this->data[$key]);
    }
}
