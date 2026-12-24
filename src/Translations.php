<?php

declare(strict_types=1);

namespace BlogCms;

class Translations
{
    public const LOCALES = ['fr', 'en'];
    public const DEFAULT_LOCALE = 'fr';
    public const CACHE_TTL = 60;

    public function __construct(
        private readonly string $langDir,
        private readonly TranslationCache $cache
    ) {
    }

    public static function create(Config $config, ?TranslationCache $cache = null): self
    {
        if ($cache === null) {
            $cache = function_exists('apcu_fetch')
                ? new ApcuTranslationCache()
                : new ArrayTranslationCache();
        }
        return new self($config->langDir(), $cache);
    }

    public function normalizeLocale(?string $locale): string
    {
        return in_array($locale, self::LOCALES, true) ? $locale : self::DEFAULT_LOCALE;
    }

    private function cacheKey(string $locale): string
    {
        return 'blogcms.lang.' . $locale;
    }

    /** @return array<string, string> */
    public function all(string $locale): array
    {
        $locale = $this->normalizeLocale($locale);
        $key = $this->cacheKey($locale);
        $cached = $this->cache->get($key);
        if (is_array($cached)) {
            return $cached;
        }
        $file = $this->fileFor($locale);
        // Missing/unreadable/corrupt locale file degrades to an empty map so the
        // requested -> other -> key fallback still runs; failed loads are not cached.
        if (!is_file($file) || !is_readable($file)) {
            return [];
        }
        try {
            $loaded = (new DataFile($file, 0644, 0755))->readStrict();
        } catch (\RuntimeException) {
            return [];
        }
        $data = [];
        foreach ($loaded as $k => $v) {
            if (is_string($k) && is_string($v)) {
                $data[$k] = $v;
            }
        }
        $this->cache->set($key, $data, self::CACHE_TTL);
        return $data;
    }

    public function get(string $key, ?string $locale = null): string
    {
        $locale = $this->normalizeLocale($locale);
        $all = $this->all($locale);
        if (array_key_exists($key, $all)) {
            return $all[$key];
        }
        $other = $locale === 'fr' ? 'en' : 'fr';
        $fallback = $this->all($other);
        if (array_key_exists($key, $fallback)) {
            return $fallback[$key];
        }
        return $key;
    }

    private function fileFor(string $locale): string
    {
        return rtrim($this->langDir, '/') . '/' . $this->normalizeLocale($locale) . '.php';
    }

    /** @return list<string> */
    public function keys(): array
    {
        $fr = $this->all('fr');
        $en = $this->all('en');
        $keys = array_values(array_unique(array_merge(array_keys($fr), array_keys($en))));
        sort($keys);
        return $keys;
    }

    /** @param array<string, string> $values */
    public function save(string $locale, array $values): void
    {
        if (!in_array($locale, self::LOCALES, true)) {
            throw new ValidationException('Invalid locale.');
        }
        $clean = [];
        $existing = $this->all($locale);
        foreach ($values as $k => $v) {
            if (!is_string($k) || !preg_match('/^[a-z0-9_]{1,64}$/', $k)) {
                continue;
            }
            $clean[$k] = trim((string) $v);
        }
        foreach ($existing as $k => $v) {
            if (!array_key_exists($k, $clean)) {
                $clean[$k] = $v;
            }
        }
        $other = $locale === 'fr' ? 'en' : 'fr';
        foreach ($this->all($other) as $k => $v) {
            if (!array_key_exists($k, $clean)) {
                $clean[$k] = $v;
            }
        }
        ksort($clean);
        (new DataFile($this->fileFor($locale), 0644, 0755))->write($clean);
        $this->cache->delete($this->cacheKey($locale));
    }
}
