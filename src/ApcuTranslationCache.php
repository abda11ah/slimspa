<?php

declare(strict_types=1);

namespace Fulguleaf;

class ApcuTranslationCache implements TranslationCache
{
    public function get(string $key): ?array
    {
        $v = apcu_fetch($key, $ok);
        return $ok && is_array($v) ? $v : null;
    }

    public function set(string $key, array $value, int $ttl): void
    {
        apcu_store($key, $value, $ttl);
    }

    public function delete(string $key): void
    {
        apcu_delete($key);
    }
}
