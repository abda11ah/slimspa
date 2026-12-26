<?php

declare(strict_types=1);

namespace Fulguleaf;

/**
 * Runtime configuration and path resolution. Test-only path overrides are
 * honoured only when APP_ENV is exactly "test"; production and any unknown
 * environment use fixed root-relative paths.
 */
class Config
{
    public readonly string $env;

    public function __construct(public readonly string $root)
    {
        $raw = getenv('APP_ENV');
        $raw = ($raw === false) ? '' : $raw;
        // Closed, validated set; unset/unrecognised/malformed behaves as production.
        $this->env = in_array($raw, ['production', 'development', 'test'], true) ? $raw : 'production';
    }

    public function isTest(): bool
    {
        return $this->env === 'test';
    }

    public function isProduction(): bool
    {
        return $this->env === 'production';
    }

    public function debug(): bool
    {
        return !$this->isProduction();
    }

    private function pathFromEnv(string $name, string $default): string
    {
        $fallback = $this->root . '/' . $default;
        if (!$this->isTest()) {
            return $fallback;
        }
        $v = getenv($name);
        if ($v === false || $v === '') {
            return $fallback;
        }
        if (str_contains($v, "\0") || preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $v)) {
            throw new \InvalidArgumentException("Invalid path override in $name: traversal segments are refused.");
        }
        return $v;
    }

    public function databaseConfigPath(): string
    {
        return $this->pathFromEnv('CWF_DB_CONFIG', 'storage/database.php');
    }

    public function secretsPath(): string
    {
        return $this->pathFromEnv('CWF_SECRETS_FILE', 'storage/secrets.php');
    }

    public function langDir(): string
    {
        return $this->pathFromEnv('CWF_LANG_DIR', 'lang');
    }

    public function storageDir(): string
    {
        return $this->pathFromEnv('CWF_STORAGE_DIR', 'storage');
    }

    public function templatesDir(): string
    {
        return $this->root . '/templates';
    }

    public function defaultSqlitePath(): string
    {
        return $this->storageDir() . '/database.sqlite';
    }

    public function uploadsDir(): string
    {
        return $this->storageDir() . '/uploads';
    }

    public function downloadsDir(): string
    {
        return $this->storageDir() . '/downloads';
    }

    public function databaseConfig(): DataFile
    {
        return new DataFile($this->databaseConfigPath(), 0600, 0700);
    }

    public function secrets(): SecretStore
    {
        return new SecretStore($this->secretsPath());
    }

    /** Numeric test/deployment overrides. */
    public function intSetting(string $envName, int $default): int
    {
        if (!$this->isTest()) {
            return $default;
        }
        $v = getenv($envName);
        if ($v === false || $v === '' || !ctype_digit($v)) {
            return $default;
        }
        $n = (int) $v;
        return $n > 0 ? $n : $default;
    }

    public function sessionIdleSeconds(): int
    {
        return $this->intSetting('CWF_SESSION_IDLE_SECONDS', 1800);
    }

    public function sessionAbsoluteSeconds(): int
    {
        return $this->intSetting('CWF_SESSION_ABSOLUTE_SECONDS', 28800);
    }

    public function loginMaxAttempts(): int
    {
        return $this->intSetting('CWF_LOGIN_MAX_ATTEMPTS', 5);
    }

    public function loginWindowSeconds(): int
    {
        return $this->intSetting('CWF_LOGIN_WINDOW_SECONDS', 900);
    }

    public function loginLockSeconds(): int
    {
        return $this->intSetting('CWF_LOGIN_LOCK_SECONDS', 900);
    }
}
