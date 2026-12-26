<?php

declare(strict_types=1);

namespace Fulguleaf;

/**
 * Owner-only CAPTCHA secrets store (storage/secrets.php) over DataFile.
 */
class SecretStore
{
    private readonly DataFile $file;

    public function __construct(string $path)
    {
        $this->file = new DataFile($path, 0600, 0700);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->file->read();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function has(string $key): bool
    {
        $all = $this->file->read();
        return array_key_exists($key, $all) && $all[$key] !== '' && $all[$key] !== null;
    }

    /** @param array<string, mixed> $values */
    public function put(array $values): void
    {
        $all = array_merge($this->file->read(), $values);
        $this->file->write($all);
    }
}
